<?php
// src/Middleware/class AdminMiddleware.php

class AdminMiddleware
{
    /**
     * Contrôle du statut admin
     */
    public static function check(): void
    {
        AuthMiddleware::enforceSessionLifetime();
        // Vérifie si la session est toujours valide après application des règles de durée de vie
        if (!isset($_SESSION['user'])) {
            if (AuthMiddleware::isApiRequest()) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['success'=>false,'error'=>'Non authentifié']);
            } else {
                header('Location: /login?redirect='.urlencode($_SERVER['REQUEST_URI']));
            }
            exit;
        }

        // Statut admin déterminé à la connexion (groupe AD ou CP)
        $isAdmin = (bool)($_SESSION['user']['is_admin'] ?? false);

        if (!$isAdmin) {
            if (AuthMiddleware::isApiRequest()) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode(['success'=>false,'error'=>'Accès admin requis']);
            } else {
                http_response_code(403);
                include __DIR__.'/../../templates/errors/403.php';
            }
            exit;
        }
    }
}

?>