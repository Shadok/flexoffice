<?php
// src/Services/UserPreferences.php

/**
 * Préférences propres à un utilisateur, conservées entre deux sessions.
 *
 * Les comptes proviennent de l'annuaire LDAP : il n'existe pas de table
 * d'utilisateurs, la clé est donc le SAM account name.
 */
class UserPreferences
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Langue enregistrée par l'utilisateur, ou null s'il n'en a jamais choisi.
     */
    public function locale(?string $userSam): ?string
    {
        if ($userSam === null || $userSam === '') {
            return null;
        }

        $stmt = $this->db->prepare("SELECT locale FROM user_preferences WHERE user_sam = ?");
        $stmt->execute([$userSam]);
        $locale = $stmt->fetchColumn();

        return Language::isSupported($locale) ? $locale : null;
    }

    /**
     * Enregistre la langue d'un utilisateur.
     *
     * @return bool false si le code langue n'est pas pris en charge
     */
    public function setLocale(string $userSam, string $locale): bool
    {
        if ($userSam === '' || !Language::isSupported($locale)) {
            return false;
        }

        $this->db
            ->prepare("
                INSERT INTO user_preferences (user_sam, locale)
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE locale = VALUES(locale)
            ")
            ->execute([$userSam, $locale]);

        return true;
    }
}
