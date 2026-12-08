<?php
// src/Controllers/BookingApiController.php

class BookingApiController
{
    private PDO $db;
    private MailService $mailService;
    private array $appConfig;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->appConfig = require __DIR__ . '/../../config/app.php';
        $this->mailService = new MailService(require __DIR__ . '/../../config/mail.php', $db);
    }

    /**
     * Annulation d'une réservation de bureau, via le site web
     */
    public function cancel(int $bookingId): void
    {
        header('Content-Type: application/json');
        $user = $_SESSION['user'] ?? null;
        if (!$user) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Non authentifié']); return; }

        // Récupérer les infos avant annulation
        $stmt = $this->db->prepare("
            SELECT b.id, b.booking_date, b.period,
                b.user_sam, b.user_display_name, b.user_email,
                o.number AS office_number,
                f.name AS floor_name, f.label AS floor_label,
                s.name AS sector_name, s.label AS sector_label
            FROM offices_bookings b
            JOIN offices o ON o.id = b.office_id
            JOIN building_floors f ON f.id = o.floor_id
            JOIN building_sectors s ON s.id = o.sector_id
            WHERE b.id = ?
            AND (b.user_sam = ? OR b.booked_by_sam = ?)
            AND b.cancelled_at IS NULL
        ");
        $stmt->execute([$bookingId, $user['sam'], $user['sam']]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$booking) { http_response_code(404); echo json_encode(['success' => false, 'error' => 'Réservation introuvable.']); return; }

        // On autorise pas une annulation une fois la réservation débutée
        if ($this->isOfficeBookingStarted($booking)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'error' => 'Cette réservation est déjà passée ou en cours et ne peut plus être annulée.'
            ]);
            return;
        }

        $this->db->prepare("UPDATE offices_bookings SET cancelled_at=NOW() WHERE id=?")->execute([$bookingId]);

        // Mail de confirmation d'annulation
        if (!empty($booking['user_email'])) {
            $this->mailService->sendBookingCancellation(
                $booking,
                [
                    'sam'          => $booking['user_sam'],
                    'display_name' => $booking['user_display_name'],
                    'email'        => $booking['user_email'],
                ],
                ['number' => $booking['office_number']]
            );
        }

        echo json_encode(['success' => true, 'message' => 'Annulée']);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'booking',
            "Annulation bureau : id {$bookingId} / {$booking['office_number']} / {$booking['floor_label']} {$booking['sector_label']} / {$booking['booking_date']} {$booking['period']}"
        );
        unset( $logger );
    }

    /**
     * Annulation d'une réservation de salle de réunion, via le site web
     */
    public function cancelRoomBooking(int $bookingId): void
    {
        header('Content-Type: application/json');
        $user = $_SESSION['user'] ?? null;
        if (!$user) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Non authentifié']); return; }

        // Récupérer les infos complètes avant annulation
        $stmt = $this->db->prepare("
            SELECT
                rb.id,
                rb.user_sam,
                rb.user_display_name,
                rb.user_email,
                rb.booking_date,
                rb.start_time,
                rb.end_time,
                rb.subject,
                mr.name AS room_name,
                mr.label AS room_label,
                f.name AS floor_name,
                f.label AS floor_label,
                s.name AS sector_name,
                s.label AS sector_label
            FROM meeting_rooms_bookings rb
            JOIN meeting_rooms mr ON mr.id = rb.room_id
            JOIN building_floors f ON f.id = mr.floor_id
            JOIN building_sectors s ON s.id = mr.sector_id
            WHERE rb.id = ?
            AND rb.user_sam = ?
            AND rb.cancelled_at IS NULL
        ");
        $stmt->execute([$bookingId, $user['sam']]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$booking) { http_response_code(404); echo json_encode(['success' => false, 'error' => 'Introuvable']); return; }

        // On autorise pas une annulation une fois la réservation débutée
        if ($this->isRoomBookingStarted($booking)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'error' => 'Cette réservation est déjà passée ou en cours et ne peut plus être annulée.'
            ]);
            return;
        }

        $this->db->prepare("UPDATE meeting_rooms_bookings SET cancelled_at = NOW() WHERE id = ?")->execute([$bookingId]);

        // Mail de confirmation d'annulation
        if (!empty($booking['user_email'])) {
            $this->mailService->sendRoomBookingCancellation(
                $booking,
                [
                    'sam'          => $booking['user_sam'],
                    'display_name' => $booking['user_display_name'],
                    'email'        => $booking['user_email'],
                ],
                [
                    'name'        => $booking['room_label'] ?? $booking['room_name'],
                    'floor_name'  => $booking['floor_label'] ?? $booking['floor_name'],
                    'sector_name' => $booking['sector_label'] ?? $booking['sector_name'],
                ]
            );
        }

        echo json_encode(['success' => true, 'message' => 'Réservation annulée']);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'booking',
            "Annulation salle : id {$bookingId} / {$booking['room_label']} / {$booking['floor_label']} {$booking['sector_label']} / {$booking['booking_date']} {$booking['start_time']} -> {$booking['end_time']}"
        );
        unset( $logger );
    }

    /**
     * Création d'une réservation de bureau
     */
    public function create(): void
    {
        header('Content-Type: application/json');
        $user = $_SESSION['user'] ?? null;
        if (!$user) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Non authentifié']); return; }

        $input = json_decode(file_get_contents('php://input'), true);
        $officeId = (int)($input['office_id'] ?? 0);
        $date = $input['date'] ?? '';
        $period = $input['period'] ?? 'full';
        $guestSam = is_string($input['guest_sam'] ?? null) ? trim($input['guest_sam']) : '';
        $guestSam = mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', $guestSam), 0, 100);

        if (!$officeId || !Validator::isDate($date) || !in_array($period, ['full', 'morning', 'afternoon'], true)) {
            http_response_code(400); echo json_encode(['success' => false, 'error' => 'Paramètres invalides']); return;
        }
        if ($date < date('Y-m-d')) {
            http_response_code(400); echo json_encode(['success' => false, 'error' => 'Impossible de réserver dans le passé.']); return;
        }

        $isAdmin = $this->isAdmin($user);

        // On interdit la réservation sur un créneau passé ou débuté (sauf admin)
        if (!$isAdmin && $date === date('Y-m-d')) {
            $startTime = $period === 'afternoon'
                ? $this->appConfig['booking_afternoon_start']
                : $this->appConfig['booking_morning_start'];

            $bookingStart = new DateTimeImmutable($date . ' ' . $startTime);

            if ($bookingStart <= new DateTimeImmutable()) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'error' => 'Ce créneau est déjà passé ou a commencé, réservation impossible.'
                ]);
                return;
            }
        }

        // Déterminer le bénéficiaire
        $isGuestBooking = !empty($guestSam);
        if ($isGuestBooking) {
            // Vérifier la limite de réservations pour tiers (sauf admin)
            if (!$isAdmin) {
                $maxGuest = (int)($this->appConfig['max_guest_bookings'] ?? 0);
                if ($maxGuest <= 0) {
                    http_response_code(403); echo json_encode(['success' => false, 'error' => 'Réservation pour tiers non autorisée']); return;
                }
                $stmt = $this->db->prepare("SELECT COUNT(*) FROM offices_bookings WHERE booked_by_sam = ? AND user_sam != booked_by_sam AND booking_date = ? AND cancelled_at IS NULL");
                $stmt->execute([$user['sam'], $date]);
                $guestCount = (int)$stmt->fetchColumn();
                if ($guestCount >= $maxGuest) {
                    http_response_code(403); echo json_encode(['success' => false, 'error' => "Limite de {$maxGuest} réservation(s) pour tiers atteinte pour ce jour."]); return;
                }
            }

            // Si c'est un SAM, il existe dans l'annuaire, sinon, c'est un visiteur
            $guestInfo = $this->resolveUser($guestSam);
            if (!$guestInfo) {
                $beneficiary = [
                    'sam'          => 'VISITEUR',
                    'display_name' => trim($guestSam),
                    'email'        => $user['email'],
                ];
            } else {
                // On vérifie quand même que le SAM spécifié n'est pas celui du demandeur (réservation pour soi-même et non pour un tiers)
                if ($guestInfo['sam'] != $user['sam']) {
                    // Demandeur != cible
                    $beneficiary = $guestInfo;
                }  else {
                    // Demandeur = cible
                    $beneficiary = ['sam' => $user['sam'], 'display_name' => $user['display_name'], 'email' => $user['email']];
                    $isGuestBooking = false;
                }
            }
        } else {
            $beneficiary = ['sam' => $user['sam'], 'display_name' => $user['display_name'], 'email' => $user['email']];
        }

        // Règle : pas de bureau fixe (sauf si réservation pour tiers)
        if (!$isGuestBooking) {
            $fixed = $this->db->prepare("
                SELECT o.number, f.label AS floor_label, s.label AS sector_label 
                FROM offices_assignments oa 
                JOIN offices o ON oa.office_id=o.id 
                JOIN building_floors f ON o.floor_id=f.id 
                JOIN building_sectors s ON o.sector_id=s.id 
                WHERE oa.user_sam=? 
                LIMIT 1
            ");
            $fixed->execute([$beneficiary['sam']]);
            $fixed = $fixed->fetch(PDO::FETCH_ASSOC);
            if ($fixed) {
                http_response_code(403); echo json_encode(['success' => false, 'error' => "Vous avez déjà un bureau fixe ({$fixed['number']} — Étage {$fixed['floor_label']}, {$fixed['sector_label']}). Vous ne pouvez pas vous réserver un autre bureau."]); return;
            }
        }

        // Règle : pas de conflit de période pour le bénéficiaire
        // Pour les visiteurs (sam = 'VISITEUR'), on vérifie sur sam + display_name
        // Pour les internes, on vérifie sur sam uniquement
        if ($beneficiary['sam'] === 'VISITEUR') {
            $stmt = $this->db->prepare("SELECT period FROM offices_bookings WHERE user_sam='VISITEUR' AND user_display_name=? AND booking_date=? AND cancelled_at IS NULL");
            $stmt->execute([$beneficiary['display_name'], $date]);
        } else {
            $stmt = $this->db->prepare("SELECT period FROM offices_bookings WHERE user_sam=? AND booking_date=? AND cancelled_at IS NULL");
            $stmt->execute([$beneficiary['sam'], $date]);
        }
        $existing = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($existing) && (in_array('full', $existing) || $period === 'full' || in_array($period, $existing) || (in_array('morning', $existing) && in_array('afternoon', $existing)))) {
            $label = $isGuestBooking ? "{$beneficiary['display_name']} a déjà" : "Vous avez déjà";
            http_response_code(409); echo json_encode(['success' => false, 'error' => "{$label} une réservation en conflit"]); return;
        }

        // Vérif bureau
        $stmt = $this->db->prepare("
            SELECT o.*, f.name AS floor_name, f.label AS floor_label, s.name AS sector_name, s.label AS sector_label 
            FROM offices o 
            LEFT JOIN building_floors f ON o.floor_id=f.id 
            LEFT JOIN building_sectors s ON o.sector_id=s.id 
            WHERE o.id=?
        ");
        $stmt->execute([$officeId]);
        $office = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$office) { 
            http_response_code(404); 
            echo json_encode(['success' => false, 'error' => 'Bureau introuvable']); 
            return; 
        }
        if (!in_array($office['status'], ['flex_full', 'flex_partial'])) {
            http_response_code(403); 
            echo json_encode(['success' => false, 'error' => "Ce bureau n'est pas en flex office sur le créneau demandé."]); 
            return; 
        }

        // Flex partiel
        if ($office['status'] === 'flex_partial') {
            $dow = (int)date('N', strtotime($date));
            $sc = $this->db->prepare("SELECT period FROM offices_flex_slots WHERE office_id=? AND day_of_week=?");
            $sc->execute([$officeId, $dow]);
            $slots = $sc->fetchAll(PDO::FETCH_COLUMN);
            if (empty($slots) || (!in_array('full', $slots) && !in_array($period, $slots))) {
                http_response_code(403); echo json_encode(['success' => false, 'error' => 'Non dispo ce jour']); return;
            }
        }

        // Restrictions d'équipe (vérifiées sur le bénéficiaire), sauf si admin
        $stmt = $this->db->prepare("SELECT t.name, t.ad_group FROM offices_team_restrictions otr JOIN teams t ON otr.team_id=t.id WHERE otr.office_id=?");
        $stmt->execute([$officeId]);
        $restr = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($restr) && !$isAdmin) {
            if ($isGuestBooking) {
                // Pour un tiers, on ne peut pas vérifier ses groupes AD → on fait confiance au réservant
            } else {
                $ok = false;
                foreach ($restr as $r) { foreach ($user['groups'] as $ug) { if (strcasecmp($ug, $r['ad_group']) === 0) { $ok = true; break 2; } } }
                if (!$ok) { http_response_code(403); echo json_encode(['success' => false, 'error' => 'Réservé aux équipes: ' . implode(', ', array_column($restr, 'name'))]); return; }
            }
        }

        // Bureau déjà réservé ?
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM offices_bookings WHERE office_id=? AND booking_date=? AND cancelled_at IS NULL AND (period='full' OR ?='full' OR period=?)");
        $stmt->execute([$officeId, $date, $period, $period]);
        if ($stmt->fetchColumn() > 0) { http_response_code(409); echo json_encode(['success' => false, 'error' => 'Ce bureau est déjà réservé.']); return; }

        // Insertion
        $token = bin2hex(random_bytes(32));
        $bookedBySam = $isGuestBooking ? $user['sam'] : null;
        $bookedByName = $isGuestBooking ? $user['display_name'] : null;

        $this->db->prepare("INSERT INTO offices_bookings (office_id, user_sam, user_display_name, user_email, booked_by_sam, booked_by_display_name, booking_date, period, cancel_token) VALUES (?,?,?,?,?,?,?,?,?)")
            ->execute([$officeId, $beneficiary['sam'], $beneficiary['display_name'], $beneficiary['email'] ?? '', $bookedBySam, $bookedByName, $date, $period, $token]);
        $bookingId = (int)$this->db->lastInsertId();

        // Mail au bénéficiaire ou auteur de la réservation si pour un tiers
        if (!empty($beneficiary['email'])) {
            $bookedBy = $isGuestBooking ? $user : null;
            $this->mailService->sendBookingConfirmation(
                ['id' => $bookingId, 'booking_date' => $date, 'period' => $period, 'cancel_token' => $token],
                $beneficiary,
                $office,
                $bookedBy
            );
        }

        $msg = $isGuestBooking
            ? "Bureau {$office['number']} réservé pour {$beneficiary['display_name']}"
            : "Bureau {$office['number']} réservé";
        echo json_encode(['success' => true, 'booking_id' => $bookingId, 'message' => $msg]);

        // Journalisation
        $logger = new Logger($this->db);
        if ($isGuestBooking) {
            $logger->log(
                $_SESSION['user']['sam'],
                'booking',
                "Réservation bureau : id {$bookingId} / {$office['number']} / {$office['floor_label']} {$office['sector_label']} / {$date} {$period} / tiers {$beneficiary['display_name']}"
            ); 
        } else {
            $logger->log(
                $_SESSION['user']['sam'],
                'booking',
                "Réservation bureau : id {$bookingId} / {$office['number']} / {$office['floor_label']} {$office['sector_label']} / {$date} {$period}"
            );
        }
        unset( $logger );
    }

    /**
     * Création d'une réservation de salle de réunion
     */
    public function createRoomBooking(): void
    {
        header('Content-Type: application/json');
        $user = $_SESSION['user'] ?? null;
        if (!$user) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Non authentifié']); return; }

        $input = json_decode(file_get_contents('php://input'), true);
        $roomName = is_string($input['room_name'] ?? null) ? trim($input['room_name']) : '';
        $sectorId = (int)($input['sector_id'] ?? 0);
        $date = $input['date'] ?? '';
        $startTime = $input['start_time'] ?? '';
        $endTime = $input['end_time'] ?? '';
        $subject = is_string($input['subject'] ?? null) ? trim($input['subject']) : '';
        $subject = mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', $subject), 0, 100);

        // Validations basiques
        if (!$roomName || !$sectorId || !Validator::isDate($date) || !Validator::isTime($startTime) || !Validator::isTime($endTime)) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'Paramètres invalides']); return; }
        if ($date < date('Y-m-d')) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'Impossible de réserver dans le passé']); return; }
        if ($startTime < '08:00' || $endTime > '18:00' || $startTime >= $endTime) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'Créneau invalide (8h-18h, début < fin)']); return; }

        // Interdire un créneau déjà commencé le jour même
        if ($date === date('Y-m-d') && $startTime <= date('H:i')) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Ce créneau est déjà passé. Choisissez une heure de début ultérieure.'
            ]);
            return;
        }

        // Vérifier que la salle existe et est ouverte
        $stmt = $this->db->prepare("
            SELECT
                mr.id,
                mr.name,
                mr.label,
                mr.status,
                mr.capacity,
                f.name AS floor_name,
                f.label AS floor_label,
                s.name AS sector_name,
                s.label AS sector_label
            FROM meeting_rooms mr
            JOIN building_floors f ON f.id = mr.floor_id
            JOIN building_sectors s ON s.id = mr.sector_id
            WHERE mr.name = ?
            AND mr.sector_id = ?
        ");
        $stmt->execute([$roomName, $sectorId]);
        $room = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$room || $room['status'] !== 'open') { http_response_code(403); echo json_encode(['success' => false, 'error' => 'Salle indisponible']); return; }

        // Vérifier chevauchement
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM meeting_rooms_bookings WHERE room_id = ? AND booking_date = ? AND cancelled_at IS NULL AND start_time < ? AND end_time > ?");
        $stmt->execute([$room['id'], $date, $endTime, $startTime]);
        if ($stmt->fetchColumn() > 0) { http_response_code(409); echo json_encode(['success' => false, 'error' => 'Créneau déjà réservé pour cette salle']); return; }

        $token = bin2hex(random_bytes(32));
        $this->db->prepare("INSERT INTO meeting_rooms_bookings (room_id, user_sam, user_display_name, user_email, booking_date, start_time, end_time, subject, cancel_token) VALUES (?,?,?,?,?,?,?,?,?)")
            ->execute([$room['id'], $user['sam'], $user['display_name'], $user['email'], $date, $startTime, $endTime, $subject, $token]);

        $bookingId = (int)$this->db->lastInsertId();

        // Mail de confirmation
        if (!empty($user['email'])) {
            $this->mailService->sendRoomBookingConfirmation(
                [
                    'id'           => $bookingId,
                    'booking_date' => $date,
                    'start_time'   => $startTime,
                    'end_time'     => $endTime,
                    'subject'      => $subject,
                    'cancel_token' => $token,
                ],
                [
                    'sam'          => $user['sam'],
                    'display_name' => $user['display_name'],
                    'email'        => $user['email'],
                ],
                $room
            );
        }

        echo json_encode(['success' => true, 'booking_id' => $bookingId, 'message' => "Salle " . ($room['label'] ?: $room['name']) . " réservée (" . $startTime . "–" . $endTime . ")"]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'booking',
            "Réservation salle : id {$bookingId} / {$room['label']} / {$room['floor_label']} {$room['sector_label']} / {$date} {$startTime} -> {$endTime}"
        );
        unset( $logger );
    }

    /**
     * Vérification de droits admin
     */
    private function isAdmin(array $user): bool
    {
        // Statut déjà calculé à la connexion
        if (isset($user['is_admin'])) {
            return (bool)$user['is_admin'];
        }

        // Repli : évaluation directe des règles admin (groupe AD ou SAM)
        $rules = $this->db
            ->query("SELECT identifier, principal_type FROM app_access_rules WHERE role = 'admin'")
            ->fetchAll(PDO::FETCH_ASSOC);

        $userSam = trim((string)($user['sam'] ?? ''));

        foreach ($rules as $rule) {
            $identifier = trim((string)($rule['identifier'] ?? ''));
            if ($identifier === '') {
                continue;
            }

            if (($rule['principal_type'] ?? 'group') === 'user') {
                if ($userSam !== '' && strcasecmp($userSam, $identifier) === 0) {
                    return true;
                }
            } else {
                foreach ($user['groups'] ?? [] as $ug) {
                    if (strcasecmp(trim((string)$ug), $identifier) === 0) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Indique si une réservation de bureau est déjà commencée.
     */
    private function isOfficeBookingStarted(array $booking): bool
    {
        $startTime = $booking['period'] === 'afternoon'
            ? $this->appConfig['booking_afternoon_start']
            : $this->appConfig['booking_morning_start'];

        $start = new DateTimeImmutable(
            $booking['booking_date'] . ' ' . $startTime
        );

        return $start <= new DateTimeImmutable();
    }

    /**
     * Indique si une réservation de salle est déjà commencée.
     */
    private function isRoomBookingStarted(array $booking): bool
    {
        $start = new DateTimeImmutable(
            $booking['booking_date'] . ' ' . $booking['start_time']
        );

        return $start <= new DateTimeImmutable();
    }

    /**
     * Récupération Nom / Prénom / Email à partir du CP
     */
    private function resolveUser(string $sam): ?array
    {
        $ldapConfig = require __DIR__ . '/../../config/ldap.php';
        $ldap = @ldap_connect($ldapConfig['host']);
        if (!$ldap) return null;
        ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($ldap, LDAP_OPT_REFERRALS, 0);

        // Bind avec le compte de service
        $bindDn = $ldapConfig['bind_dn'] ?? '';
        $bindPwd = $ldapConfig['bind_password'] ?? '';
        if (!empty($bindDn) && !empty($bindPwd)) {
            if (!@ldap_bind($ldap, $bindDn, $bindPwd)) { @ldap_unbind($ldap); return null; }
        } else {
            @ldap_unbind($ldap);
            return null;
        }

        $filter = "(sAMAccountName=" . ldap_escape($sam, '', LDAP_ESCAPE_FILTER) . ")";
        $result = @ldap_search($ldap, $ldapConfig['base_dn'], $filter, ['samaccountname', 'displayname', 'mail']);
        if (!$result) { @ldap_unbind($ldap); return null; }
        $entries = ldap_get_entries($ldap, $result);
        @ldap_unbind($ldap);
        if ($entries['count'] === 0) return null;

        $e = $entries[0];
        $displayName = $e['displayname'][0] ?? $sam;
        // Nettoyage du display_name (retire les parenthèses)
        $displayName = trim(preg_replace('/\s*\(.*\)\s*$/', '', $displayName));

        return [
            'sam'          => $e['samaccountname'][0],
            'display_name' => $displayName,
            'email'        => $e['mail'][0] ?? '',
        ];
    }
}

?>