<?php
// src/Services/OfficeStatusResolver.php

class OfficeStatusResolver
{
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    /**
     * Retourne le statut EFFECTIF d'un bureau pour une date donnée.
     * Les congés activent le mode flex_full (si actuellement fixed).
     */
    public function resolve(int $officeId, string $baseStatus, string $date): array
    {
        // Les congés ne concernent que les bureaux fixes à l'origine
        if ($baseStatus !== 'fixed') {
            return ['status' => $baseStatus, 'source' => 'base'];
        }

        // Congés → flex_full si la date tombe dans une période active
        $stmt = $this->db->prepare("
            SELECT 1 FROM user_office_absences
            WHERE office_id = ? AND enabled = 1
              AND ? BETWEEN start_date AND end_date
            LIMIT 1
        ");
        $stmt->execute([$officeId, $date]);
        if ($stmt->fetchColumn()) {
            return ['status' => 'flex_full', 'source' => 'absence'];
        }

        // Sinon : mode initial (bureaux fixe/flex_partial gardent leur statut de base)
        return ['status' => $baseStatus, 'source' => 'base'];
    }
}