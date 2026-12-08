<?php
// src/Controllers/AdminAccessController.php

class AdminAccessController
{
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    /**
     * Ajout d'un accès (via groupe AD ou CP)
     */
    public function create(): void
    {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);

        $identifier = trim($input['identifier'] ?? '');
        $role = in_array($input['role'] ?? '', ['user','admin']) ? $input['role'] : 'user';
        $principal_type = in_array($input['principal_type'] ?? '', ['group','user']) ? $input['principal_type'] : 'group';

        if (!$identifier) {
            http_response_code(400);
            echo json_encode(['success'=>false,'error'=>__('admin.err.identifier_required')]);
            return;
        }

        // Normalisation légère du SAM
        if ($principal_type === 'user') {
            $identifier = strtoupper($identifier);
        }

        $this->db->prepare("INSERT INTO app_access_rules (identifier, role, principal_type) VALUES (?, ?, ?)")
            ->execute([$identifier, $role, $principal_type]);
        $lastInsertId = $this->db->lastInsertId();

        echo json_encode(['success'=>true, 'id'=>(int)$lastInsertId]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'access',
            "Ajout accès : id {$lastInsertId} / rôle {$role} / type $principal_type / identifiant {$identifier}"
        );
        unset( $logger );
    }

    /**
     * Suppression d'un accès
     */
    public function delete(int $id): void
    {
        header('Content-Type: application/json');
        $this->db->prepare("DELETE FROM app_access_rules WHERE id=?")->execute([$id]);
        echo json_encode(['success'=>true]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'access',
            "Suppression accès : id {$id}"
        );
        unset( $logger );
    }

    /**
     * Accueil admin accès
     */
    public function index(): void
    {
        $access = $this->db->query("SELECT * FROM app_access_rules ORDER BY role, principal_type, identifier")->fetchAll(PDO::FETCH_ASSOC);
        $pageTitle = __('admin.access');
        $db = $this->db;
        $uri = $_SERVER['REQUEST_URI'];
        include __DIR__.'/../../templates/admin/layout.php';
        include __DIR__.'/../../templates/admin/access.php';
        include __DIR__.'/../../templates/admin/layout_footer.php';
    }

    /**
     * Liste des accès
     */
    public function list(): void
    {
        header('Content-Type: application/json');
        $access = $this->db->query("SELECT * FROM app_access_rules ORDER BY role, principal_type, identifier")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['access' => $access]);
    }
}

?>