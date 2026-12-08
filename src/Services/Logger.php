<?php
// src/Services/Logger.php

class Logger
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Enregistre une action dans les logs
     */
    public function log(string $userSam, string $actionType, string $actionText): void
    {
        $ip = Request::clientIp() ?: null;
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

        $this->db->prepare("
            INSERT INTO action_logs (user_sam, action_type, action_text, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?)
        ")->execute([$userSam, $actionType, $actionText, $ip, $userAgent]);
    }
}

?>