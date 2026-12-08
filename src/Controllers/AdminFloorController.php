<?php
// src/Controllers/AdminFloorController.php

class AdminFloorController
{
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    /**
     * Création étage
     */
    public function create(): void
    {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);
        $name = trim($input['name'] ?? '');
        $label = trim($input['label'] ?? '') ?: $name;
        $description = trim($input['description'] ?? '');
        $sortOrder = (int)($input['sort_order'] ?? 0);
        if (!$name) { http_response_code(400); echo json_encode(['success'=>false,'error'=>__('admin.err.name_required')]); return; }
        $this->db->prepare("INSERT INTO building_floors (name, label, description, sort_order) VALUES (?, ?, ?, ?)")->execute([$name, $label, $description, $sortOrder]);
        $lastInsertId = $this->db->lastInsertId();
        echo json_encode(['success'=>true, 'id'=>(int)$lastInsertId]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'floor',
            "Création étage : id {$lastInsertId} / nom {$name} / label {$label}"
        );
        unset( $logger );
    }

    /**
     * Suppression étage
     */
    public function delete(int $id): void
    {
        header('Content-Type: application/json');
        $this->db->prepare("DELETE FROM building_floors WHERE id=?")->execute([$id]);
        echo json_encode(['success'=>true]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'floor',
            "Suppression étage : id {$id}"
        );
        unset( $logger );
    }

    /**
     * Liste des secteurs d'un étage
     */
    public function getSectorsByFloor(int $floorId): void
    {
        header('Content-Type: application/json');
        $stmt = $this->db->prepare("
            SELECT s.id, s.name, s.label
            FROM building_sectors s
            WHERE s.floor_id = ?
            ORDER BY s.label, s.name 
        ");
        $stmt->execute([$floorId]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Accueil admin étage
     */
    public function index(): void
    {
        $floors = $this->db->query("SELECT * FROM building_floors ORDER BY sort_order, name")->fetchAll(PDO::FETCH_ASSOC);
        $pageTitle = __('admin.floors');
        $db = $this->db;
        $uri = $_SERVER['REQUEST_URI'];
        include __DIR__.'/../../templates/admin/layout.php';
        include __DIR__.'/../../templates/admin/floors.php';
        include __DIR__.'/../../templates/admin/layout_footer.php';
    }

    /**
     * Liste des étages
     */
    public function list(): void
    {
        header('Content-Type: application/json');
        $floors = $this->db->query("
            SELECT 
                f.*, 
                (
                    SELECT COUNT(*)
                    FROM building_sectors s 
                    WHERE 
                        s.floor_id = f.id
                ) AS sector_count, 
                (
                    SELECT COUNT(*) 
                    FROM offices o 
                    WHERE 
                        o.floor_id = f.id
                ) AS office_count, 
                (
                    SELECT COUNT(*) 
                    FROM meeting_rooms mr 
                    WHERE 
                        mr.floor_id = f.id
                ) AS room_count 
            FROM building_floors f 
            ORDER BY f.sort_order, f.name
        ")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['floors' => $floors]);
    }

    /**
     * Màj d'un étage
     */
    public function update(int $id): void
    {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);
        $name = trim($input['name'] ?? '');
        $label = trim($input['label'] ?? '') ?: $name;
        $description = trim($input['description'] ?? '');
        $sortOrder = (int)($input['sort_order'] ?? 0);
        if (!$name) { http_response_code(400); echo json_encode(['success'=>false,'error'=>__('admin.err.name_required')]); return; }
        $this->db->prepare("UPDATE building_floors SET name=?, label=?, description=?, sort_order=? WHERE id=?")->execute([$name, $label, $description, $sortOrder, $id]);
        echo json_encode(['success'=>true]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'floor',
            "Màj étage : id {$id} / nom {$name} / label {$label}"
        );
        unset( $logger );
    }
}

?>