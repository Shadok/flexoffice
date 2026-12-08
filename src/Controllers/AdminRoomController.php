<?php
// src/Controllers/AdminRoomController.php

class AdminRoomController
{
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    /**
     * Création salle de réunion
     */
    public function create(): void
    {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);
        $name = trim($input['name'] ?? '');
        $label = trim($input['label'] ?? '');
        $floorId = (int)($input['floor_id'] ?? 0);
        $sectorId = (int)($input['sector_id'] ?? 0);
        $capacity = (int)($input['capacity'] ?? 6);
        $status = in_array($input['status'] ?? '', ['open', 'closed']) ? $input['status'] : 'open';

        if (!$name || !$floorId || !$sectorId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => __('admin.err.room_fields_required')]);
            return;
        }

        if (!preg_match('/^[a-z0-9][a-z0-9\-]*$/i', $name)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => "Le nom ne doit contenir que des lettres (sans accents), chiffres et tirets."]);
            return;
        }
        $name = strtolower($name);

        $this->db->prepare("INSERT INTO meeting_rooms (name, label, floor_id, sector_id, capacity, status) VALUES (?,?,?,?,?,?)")
            ->execute([$name, $label ?: $name, $floorId, $sectorId, $capacity, $status]);
        $roomId = (int)$this->db->lastInsertId();

        echo json_encode(['success' => true, 'id' => (int)$roomId, 'message' => "Salle '{$label}' créée"]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'room',
            "Création salle : id {$roomId} / nom {$name} / id étage {$floorId} / id secteur {$sectorId} / Capacité {$capacity}"
        );
        unset( $logger );
    }

    /**
     * Suppression salle de réunion
     */
    public function delete(int $id): void
    {
        header('Content-Type: application/json');
        $stmt = $this->db->prepare("SELECT id, name FROM meeting_rooms WHERE id = ?");
        $stmt->execute([$id]);
        $room = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$room) { http_response_code(404); echo json_encode(['success' => false, 'error' => __('admin.err.room_not_found')]); return; }

        // Vérifier s'il y a des réservations futures
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM meeting_rooms_bookings WHERE room_id = ? AND booking_date >= CURDATE() AND cancelled_at IS NULL");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            http_response_code(409);
            echo json_encode(['success' => false, 'error' => __('admin.err.delete_future_bookings')]);
            return;
        }

        $this->db->prepare("DELETE FROM meeting_rooms WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => "Salle '{$room['name']}' supprimée"]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'room',
            "Suppression salle : id {$id} / nom {$room['name']}"
        );
        unset( $logger );
    }

    /**
     * Accueil admin salles de réunion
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
        $pageTitle = __('admin.rooms');
        $db = $this->db;
        $uri = $_SERVER['REQUEST_URI'];
        include __DIR__.'/../../templates/admin/layout.php';
        include __DIR__.'/../../templates/admin/rooms.php';
        include __DIR__.'/../../templates/admin/layout_footer.php';
    }

    /**
     * Liste des salles de réunion
     */
    public function list(): void
    {
        header('Content-Type: application/json');
        $floorId = $_GET['floor_id'] ?? null;
        $sectorId = $_GET['sector_id'] ?? null;

        $sql = "
            SELECT r.*, f.name AS floor_name, f.label AS floor_label, s.name AS sector_name, s.label AS sector_label,
                (
                    SELECT COUNT(*) 
                    FROM meeting_rooms_bookings rb 
                    WHERE 
                        rb.room_id = r.id 
                        AND rb.booking_date >= CURDATE() 
                        AND rb.cancelled_at IS NULL
                ) AS upcoming_bookings
            FROM meeting_rooms r 
            JOIN building_floors f ON r.floor_id = f.id 
            JOIN building_sectors s ON r.sector_id = s.id WHERE 1=1
        ";
        $params = [];
        if ($floorId) { $sql .= " AND r.floor_id = ?"; $params[] = (int)$floorId; }
        if ($sectorId) { $sql .= " AND r.sector_id = ?"; $params[] = (int)$sectorId; }
        $sql .= " ORDER BY f.sort_order, s.sort_order, r.name";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['rooms' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    /**
     * Màj salle de réunion
     */
    public function update(int $id): void
    {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);

        $stmt = $this->db->prepare("SELECT id FROM meeting_rooms WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) { http_response_code(404); echo json_encode(['success' => false, 'error' => __('admin.err.room_not_found')]); return; }

        if (!empty($input['name']))
        {
            if (!preg_match('/^[a-z0-9][a-z0-9\-]*$/i', $input['name'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => "Le nom ne doit contenir que des lettres (sans accents), chiffres et tirets."]);
                return;
            }
            $input['name'] = strtolower($input['name']);
        }

        $fields = []; $params = [];
        if (isset($input['name'])) { $fields[] = 'name = ?'; $params[] = trim($input['name']); }
        if (isset($input['label'])) { $fields[] = 'label = ?'; $params[] = trim($input['label']); }
        if (isset($input['floor_id'])) { $fields[] = 'floor_id = ?'; $params[] = (int)$input['floor_id']; }
        if (isset($input['sector_id'])) { $fields[] = 'sector_id = ?'; $params[] = (int)$input['sector_id']; }
        if (isset($input['capacity'])) { $fields[] = 'capacity = ?'; $params[] = (int)$input['capacity']; }
        if (isset($input['status']) && in_array($input['status'], ['open', 'closed'])) { $fields[] = 'status = ?'; $params[] = $input['status']; }

        if (empty($fields)) { echo json_encode(['success' => true]); return; }

        $params[] = $id;
        $this->db->prepare("UPDATE meeting_rooms SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);
        echo json_encode(['success' => true, 'message' => 'Salle mise à jour']);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'room',
            "Màj salle : id {$id} / nom {$input['name']} / id étage {$input['floor_id']} / id secteur {$input['sector_id']} / Capacité {$input['capacity']}"
        );
        unset( $logger );
    }
}

?>