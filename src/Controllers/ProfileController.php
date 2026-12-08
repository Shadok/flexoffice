<?php
// src/Controllers/ProfileController.php

class ProfileController
{
    private PDO $db;
    private OfficeStatusResolver $resolver;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->resolver = new OfficeStatusResolver($db);
    }

    /**
     * Enregistrement de la langue préférée de l'utilisateur.
     * Elle s'applique à l'interface et aux e-mails qui lui sont envoyés.
     */
    public function updateLocale(): void
    {
        header('Content-Type: application/json');

        $user = $_SESSION['user'] ?? null;
        if (!$user) { http_response_code(401); echo json_encode(['success' => false, 'error' => __('profile.err.not_authenticated')]); return; }

        $locale = (string)($_POST['locale'] ?? '');

        try {
            $preferences = new UserPreferences($this->db);
            if (!$preferences->setLocale((string)$user['sam'], $locale)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => __('profile.err.unsupported_locale')]);
                return;
            }

            Language::setLocale($locale);

            echo json_encode(['success' => true]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Suppression d'une absence
     */
    public function deleteAbsence(): void
    {
        header('Content-Type: application/json');

        $user = $_SESSION['user'] ?? null;
        if (!$user) { http_response_code(401); echo json_encode(['success' => false, 'error' => __('profile.err.not_authenticated')]); return; }

        $absenceId = (int)($_POST['absence_id'] ?? 0);

        try {
            $stmt = $this->db->prepare("
                DELETE FROM user_office_absences
                WHERE id = ? AND user_sam = ?
            ");
            $stmt->execute([$absenceId, $user['sam']]);

            echo json_encode(['success' => true, 'message' => 'Absence supprimée']);

            // Journalisation
            $logger = new Logger($this->db);
            $logger->log(
                $_SESSION['user']['sam'],
                'user_profile',
                "Suppression absence : id {$absenceId}"
            );
            unset( $logger );
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Affichage du profil utilisateur
     */
    public function index(): void
    {
        $user = $_SESSION['user'] ?? null;
        if (!$user) { http_response_code(401); echo 'Non authentifié'; return; }

        $userSam = $user['sam'];

        // Récupérer le bureau fixe
        $stmt = $this->db->prepare("
            SELECT
                o.*,
                f.label AS floor_label,
                f.name AS floor_name,
                s.label AS sector_label,
                s.name AS sector_name
            FROM offices_assignments oa
            JOIN offices o ON o.id = oa.office_id
            JOIN building_floors f ON f.id = o.floor_id
            JOIN building_sectors s ON s.id = o.sector_id
            WHERE oa.user_sam = ?
            AND o.status IN ('fixed', 'flex_partial')
            LIMIT 1
        ");
        $stmt->execute([$userSam]);
        $fixedOffice = $stmt->fetch(PDO::FETCH_ASSOC);

        $remoteWorkDays = [];
        $absences = [];

        // Sans bureau fixe, seules les options indépendantes du bureau (langue) sont affichées
        if ($fixedOffice) {
            $officeId = $fixedOffice['id'];

            // Récupérer les jours de télétravail actuels
            $stmt = $this->db->prepare("
                SELECT day_of_week
                FROM offices_flex_slots
                WHERE office_id = ? AND period = 'full'
                ORDER BY day_of_week
            ");
            $stmt->execute([$officeId]);
            $remoteWorkDays = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

            // Récupérer les congés actifs et passés
            $stmt = $this->db->prepare("
                SELECT * FROM user_office_absences
                WHERE office_id = ?
                ORDER BY start_date DESC
            ");
            $stmt->execute([$officeId]);
            $absences = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        $pageTitle = __('profile.title');
        $extraCss = ['plan.min.css'];
        $uri = $_SERVER['REQUEST_URI'];
        include __DIR__.'/../../templates/layout.php';
        include __DIR__.'/../../templates/profile.php';
        include __DIR__.'/../../templates/layout_footer.php';
    }

    /**
     * Création/modification d'une absence (congés)
     */
    public function saveAbsence(): void
    {
        header('Content-Type: application/json');

        $user = $_SESSION['user'] ?? null;
        if (!$user) { http_response_code(401); echo json_encode(['success' => false, 'error' => __('profile.err.not_authenticated')]); return; }

        $officeId = (int)($_POST['office_id'] ?? 0);
        $absenceId = (int)($_POST['absence_id'] ?? 0);
        $startDate = $_POST['start_date'] ?? '';
        $endDate = $_POST['end_date'] ?? '';
        $enabled = isset($_POST['enabled']) ? 1 : 0;

        // Vérifier que le bureau appartient à l'utilisateur
        $stmt = $this->db->prepare("
            SELECT 1
            FROM offices_assignments oa
            JOIN offices o ON o.id = oa.office_id
            WHERE oa.user_sam = ?
            AND oa.office_id = ?
            AND o.status IN ('fixed', 'flex_partial')
            LIMIT 1
        ");
        $stmt->execute([$user['sam'], $officeId]);

        if (!$stmt->fetchColumn()) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'error' => __('profile.err.not_your_office')
            ]);
            return;
        }

        // Valider les dates
        if (!$startDate || !$endDate || strtotime($startDate) > strtotime($endDate)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => __('profile.err.invalid_dates')]);
            return;
        }

        try {
            if ($absenceId > 0) {
                // Mise à jour
                $stmt = $this->db->prepare("
                    UPDATE user_office_absences
                    SET start_date = ?, end_date = ?, enabled = ?
                    WHERE id = ? AND office_id = ? AND user_sam = ?
                ");
                $stmt->execute([$startDate, $endDate, $enabled, $absenceId, $officeId, $user['sam']]);

                // Journalisation
                $logger = new Logger($this->db);
                $logger->log(
                    $_SESSION['user']['sam'],
                    'user_profile',
                    "Màj absence : id {$absenceId} / $startDate -> $endDate"
                );
            } else {
                // Création
                $stmt = $this->db->prepare("
                    INSERT INTO user_office_absences (user_sam, office_id, start_date, end_date, enabled)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$user['sam'], $officeId, $startDate, $endDate, $enabled]);
                $absenceId = $this->db->lastInsertId();

                // Journalisation
                $logger = new Logger($this->db);
                $logger->log(
                    $_SESSION['user']['sam'],
                    'user_profile',
                    "Ajout absence : id {$absenceId} / $startDate -> $endDate"
                );
            }

            echo json_encode(['success' => true, 'message' => 'Absence enregistrée']);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Mise à jour des jours de télétravail
     */
    public function updateRemoteWorkDays(): void
    {
        header('Content-Type: application/json');

        $user = $_SESSION['user'] ?? null;
        if (!$user) { http_response_code(401); echo json_encode(['success' => false, 'error' => __('profile.err.not_authenticated')]); return; }

        $days = $_POST['days'] ?? [];
        $officeId = (int)($_POST['office_id'] ?? 0);

        // Vérifier que le bureau appartient à l'utilisateur
        $stmt = $this->db->prepare("
            SELECT 1
            FROM offices_assignments oa
            JOIN offices o ON o.id = oa.office_id
            WHERE oa.user_sam = ?
            AND oa.office_id = ?
            AND o.status IN ('fixed', 'flex_partial')
            LIMIT 1
        ");
        $stmt->execute([$user['sam'], $officeId]);

        if (!$stmt->fetchColumn()) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'error' => __('profile.err.not_your_office')
            ]);
            return;
        }

        // Valider les jours (1=lundi à 5=vendredi)
        $days = array_values(array_unique(array_filter(
            array_map('intval', $days),
            fn(int $day): bool => $day >= 1 && $day <= 5
        )));

        try {
            $this->db->beginTransaction();

            // Supprimer les créneaux TT existants
            $stmt = $this->db->prepare("
                DELETE FROM offices_flex_slots
                WHERE office_id = ? AND period = 'full'
            ");
            $stmt->execute([$officeId]);

            // Insérer les nouveaux jours TT
            if ($days) {
                $stmt = $this->db->prepare("
                    INSERT INTO offices_flex_slots (office_id, day_of_week, period)
                    VALUES (?, ?, 'full')
                ");
                foreach ($days as $day) {
                    $stmt->execute([$officeId, $day]);
                }

                // Mettre à jour le statut du bureau en flex_partial
                $stmt = $this->db->prepare("UPDATE offices SET status = 'flex_partial' WHERE id = ?");
                $stmt->execute([$officeId]);

                // Journalisation
                $logger = new Logger($this->db);
                $logger->log(
                    $_SESSION['user']['sam'],
                    'user_profile',
                    "Définition jours de TT : " . implode( ', ', $days)
                );
                unset( $logger );
            } else {
                // Aucun jour TT : retour à fixed
                $stmt = $this->db->prepare("UPDATE offices SET status = 'fixed' WHERE id = ?");
                $stmt->execute([$officeId]);

                // Journalisation
                $logger = new Logger($this->db);
                $logger->log(
                    $_SESSION['user']['sam'],
                    'user_profile',
                    "Suppression jours de TT"
                );
                unset( $logger );
            }

            $this->db->commit();
            echo json_encode(['success' => true, 'message' => 'Jours de télétravail mis à jour']);
        } catch (Throwable $e) {
            $this->db->rollBack();
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
}
?>