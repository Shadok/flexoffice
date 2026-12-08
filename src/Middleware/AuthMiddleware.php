<?php
// src/Middleware/AuthMiddleware.php

class AuthMiddleware
{
    private const ABSOLUTE_LIFETIME = 8 * 3600; // durée max depuis la connexion
    private const IDLE_LIFETIME     = 2 * 3600; // inactivité max

    /**
     * Contrôle d'identification
     */
    public static function check(): void
    {
        self::enforceSessionLifetime();

        if (!isset($_SESSION['user'])) {
            if (self::isApiRequest()) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Non authentifié']);
            } else {
                header('Location: /login?redirect=' . urlencode($_SERVER['REQUEST_URI']));
            }
            exit;
        }
    }

    /**
     * Invalide la session si elle est trop ancienne ou inactive depuis trop longtemps.
     * Publique pour être réutilisée par AdminMiddleware.
     */
    public static function enforceSessionLifetime(): void
    {
        if (!isset($_SESSION['user'])) {
            return;
        }

        $now = time();
        $loginTime    = (int)($_SESSION['login_time'] ?? 0);
        $lastActivity = (int)($_SESSION['last_activity'] ?? $now);

        if ($now - $loginTime > self::ABSOLUTE_LIFETIME
            || $now - $lastActivity > self::IDLE_LIFETIME) {
            $_SESSION = [];
            session_regenerate_id(true); // supprime l'ancienne session et en démarre une vide
            return;
        }

        $_SESSION['last_activity'] = $now;
    }

    /**
     * Est-on sur une requête de l'API ?
     */
    public static function isApiRequest(): bool
    {
        return str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')
            || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));
    }
}

?>