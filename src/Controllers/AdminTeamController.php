<?php
// src/Controllers/AdminTeamController.php

class AdminTeamController
{
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    /**
     * Création équipe
     */
    public function create(): void
    {
        header('Content-Type: application/json');
        $input          = json_decode(file_get_contents('php://input'), true);
        $name           = trim($input['name'] ?? '');
        $adGroup        = trim($input['ad_group'] ?? '');
        $description    = trim($input['description'] ?? '');
        if (!$name || !$adGroup) { 
            http_response_code(400); 
            echo json_encode(['success'=>false,'error'=>__('admin.err.team_fields_required')]); 
            return;
        }
        $this->db->prepare("INSERT INTO teams (name, ad_group, description) VALUES (?, ?, ?)")->execute([$name, $adGroup, $description]);
        $teamId = $this->db->lastInsertId();
        echo json_encode(['success'=>true, 'id'=>(int)$teamId]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'team',
            "Création équipe : id {$teamId} / nom {$name} / groupe AD {$adGroup}"
        );
        unset( $logger );
    }

    /**
     * Suppression équipe
     */
    public function delete(int $id): void
    {
        header('Content-Type: application/json');
        $this->db->prepare("DELETE FROM teams WHERE id=?")->execute([$id]);
        echo json_encode(['success'=>true]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'team',
            "Suppression équipe : id {$id}"
        );
        unset( $logger );
    }

    /**
     * Accueil admin équipes
     */
    public function index(): void
    {
        $pageTitle = __('admin.teams');
        $uri = $_SERVER['REQUEST_URI'];
        include __DIR__.'/../../templates/admin/layout.php';
        include __DIR__.'/../../templates/admin/teams.php';
        include __DIR__.'/../../templates/admin/layout_footer.php';
    }

    /**
     * Liste des équipes
     */
    public function list(): void
    {
        header('Content-Type: application/json');
        $stmt = $this->db->query("
            SELECT t.*, 
                (SELECT COUNT(*) FROM offices_team_restrictions otr WHERE otr.team_id = t.id) AS office_count
            FROM teams t 
            ORDER BY t.name
        ");
        echo json_encode(['teams' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    /**
     * Màj d'une équipe
     */
    public function update(int $id): void
    {
        header('Content-Type: application/json');
        $input          = json_decode(file_get_contents('php://input'), true);
        $name           = trim($input['name'] ?? '');
        $adGroup        = trim($input['ad_group'] ?? '');
        $description    = trim($input['description'] ?? '');
        if (!$name || !$adGroup) { 
            http_response_code(400); 
            echo json_encode(['success'=>false,'error'=>__('admin.err.team_fields_required')]); 
            return;
        }
        $this->db->prepare("UPDATE teams SET name=?, ad_group=?, description=? WHERE id=?")->execute([$name, $adGroup, $description, $id]);
        echo json_encode(['success'=>true]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'team',
            "Màj équipe : id {$id} / nom {$name} / groupe AD {$adGroup}"
        );
        unset( $logger );
    }
}

?>