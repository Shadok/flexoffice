<?php
// src/Controllers/AdminSectorController.php

class AdminSectorController
{
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    /**
     * Création secteur
     */
    public function create(): void
    {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);
        $floorId = (int)($input['floor_id'] ?? 0);
        $name = trim($input['name'] ?? '');
        $label = trim($input['label'] ?? '') ?: $name;
        $description = trim($input['description'] ?? '');
        $orientation = $input['orientation'] ?? null;
        $sortOrder = (int)($input['sort_order'] ?? 0);

        if (!$floorId || !$name) { http_response_code(400); echo json_encode(['success'=>false,'error'=>__('admin.err.sector_fields_required')]); return; }
        $this->db->prepare("INSERT INTO building_sectors (floor_id, name, label, description, orientation, sort_order) VALUES (?, ?, ?, ?, ?, ?)")->execute([$floorId, $name, $label, $description, $orientation, $sortOrder]);
        $sectorId = $this->db->lastInsertId();
        echo json_encode(['success'=>true, 'id'=>(int)$sectorId]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'sector',
            "Création secteur : id {$sectorId} / nom {$name} / label {$label} / id étage {$floorId} / orientation {$orientation}"
        );
        unset( $logger );
    }

    /**
     * Suppression secteur
     */
    public function delete(int $id): void
    {
        header('Content-Type: application/json');
        $this->db->prepare("DELETE FROM building_sectors WHERE id=?")->execute([$id]);
        echo json_encode(['success'=>true]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'sector',
            "Suppression secteur : id {$id}"
        );
        unset( $logger );
    }

    /**
     * Edition plan secteur
     */
    public function editPlan(int $sectorId): void
    {
        $sector = $this->db->prepare("SELECT s.*, f.name AS floor_name, f.label AS floor_label FROM building_sectors s JOIN building_floors f ON s.floor_id=f.id WHERE s.id=?");
        $sector->execute([$sectorId]);
        $sector = $sector->fetch(PDO::FETCH_ASSOC);
        if (!$sector) { http_response_code(404); echo "Secteur introuvable."; return; }
        $db = $this->db;
        $uri = $_SERVER['REQUEST_URI'];
        include __DIR__.'/../../templates/admin/layout.php';
        include __DIR__.'/../../templates/admin/sector-plan-editor.php';
        echo '</main></body></html>';
    }

    /**
     * Récupération plan secteur
     */
    public function getPlan(int $id): void
    {
        header('Content-Type: application/json');
        $stmt = $this->db->prepare("SELECT plan_html FROM building_sectors WHERE id=?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode(['plan_html' => $row['plan_html'] ?? '']);
    }

    /**
     * Accueil page admin secteurs
     */
    public function index(): void
    {
        $sectors = $this->db->query("
            SELECT s.*, f.label AS floor_label 
            FROM building_sectors s 
            JOIN building_floors f ON s.floor_id=f.id 
            ORDER BY f.sort_order, s.sort_order, s.name
        ")->fetchAll(PDO::FETCH_ASSOC);
        $floors = $this->db->query("SELECT * FROM building_floors ORDER BY sort_order, name")->fetchAll(PDO::FETCH_ASSOC);
        $db = $this->db;
        $pageTitle = __('admin.sectors');
        $uri = $_SERVER['REQUEST_URI'];
        include __DIR__.'/../../templates/admin/layout.php';
        include __DIR__.'/../../templates/admin/sectors.php';
        include __DIR__.'/../../templates/admin/layout_footer.php';
    }

    /**
     * Liste des secteurs
     */
    public function list(): void
    {
        header('Content-Type: application/json');
        $floorId = $_GET['floor_id'] ?? null;
        if ($floorId) {
            $stmt = $this->db->prepare("
                SELECT s.*, f.label AS floor_label 
                FROM building_sectors s 
                JOIN building_floors f ON s.floor_id=f.id 
                WHERE s.floor_id=? 
                ORDER BY s.sort_order, s.name
            ");
            $stmt->execute([(int)$floorId]);
        } else {
            $stmt = $this->db->query("
                SELECT s.*, f.label AS floor_label, 
                    (
                        SELECT COUNT(*) 
                        FROM offices o 
                        WHERE o.sector_id = s.id
                    ) AS office_count 
                FROM building_sectors s 
                JOIN building_floors f ON s.floor_id=f.id 
                ORDER BY f.sort_order, s.sort_order, s.name
            ");
        }
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Sauvegarde plan
     */
    public function savePlan(int $id): void
    {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);
        $planHtml = HtmlSanitizer::clean((string)($input['plan_html'] ?? ''));

        $stmt = $this->db->prepare("SELECT id FROM building_sectors WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) { 
            http_response_code(404); 
            echo json_encode(['success' => false, 'error' => __('admin.err.sector_not_found')]); 
            return; 
        }

        $this->db->prepare("UPDATE building_sectors SET plan_html = ? WHERE id = ?")->execute([$planHtml, $id]);
        echo json_encode(['success' => true, 'message' => 'Plan sauvegardé']);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'sector',
            "Màj plan : id secteur {$id}"
        );
        unset( $logger );
    }

    /**
     * Création des bureaux inexistants, à partir d'un plan
     */
    public function syncDesks(int $sectorId): void
    {
        header('Content-Type: application/json');

        $stmt = $this->db->prepare("SELECT id, plan_html, floor_id FROM building_sectors WHERE id = ?");
        $stmt->execute([$sectorId]);
        $sector = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$sector) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => __('admin.err.sector_not_found')]);
            return;
        }

        $html = $sector['plan_html'] ?? '';
        if (!$html) { 
            echo json_encode(['success' => true, 'created' => 0, 'skipped' => 0, 'message' => 'Aucun plan HTML']);
            return;
        }

        // Extraire tous les data-desk-number du HTML
        preg_match_all('/data-desk-number="([^"]+)"/', $html, $matches);
        $numbers = array_unique($matches[1] ?? []);

        $created = 0;
        $skipped = 0;

        foreach ($numbers as $number)
        {
            // Vérifier si le bureau existe déjà (par numéro)
            $stmt = $this->db->prepare("SELECT id FROM offices WHERE number = ?");
            $stmt->execute([$number]);
            if ($stmt->fetch()) {
                $skipped++;
                continue;
            }

            // Créer le bureau avec statut 'closed' par défaut
            $this->db->prepare("INSERT INTO offices (number, floor_id, sector_id, capacity, status) VALUES (?, ?, ?, 1, 'closed')")
                ->execute([$number, $sector['floor_id'], $sectorId]);
            $created++;
        }

        echo json_encode(['success' => true, 'created' => $created, 'skipped' => $skipped, 'message' => "{$created} bureau(x) créé(s), {$skipped} existant(s)"]);
    }

    /**
     * Màj secteur
     */
    public function update(int $id): void
    {
        header('Content-Type: application/json');

        $input          = json_decode(file_get_contents('php://input'), true);
        $name           = trim($input['name'] ?? '');
        $label          = trim($input['label'] ?? '') ?: $name;
        $description    = trim($input['description'] ?? '');
        $orientation    = $input['orientation'] ?? null;
        $sortOrder      = (int)($input['sort_order'] ?? 0);
        $floorId        = (int)($input['floor_id'] ?? 0);

        if (!$name) {
            http_response_code(400); 
            echo json_encode(['success'=>false,'error'=>__('admin.err.name_required')]);
            return;
        }

        $sql = "UPDATE building_sectors SET name=?, label=?, description=?, orientation=?, sort_order=?";
        $params = [$name, $label, $description, $orientation, $sortOrder];

        if ($floorId) {
            $sql        .= ", floor_id=?";
            $params[]   = $floorId;
        }

        $sql        .= " WHERE id=?";
        $params[]   = $id;

        $this->db->prepare($sql)->execute($params);

        echo json_encode(['success'=>true]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'sector',
            "Màj secteur : id {$id} / nom {$name} / label {$label} / id étage {$floorId} / orientation {$orientation}"
        );
        unset( $logger );
    }
}

?>