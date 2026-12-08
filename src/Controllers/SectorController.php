<?php
// src/Controllers/SectorController.php

class SectorController
{
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    /**
     * Récupération des bureaux et salles de réunions d'un secteur, ainsi que leur état, pour affichage plan
     */
    public function apiGetOffices(): void
    {
        header('Content-Type: application/json');
        $sectorId = (int)($_GET['sector_id'] ?? 0);
        $date = $_SESSION['selected_date'] ?? date('Y-m-d');
        $period = $_GET['period'] ?? 'full';
        $dow = (int)date('N', strtotime($date));

        // Requête bureaux (sans jointure offices_bookings ni offices_assignments pour éviter les doublons)
        $stmt = $this->db->prepare("
            SELECT o.id, o.number, o.status,
                s.name AS sector_name, s.orientation,
                f.name AS floor_name
            FROM offices o
            JOIN building_sectors s ON o.sector_id = s.id
            JOIN building_floors f ON o.floor_id = f.id
            WHERE o.sector_id = :sector_id
            ORDER BY o.number + 0, o.number
        ");
        $stmt->execute([':sector_id' => $sectorId]);
        $offices = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Charger TOUTES les assignations fixes pour ce secteur
        $stmtAssign = $this->db->prepare("
            SELECT oa.office_id, oa.user_display_name
            FROM offices_assignments oa
            JOIN offices o ON oa.office_id = o.id
            WHERE o.sector_id = :sector_id
        ");
        $stmtAssign->execute([':sector_id' => $sectorId]);
        $allAssignments = $stmtAssign->fetchAll(PDO::FETCH_ASSOC);

        // Indexer par office_id
        $assignmentsByOffice = [];
        foreach ($allAssignments as $a) {
            $assignmentsByOffice[$a['office_id']][] = $a['user_display_name'];
        }

        // Charger les bureaux temporairement libérés pour congés à la date demandée
        $stmtAbsences = $this->db->prepare("
            SELECT DISTINCT a.office_id
            FROM user_office_absences a
            JOIN offices_assignments oa
                ON oa.office_id = a.office_id
            AND oa.user_sam = a.user_sam
            JOIN offices o ON o.id = a.office_id
            WHERE o.sector_id = :sector_id
            AND a.enabled = 1
            AND :date BETWEEN a.start_date AND a.end_date
        ");
        $stmtAbsences->execute([
            ':sector_id' => $sectorId,
            ':date' => $date,
        ]);

        $officesOnLeave = array_fill_keys(
            array_map('intval', $stmtAbsences->fetchAll(PDO::FETCH_COLUMN)),
            true
        );

        // Charger TOUTES les restrictions d'équipes pour ce secteur
        $stmtRestrictions = $this->db->prepare("
            SELECT r.office_id, t.name AS team_name
            FROM offices_team_restrictions r
            JOIN offices o ON r.office_id = o.id
            JOIN teams t ON r.team_id = t.id
            WHERE o.sector_id = :sector_id
        ");
        $stmtRestrictions->execute([':sector_id' => $sectorId]);
        $allRestrictions = $stmtRestrictions->fetchAll(PDO::FETCH_ASSOC);

        // Indexer par office_id
        $restrictionsByOffice = [];
        foreach ($allRestrictions as $r) {
            $restrictionsByOffice[$r['office_id']][] = $r['team_name'];
        }

        // Charger TOUTES les réservations du jour pour ce secteur
        $stmtBookings = $this->db->prepare("
            SELECT b.office_id, b.user_display_name, b.period
            FROM offices_bookings b
            JOIN offices o ON b.office_id = o.id
            WHERE o.sector_id = :sector_id
            AND b.booking_date = :date
            AND b.cancelled_at IS NULL
        ");
        $stmtBookings->execute([':sector_id' => $sectorId, ':date' => $date]);
        $allBookings = $stmtBookings->fetchAll(PDO::FETCH_ASSOC);

        // Indexer par office_id
        $bookingsByOffice = [];
        foreach ($allBookings as $b) {
            $bookingsByOffice[$b['office_id']][] = $b;
        }

        foreach ($offices as &$o) {
            $officeBookings = $bookingsByOffice[$o['id']] ?? [];
            $relevantBookings = array_filter($officeBookings, function($b) use ($period) {
                return $b['period'] === 'full' || $period === 'full' || $b['period'] === $period;
            });

            // Vérifier si le bureau est réservé pour une partie de la journée uniquement
            // (quand on est en mode "full" mais que le bureau n'a que "morning" ou "afternoon")
            $isPartialBooking = false;
            if ($period === 'full') {
                $allBookings = $bookingsByOffice[$o['id']] ?? [];
                $hasMorning = false;
                $hasAfternoon = false;
                $hasFull = false;
                foreach ($allBookings as $b) {
                    if ($b['period'] === 'morning') $hasMorning = true;
                    if ($b['period'] === 'afternoon') $hasAfternoon = true;
                    if ($b['period'] === 'full') $hasFull = true;
                }
                // Si on a uniquement matin OU uniquement après-midi (sans "full"), c'est partiel
                $isPartialBooking = ($hasMorning && !$hasAfternoon && !$hasFull) || ($hasAfternoon && !$hasMorning && !$hasFull);
            }

            $occupants = array_map(fn($b) => $b['user_display_name'], $relevantBookings);

            // Gestion des congés
            $isTemporarilyFlexFull = isset($officesOnLeave[(int)$o['id']]) && in_array($o['status'], ['fixed', 'flex_partial'], true);
            $o['status_source'] = $isTemporarilyFlexFull ? 'absence' : 'base';

            // Selon le statut du bureau
            if ($o['status'] === 'closed') {
                // Un bureau fermé reste fermé, même pendant les congés du titulaire
                $o['visual_status'] = 'closed';
                $o['occupant'] = null;
            } elseif ($isTemporarilyFlexFull) {
                // Congés : le bureau devient temporairement flex total.
                // Les flex_slots ne s'appliquent donc pas pendant cette période.
                if (!empty($relevantBookings)) {
                    $o['visual_status'] = 'booked';
                    $o['occupant'] = implode(', ', $occupants);
                    $o['is_partial'] = $isPartialBooking;
                } else {
                    $o['visual_status'] = 'free';
                    $o['occupant'] = null;
                }
            } elseif ($o['status'] === 'fixed') {
                $o['visual_status'] = 'fixed';
                $o['occupant'] = $assignmentsByOffice[$o['id']] ?? null;
            } elseif ($o['status'] === 'flex_partial') {
                $sc = $this->db->prepare("
                    SELECT 1
                    FROM offices_flex_slots
                    WHERE office_id = ?
                    AND day_of_week = ?
                    AND (period = 'full' OR period = ?)
                ");
                $sc->execute([$o['id'], $dow, $period]);
                $isFlexNow = (bool)$sc->fetch();

                if ($isFlexNow) {
                    if (!empty($relevantBookings)) {
                        $o['visual_status'] = 'booked';
                        $o['occupant'] = implode(', ', $occupants);
                        $o['is_partial'] = $isPartialBooking;
                    } else {
                        $o['visual_status'] = 'free';
                        $o['occupant'] = null;
                    }
                } else {
                    $o['visual_status'] = 'fixed';
                    $o['occupant'] = $assignmentsByOffice[$o['id']] ?? null;
                }
            } elseif (!empty($relevantBookings)) {
                $o['visual_status'] = 'booked';
                $o['occupant'] = implode(', ', $occupants);
                $o['is_partial'] = $isPartialBooking;
            } else {
                $o['visual_status'] = 'free';
                $o['occupant'] = null;
            }

            // Ajout des restrictions d'équipe
            $o['restrictions'] = $restrictionsByOffice[$o['id']] ?? [];
        }
        unset($o);

        // Salles de réunion du secteur
        $stmtRooms = $this->db->prepare("SELECT r.id, r.name, r.label, r.capacity, r.status FROM meeting_rooms r WHERE r.sector_id = :sector_id ORDER BY r.name");
        $stmtRooms->execute([':sector_id' => $sectorId]);
        $rooms = $stmtRooms->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rooms as &$room) {
            if ($room['status'] === 'closed') {
                $room['visual_status'] = 'closed';
            } else {
                $rc = $this->db->prepare("SELECT COUNT(*) FROM meeting_rooms_bookings WHERE room_id = ? AND booking_date = ? AND cancelled_at IS NULL");
                $rc->execute([$room['id'], $date]);
                $room['visual_status'] = $rc->fetchColumn() > 0 ? 'booked' : 'open';
            }
        }
        unset($room);

        echo json_encode(['offices' => $offices, 'rooms' => $rooms]);
    }

    /**
     * Récupération des détails d'un bureau
     */
    public function apiGetOfficeDetails(): void
    {
        header('Content-Type: application/json');
        $officeId = (int)($_GET['office_id'] ?? 0);
        $date = $_SESSION['selected_date'] ?? date('Y-m-d');

        if (!$officeId) { echo json_encode(['success' => false]); return; }

        // Récupérer le bureau (sans jointure teams)
        $stmt = $this->db->prepare("SELECT o.id, o.number, o.status FROM offices o WHERE o.id = ?");
        $stmt->execute([$officeId]);
        $office = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$office) { echo json_encode(['success' => false]); return; }

        // Charger les équipes restreintes
        $r = $this->db->prepare("
            SELECT t.name FROM offices_team_restrictions otr 
            JOIN teams t ON otr.team_id = t.id 
            WHERE otr.office_id = ?
        ");
        $r->execute([$officeId]);
        $office['team_names'] = $r->fetchAll(PDO::FETCH_COLUMN);

        // Occupant(s) fixe(s) (assignations)
        $stmt = $this->db->prepare("SELECT user_display_name FROM offices_assignments WHERE office_id = ?");
        $stmt->execute([$officeId]);
        $fixedOccupants = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $office['fixed_occupant'] = !empty($fixedOccupants) ? implode(', ', $fixedOccupants) : null;

        // Réservations du jour
        $stmt = $this->db->prepare("SELECT user_sam, user_display_name, period FROM offices_bookings WHERE office_id = ? AND booking_date = ? AND cancelled_at IS NULL");
        $stmt->execute([$officeId, $date]);
        $todayBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Gestion réservation partielle
        $hasMorning = false;
        $hasAfternoon = false;
        $hasFull = false;
        foreach ($todayBookings as $b) {
            if ($b['period'] === 'morning') $hasMorning = true;
            if ($b['period'] === 'afternoon') $hasAfternoon = true;
            if ($b['period'] === 'full') $hasFull = true;
        }
        $office['is_partial'] = ($hasMorning && !$hasAfternoon && !$hasFull) || ($hasAfternoon && !$hasMorning && !$hasFull);

        // Prochaines réservations (3 jours)
        $stmt = $this->db->prepare("SELECT user_sam, user_display_name, booking_date, period FROM offices_bookings WHERE office_id = ? AND booking_date > ? AND booking_date <= DATE_ADD(?, INTERVAL 3 DAY) AND cancelled_at IS NULL ORDER BY booking_date, period");
        $stmt->execute([$officeId, $date, $date]);
        $upcomingBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'office' => $office,
            'today_bookings' => $todayBookings,
            'upcoming_bookings' => $upcomingBookings,
        ]);
    }

    /**
     * Récupération des détails d'une salle de réunion
     */
    public function apiGetRoomDetails(): void
    {
        header('Content-Type: application/json');
        $roomName = trim($_GET['room_name'] ?? '');
        $sectorId = (int)($_GET['sector_id'] ?? 0);
        $date = $_SESSION['selected_date'] ?? date('Y-m-d');

        if (!$roomName || !$sectorId) { echo json_encode(['success' => false]); return; }

        $stmt = $this->db->prepare("SELECT id, name, label, capacity, status FROM meeting_rooms WHERE name = ? AND sector_id = ?");
        $stmt->execute([$roomName, $sectorId]);
        $room = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$room) { echo json_encode(['success' => false]); return; }

        $stmt = $this->db->prepare("SELECT id, user_sam, user_display_name, start_time, end_time, subject FROM meeting_rooms_bookings WHERE room_id = ? AND booking_date = ? AND cancelled_at IS NULL ORDER BY start_time");
        $stmt->execute([$room['id'], $date]);
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'room' => $room, 'bookings' => $bookings]);
    }

    /**
     * Affichage d'un secteur
     */
    public function show(int $sectorId): void
    {
        $stmt = $this->db->prepare("
            SELECT s.*, f.name AS floor_name, f.label AS floor_label, f.id AS floor_id 
            FROM building_sectors s 
            JOIN building_floors f ON s.floor_id = f.id 
            WHERE s.id = ?
        ");
        $stmt->execute([$sectorId]);
        $sector = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$sector) { http_response_code(404); echo "Secteur introuvable."; return; }
        $stmt = $this->db->prepare("SELECT id, name, label FROM building_sectors WHERE floor_id = ? ORDER BY sort_order, name");
        $stmt->execute([$sector['floor_id']]);
        $siblingsSectors = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $csrfToken = $_SESSION['csrf_token'] ?? '';
        $pageTitle = __('sector.title', ['sector' => $sector['label'], 'floor' => $sector['floor_label']]);
        $extraCss = ['plan.min.css', 'desk.min.css'];
        $extraJs = ['plan-renderer.min.js', 'booking.min.js'];
        $uri = $_SERVER['REQUEST_URI'];
        include __DIR__ . '/../../templates/layout.php';
        include __DIR__ . '/../../templates/sector_view.php';
        include __DIR__ . '/../../templates/layout_footer.php';
    }
}

?>