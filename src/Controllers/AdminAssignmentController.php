<?php
// src/Controllers/AdminAssignmentController.php

class AdminAssignmentController
{
    private PDO $db;

    public function __construct(PDO $db) { $this->db = $db; }

    /**
     * Création affectation de bureau
     */
    public function create(): void
    {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);
        $officeId = (int)($input['office_id'] ?? 0);
        $userSam = trim($input['user_sam'] ?? '');
        $displayName = trim($input['user_display_name'] ?? '');

        if (!$officeId || !$userSam) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => __('admin.err.office_and_cp_required')]);
            return;
        }

        // Résoudre le display_name via LDAP si non fourni
        if (!$displayName) {
            $ldapService = new LdapService(require __DIR__ . '/../../config/ldap.php');
            $resolved = $ldapService->resolveUser($userSam);
            $displayName = $resolved ? $resolved['display_name'] : $userSam;
        }

        $this->db->prepare("INSERT INTO offices_assignments (office_id, user_sam, user_display_name) VALUES (?,?,?)")
            ->execute([$officeId, $userSam, $displayName]);
        $lastInsertId = $this->db->lastInsertId();

        // Passer le bureau en statut 'fixed' automatiquement
        $this->db->prepare("UPDATE offices SET status = 'fixed' WHERE id = ?")->execute([$officeId]);

        echo json_encode(['success' => true, 'id' => (int)$lastInsertId]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'assignment',
            "Création assignation : id {$lastInsertId} / id bureau {$officeId} / CP {$userSam}"
        );
        unset( $logger );
    }

    /**
     * Suppression affectation de bureau
     */
    public function delete(int $id): void
    {
        header('Content-Type: application/json');

        // Récupérer l'office_id avant suppression
        $stmt = $this->db->prepare("SELECT office_id FROM offices_assignments WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->db->prepare("DELETE FROM offices_assignments WHERE id = ?")->execute([$id]);

        // Si plus aucune assignation sur ce bureau, remettre en 'flex_full'
        if ($row) {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM offices_assignments WHERE office_id = ?");
            $stmt->execute([$row['office_id']]);
            if ($stmt->fetchColumn() == 0) {
                $this->db->prepare("UPDATE offices SET status = 'flex_full' WHERE id = ? AND status = 'fixed'")
                    ->execute([$row['office_id']]);
            }
        }

        echo json_encode(['success' => true]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'assignment',
            "Suppression assignation : id {$id} / id bureau {$row['office_id']}"
        );
        unset( $logger );
    }

    /**
     * Accueil admin affectations de bureaux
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
        $pageTitle = __('admin.fixed_assignments');
        $uri = $_SERVER['REQUEST_URI'];
        include __DIR__ . '/../../templates/admin/layout.php';
        include __DIR__ . '/../../templates/admin/assignments.php';
        include __DIR__.'/../../templates/admin/layout_footer.php';
    }

    /**
     * Liste des affectations de bureaux
     */
    public function list(): void
    {
        header('Content-Type: application/json');
        $floorId = $_GET['floor_id'] ?? null;
        $sectorId = $_GET['sector_id'] ?? null;

        $sql = "SELECT oa.*, o.number AS office_number, o.floor_id, o.sector_id, f.name AS floor_name, f.label AS floor_label, s.name AS sector_name, s.label AS sector_label
                FROM offices_assignments oa
                JOIN offices o ON oa.office_id = o.id
                JOIN building_floors f ON o.floor_id = f.id
                JOIN building_sectors s ON o.sector_id = s.id
                WHERE 1=1";
        $params = [];
        if ($floorId) { $sql .= " AND o.floor_id = ?"; $params[] = (int)$floorId; }
        if ($sectorId) { $sql .= " AND o.sector_id = ?"; $params[] = (int)$sectorId; }
        $sql .= " ORDER BY o.number + 0, o.number";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['assignments' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    /**
     * Màj d'une affectation de bureau
     */
    public function update(int $id): void
    {
        header('Content-Type: application/json');
        $input = json_decode(file_get_contents('php://input'), true);
        $officeId = (int)($input['office_id'] ?? 0);
        $userSam = trim($input['user_sam'] ?? '');
        $displayName = trim($input['user_display_name'] ?? '');

        if (!$officeId || !$userSam) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => __('admin.err.office_and_cp_required')]);
            return;
        }

        // Résoudre le display_name via LDAP si non fourni
        if (!$displayName) {
            $ldapService = new LdapService(require __DIR__ . '/../../config/ldap.php');
            $resolved = $ldapService->resolveUser($userSam);
            $displayName = $resolved ? $resolved['display_name'] : $userSam;
        }

        // Récupérer l'ancien office_id pour éventuellement remettre en 'flex_full'
        $stmt = $this->db->prepare("SELECT office_id FROM offices_assignments WHERE id = ?");
        $stmt->execute([$id]);
        $old = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$old) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => __('admin.err.assignment_not_found')]);
            return;
        }

        $this->db->prepare("UPDATE offices_assignments SET office_id = ?, user_sam = ?, user_display_name = ? WHERE id = ?")
            ->execute([$officeId, $userSam, $displayName, $id]);

        // Passer le nouveau bureau en 'fixed'
        $this->db->prepare("UPDATE offices SET status = 'fixed' WHERE id = ?")->execute([$officeId]);

        // Si l'ancien bureau n'a plus d'assignations, remettre en 'flex_full'
        if ($old['office_id'] != $officeId) {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM offices_assignments WHERE office_id = ?");
            $stmt->execute([$old['office_id']]);
            if ($stmt->fetchColumn() == 0) {
                $this->db->prepare("UPDATE offices SET status = 'flex_full' WHERE id = ? AND status = 'fixed'")
                    ->execute([$old['office_id']]);
            }
        }

        echo json_encode(['success' => true]);

        // Journalisation
        $logger = new Logger($this->db);
        $logger->log(
            $_SESSION['user']['sam'],
            'assignment',
            "Màj assignation : id {$id} / id ancien bureau {$old['office_id']} / id nouveau bureau {$officeId} / CP {$userSam}"
        );
        unset( $logger );
    }
}

?>