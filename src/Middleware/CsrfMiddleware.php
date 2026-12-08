<?php
// src/Middleware/CsrfMiddleware.php

class CsrfMiddleware
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function check(): void
    {
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!isset($_SESSION['csrf_token']) || !is_string($sent)
            || !hash_equals($_SESSION['csrf_token'], $sent)) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Jeton CSRF invalide']);
            exit;
        }
    }
}

?>