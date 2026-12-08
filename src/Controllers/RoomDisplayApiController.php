<?php
// src/Controllers/RoomDisplayApiController.php

/**
 * API en lecture seule destinée aux écrans d'affichage devant les salles de réunion.
 * Pas de session utilisateur : l'accès est protégé par une clé d'API (config/app.php, room_display_api_key).
 */
class RoomDisplayApiController
{
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    /**
     * GET /api/room-display?id=<id> ou ?name=<nom>
     */
    public function show(): void
    {
        header('Content-Type: application/json');
        header('Cache-Control: no-store');

        if (!$this->isAuthorized()) {
            return;
        }

        $id = (int)($_GET['id'] ?? 0);
        $name = trim((string)($_GET['name'] ?? ''));
        if ($id <= 0 && $name === '') {
            $this->fail(400, 'Paramètre id ou name requis');
            return;
        }

        if ($id > 0) {
            $stmt = $this->db->prepare("SELECT id, label, capacity, status FROM meeting_rooms WHERE id = ?");
            $stmt->execute([$id]);
        } else {
            $stmt = $this->db->prepare("SELECT id, label, capacity, status FROM meeting_rooms WHERE name = ?");
            $stmt->execute([$name]);
        }
        $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($rooms) === 0) {
            $this->fail(404, 'Salle introuvable');
            return;
        }
        // Le nom n'est unique que par secteur : on refuse de deviner
        if (count($rooms) > 1) {
            $this->fail(409, 'Plusieurs salles portent ce nom, utilisez le paramètre id');
            return;
        }

        $room = $rooms[0];
        $roomId = (int)$room['id'];
        $today = date('Y-m-d');
        $now = date('H:i:s');
        $columns = "user_display_name, booking_date, start_time, end_time, subject";

        $stmt = $this->db->prepare("
            SELECT {$columns} FROM meeting_rooms_bookings
            WHERE room_id = ? AND cancelled_at IS NULL
              AND booking_date = ? AND start_time <= ? AND end_time > ?
            ORDER BY start_time LIMIT 1
        ");
        $stmt->execute([$roomId, $today, $now, $now]);
        $current = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $stmt = $this->db->prepare("
            SELECT {$columns} FROM meeting_rooms_bookings
            WHERE room_id = ? AND cancelled_at IS NULL
              AND (booking_date > ? OR (booking_date = ? AND start_time > ?))
            ORDER BY booking_date, start_time LIMIT 1
        ");
        $stmt->execute([$roomId, $today, $today, $now]);
        $next = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        echo json_encode([
            'success'         => true,
            'generated_at'    => date('c'),
            'room'            => [
                'label'    => $room['label'],
                'capacity' => (int)$room['capacity'],
                'status'   => $room['status'],
            ],
            'current_booking' => $current,
            'next_booking'    => $next,
        ]);
    }

    /**
     * Contrôle de la clé d'API (en-tête X-API-Key ou Authorization: Bearer).
     * L'API est désactivée tant qu'aucune clé n'est configurée.
     */
    private function isAuthorized(): bool
    {
        $appConfig = require __DIR__ . '/../../config/app.php';
        $expected = (string)($appConfig['room_display_api_key'] ?? '');
        if ($expected === '') {
            $this->fail(403, 'API désactivée');
            return false;
        }

        $sent = (string)($_SERVER['HTTP_X_API_KEY'] ?? '');
        if ($sent === '' && preg_match('/^Bearer\s+(.+)$/i', (string)($_SERVER['HTTP_AUTHORIZATION'] ?? ''), $m)) {
            $sent = trim($m[1]);
        }

        if ($sent === '' || !hash_equals($expected, $sent)) {
            header('WWW-Authenticate: Bearer');
            $this->fail(401, 'Clé d\'API invalide');
            return false;
        }

        return true;
    }

    private function fail(int $code, string $message): void
    {
        http_response_code($code);
        echo json_encode(['success' => false, 'error' => $message]);
    }
}

?>
