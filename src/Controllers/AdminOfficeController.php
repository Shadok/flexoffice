<?php
// src/Controllers/AdminOfficeController.php

class AdminOfficeController
{
    private PDO $db;

    public function __construct(PDO $db) { $this->db = $db; }

    /**
     * Création bureau
     */
    public function create(): void
    {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);

        $number = trim($input['number'] ?? '');
        $floorId = (int)($input['floor_id'] ?? 0);
        $sectorId = (int)($input['sector_id'] ?? 0);
        $capacity = (int)($input['capacity'] ?? 1);
        $status = in_array($input['status'] ?? '', ['closed', 'fixed', 'flex_full', 'flex_partial']) ? $input['status'] : 'closed';
        $teamIds = $input['team_ids'] ?? [];

        if (!$number || !$floorId || !$sectorId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => __('admin.err.office_fields_required')]);
            return;
        }

        // Vérifier unicité du numéro
        $stmt = $this->db->prepare("SELECT id FROM offices WHERE number = ?");
        $stmt->execute([$number]);
        if ($stmt->fetch()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'error' => "Le bureau '{$number}' existe déjà"]);
            return;
        }

        $this->db->prepare("INSERT INTO offices (number, floor_id, sector_id, capacity, status) VALUES (?,?,?,?,?)")
            ->execute([$number, $floorId, $sectorId, $capacity, $status]);
        $officeId = (int)$this->db->lastInsertId();

        // Sauvegarder les restrictions d'équipe
        if (is_array($teamIds) && !empty($teamIds)) {
            $stmt = $this->db->prepare("INSERT INTO offices_team_restrictions (office_id, team_id) VALUES (?, ?)");
            foreach ($teamIds as $tid) {
                $stmt->execute([$officeId, (int)$tid]);
            }
        }

        echo json_encode(['success' => true, 'id' => $officeId, 'message' => "Bureau '{$number}' créé"]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'office',
            "Création bureau : id {$officeId} / numéro {$number} / id étage {$floorId} / id secteur {$sectorId} / Statut {$status}"
        );
        unset( $logger );
    }

    /**
     * Suppression bureau
     */
    public function delete(int $id): void
    {
        header('Content-Type: application/json');

        $stmt = $this->db->prepare("SELECT id, number FROM offices WHERE id = ?");
        $stmt->execute([$id]);
        $office = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$office) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => __('admin.err.office_not_found')]);
            return;
        }

        // Vérifier s'il y a des réservations futures
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM offices_bookings WHERE office_id = ? AND booking_date >= CURDATE() AND cancelled_at IS NULL");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            http_response_code(409);
            echo json_encode(['success' => false, 'error' => __('admin.err.delete_future_bookings')]);
            return;
        }

        $this->db->prepare("DELETE FROM offices WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => "Bureau '{$office['number']}' supprimé"]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'office',
            "Suppression bureau : id {$id} / numéro {$office['number']}"
        );
        unset( $logger );
    }

    /**
     * Jour/période en flex partiel d'un bureau
     */
    public function getFlexSlots(int $officeId): void
    {
        header('Content-Type: application/json');
        $stmt = $this->db->prepare("SELECT day_of_week, period FROM offices_flex_slots WHERE office_id = ? ORDER BY day_of_week, period");
        $stmt->execute([$officeId]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Restrictions d'équipes sur un bureau flex
     */
    public function getRestrictions(int $officeId): void
    {
        header('Content-Type: application/json');
        $stmt = $this->db->prepare("
            SELECT otr.team_id, t.name AS team_name 
            FROM offices_team_restrictions otr 
            JOIN teams t ON otr.team_id = t.id 
            WHERE 
                otr.office_id = ?
        ");
        $stmt->execute([$officeId]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Accueil admin bureaux
     */
    public function index(): void
    {
        $floors = $this->db->query("SELECT id, name, label FROM building_floors ORDER BY sort_order, name")->fetchAll(PDO::FETCH_ASSOC);
        $sectors = $this->db->query("
            SELECT s.id, s.name, s.label, s.floor_id, f.name AS floor_name, f.label AS floor_label 
            FROM building_sectors s 
            JOIN building_floors f ON s.floor_id = f.id 
            ORDER BY f.sort_order, s.sort_order, s.name
        ")->fetchAll(PDO::FETCH_ASSOC);
        $teams = $this->db->query("SELECT id, name FROM teams ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
        $pageTitle = __('admin.offices');
        $uri = $_SERVER['REQUEST_URI'];
        include __DIR__.'/../../templates/admin/layout.php';
        include __DIR__.'/../../templates/admin/offices.php';
        include __DIR__.'/../../templates/admin/layout_footer.php';
    }

    /**
     * Liste des bureaux
     */
    public function list(): void
    {
        header('Content-Type: application/json');
        $floorId = $_GET['floor_id'] ?? null;
        $sectorId = $_GET['sector_id'] ?? null;
        $status = $_GET['status'] ?? null;

        $sql = "SELECT o.*, f.name AS floor_name, f.label AS floor_label, s.name AS sector_name, s.label AS sector_label
                FROM offices o
                JOIN building_floors f ON o.floor_id = f.id
                JOIN building_sectors s ON o.sector_id = s.id
                WHERE 1=1";
        $params = [];

        if ($floorId) { $sql .= " AND o.floor_id = ?"; $params[] = (int)$floorId; }
        if ($sectorId) { $sql .= " AND o.sector_id = ?"; $params[] = (int)$sectorId; }
        if ($status) { $sql .= " AND o.status = ?"; $params[] = $status; }

        $sql .= " ORDER BY o.number + 0, o.number";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $offices = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Charger les noms d'équipes restreintes pour chaque bureau
        foreach ($offices as &$o) {
            $r = $this->db->prepare("
                SELECT t.id, t.name 
                FROM offices_team_restrictions otr 
                JOIN teams t ON otr.team_id = t.id 
                WHERE otr.office_id = ? 
                ORDER BY t.name
            ");
            $r->execute([$o['id']]);
            $teams = $r->fetchAll(PDO::FETCH_ASSOC);
            $o['team_names'] = array_column($teams, 'name');
            $o['team_ids'] = array_column($teams, 'id');
        }
        unset($o);

        echo json_encode(['offices' => $offices]);
    }

    /**
     * Enregistrement des périodes de flex partiel d'un bureau
     */
    public function saveFlexSlots(int $id): void
    {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);
        $slots = $input['slots'] ?? [];

        // Vérifier que le bureau existe et est en flex_partial
        $stmt = $this->db->prepare("SELECT id, status FROM offices WHERE id = ?");
        $stmt->execute([$id]);
        $office = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$office) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => __('admin.err.office_not_found')]);
            return;
        }

        // Supprimer les anciens slots
        $this->db->prepare("DELETE FROM offices_flex_slots WHERE office_id = ?")->execute([$id]);

        // Insérer les nouveaux
        if (!empty($slots)) {
            $stmt = $this->db->prepare("INSERT INTO offices_flex_slots (office_id, day_of_week, period) VALUES (?, ?, ?)");
            foreach ($slots as $s) {
                $stmt->execute([$id, (int)$s['day_of_week'], $s['period']]);
            }
        }

        echo json_encode(['success' => true]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'office',
            "Màj périodes flex bureau : id {$id}"
        );
        unset( $logger );
    }

    /**
     * Enregistrement des restrictions d'équipes d'un bureau
     */
    public function saveRestrictions(int $officeId): void
    {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);
        $teamIds = $input['team_ids'] ?? [];

        $this->db->prepare("DELETE FROM offices_team_restrictions WHERE office_id = ?")->execute([$officeId]);
        $stmt = $this->db->prepare("INSERT INTO offices_team_restrictions (office_id, team_id) VALUES (?, ?)");
        foreach ($teamIds as $tid) {
            $stmt->execute([$officeId, (int)$tid]);
        }
        echo json_encode(['success' => true]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'office',
            "Màj restrictions bureau : id {$officeId}"
        );
        unset( $logger );
    }

    /**
     * Màj d'un bureau
     */
    public function update(int $id): void
    {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);

        $stmt = $this->db->prepare("SELECT id, status FROM offices WHERE id = ?");
        $stmt->execute([$id]);
        $office = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$office) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => __('admin.err.office_not_found')]);
            return;
        }

        $fields = [];
        $params = [];

        if (isset($input['status'])) {
            $newStatus = $input['status'];
            $fields[] = 'status = ?';
            $params[] = $newStatus;

            // Si on passe en flex_full, supprimer les assignations fixes
            if ($newStatus === 'flex_full' && $office['status'] !== 'flex_full') {
                $this->db->prepare("DELETE FROM offices_assignments WHERE office_id = ?")->execute([$id]);
            }

            // Si le statut n'est plus flex_partial, nettoyer les flex_slots
            if ($newStatus !== 'flex_partial' && $office['status'] === 'flex_partial') {
                $this->db->prepare("DELETE FROM offices_flex_slots WHERE office_id = ?")->execute([$id]);
            }
        }

        if (isset($input['number'])) {
            $newNumber = trim($input['number']);
            // Ne vérifier l'unicité que si le numéro change réellement
            $stmt = $this->db->prepare("SELECT number FROM offices WHERE id = ?");
            $stmt->execute([$id]);
            $currentNumber = $stmt->fetchColumn();
            
            if ($newNumber !== $currentNumber) {
                $check = $this->db->prepare("SELECT id FROM offices WHERE number = ? AND id != ?");
                $check->execute([$newNumber, $id]);
                if ($check->fetch()) {
                    http_response_code(409);
                    echo json_encode(['success' => false, 'error' => __('admin.err.office_number_exists')]);
                    return;
                }
            }
            $fields[] = 'number = ?';
            $params[] = $newNumber;
        }
        if (isset($input['floor_id'])) { $fields[] = 'floor_id = ?'; $params[] = (int)$input['floor_id']; }
        if (isset($input['sector_id'])) { $fields[] = 'sector_id = ?'; $params[] = (int)$input['sector_id']; }
        if (isset($input['capacity'])) { $fields[] = 'capacity = ?'; $params[] = (int)$input['capacity']; }
        if (isset($input['status']) && in_array($input['status'], ['closed', 'fixed', 'flex_full', 'flex_partial'])) {
            $fields[] = 'status = ?';
            $params[] = $input['status'];
        }

        if (!empty($fields)) {
            $params[] = $id;
            $this->db->prepare("UPDATE offices SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);
        }

        // Sauvegarder les restrictions d'équipe
        if (isset($input['team_ids']) && is_array($input['team_ids'])) {
            $this->db->prepare("DELETE FROM offices_team_restrictions WHERE office_id = ?")->execute([$id]);
            $stmt = $this->db->prepare("INSERT INTO offices_team_restrictions (office_id, team_id) VALUES (?, ?)");
            foreach ($input['team_ids'] as $tid) {
                $stmt->execute([$id, (int)$tid]);
            }
        }

        echo json_encode(['success' => true, 'message' => 'Bureau mis à jour']);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'office',
            "Màj bureau : id {$id} / id étage {$input['floor_id']} / id secteur {$input['sector_id']} / Statut {$input['status']} / Ancien statut {$office['status']}"
        );
        unset( $logger );
    }
}

?>