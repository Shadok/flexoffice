<?php
// src/Controllers/AuthController.php

class AuthController
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Traite la soumission du formulaire (POST /login)
     */
    public function handleLogin(): void
    {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $redirect = $_POST['redirect'] ?? '/';

        if ($username === '' || $password === '') {
            $error = __('login.required');
            include __DIR__ . '/../../templates/login.php';
            return;
        }

        // Limitation des tentatives de connexion (par IP ou par identifiant)
        $ip = Request::clientIp();
        $u  = mb_strtolower(mb_substr($username, 0, 100));
        $st = $this->db->prepare("SELECT COUNT(*) FROM login_attempts WHERE attempted_at > (NOW() - INTERVAL 15 MINUTE) AND (ip = ? OR username = ?)");
        $st->execute([$ip, $u]);
        if ((int)$st->fetchColumn() >= 10) {
            http_response_code(429);
            $error = __('login.too_many');
            include __DIR__ . '/../../templates/login.php';
            return;
        }

        // Authentification LDAP
        $ldapConfig = require __DIR__ . '/../../config/ldap.php';
        $ldap = new LdapAuth($ldapConfig);
        try {
            $result = $ldap->authenticate($username, $password);
        } catch (LdapUnavailableException $e) {
            // Problème d'annuaire (pas l'utilisateur) : on journalise, on ne compte pas la tentative
            error_log('LDAP indisponible : ' . $e->getMessage());
            http_response_code(503);
            $error = __('login.ldap_unavailable');
            include __DIR__ . '/../../templates/login.php';
            return;
        }

        if ($result === null) {
            // Seuls les échecs d'identification sont comptabilisés
            $this->db->prepare("INSERT INTO login_attempts (ip, username) VALUES (?, ?)")->execute([$ip, $u]);
            $error = __('login.invalid');
            include __DIR__ . '/../../templates/login.php';
            return;
        }

        if ($result === false) {
            $error = __('login.not_authorized_group');
            include __DIR__ . '/../../templates/login.php';
            return;
        }

        $user = $result;

        // Charger une seule fois toutes les règles d'accès
        $accessRules = $this->db
            ->query("SELECT identifier, role, principal_type FROM app_access_rules")
            ->fetchAll(PDO::FETCH_ASSOC);

        // Vérification par groupe AD ou directement par CP
        if (!$this->isUserAllowed($user, $accessRules)) {
            $error = __('login.not_authorized');
            include __DIR__ . '/../../templates/login.php';
            return;
        }

        // Calculer le statut administrateur avec les mêmes règles
        $user['is_admin'] = $this->hasRole($user, $accessRules, 'admin');

        // Créer la session
        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        unset($_SESSION['csrf_token']);
        CsrfMiddleware::token();
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();

        // Récupérer la liste des étages
        $_SESSION['floors'] = $this->db
            ->query("
                SELECT id, name, label
                FROM building_floors
                ORDER BY sort_order, name
            ")
            ->fetchAll(PDO::FETCH_ASSOC);

        // Langue : préférence enregistrée, sinon celle du navigateur (mémorisée
        // pour que les e-mails puissent être envoyés dans la bonne langue).
        // Non bloquant : une table user_preferences absente ne doit pas empêcher la connexion.
        try {
            $preferences = new UserPreferences($this->db);
            $locale = $preferences->locale($user['sam'] ?? null);
            if ($locale === null) {
                $locale = Language::detectBrowserLocale();
                $preferences->setLocale((string)($user['sam'] ?? ''), $locale);
            }
        } catch (Throwable $e) {
            error_log('Preference de langue indisponible : ' . $e->getMessage());
            $locale = Language::detectBrowserLocale();
        }
        Language::setLocale($locale);

        // Redirection interne uniquement
        if (
            !is_string($redirect)
            || $redirect === ''
            || $redirect[0] !== '/'
            || preg_match('#^/[/\\\\]#', $redirect) // bloque // et /\ 
        ) {
            $redirect = '/';
        }

        header('Location: ' . $redirect);
        exit;
    }

    /**
     * Vérifie si l'utilisateur possède un rôle donné.
     */
    private function hasRole(array $user, array $accessRules, string $role): bool
    {
        foreach ($accessRules as $rule) {
            if (
                ($rule['role'] ?? '') === $role
                && $this->ruleMatchesUser($rule, $user)
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Vérifie si l'utilisateur correspond à au moins une règle d'accès.
     *
     * @param array $user Utilisateur retourné par LDAP
     * @param array $accessRules Règles provenant de app_access_rules
     */
    private function isUserAllowed(array $user, array $accessRules): bool
    {
        // Si aucune règle n'est configurée, le filtrage LDAP suffit.
        if (empty($accessRules)) {
            return true;
        }

        foreach ($accessRules as $rule) {
            if ($this->ruleMatchesUser($rule, $user)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Déconnexion (GET /logout)
     */
    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        header('Location: /login');
        exit;
    }

    /**
     * Vérifie si une règle cible l'utilisateur par son SAM ou un groupe AD.
     */
    private function ruleMatchesUser(array $rule, array $user): bool
    {
        $principal_type = $rule['principal_type'] ?? 'group';
        $identifier = trim((string)($rule['identifier'] ?? ''));

        if ($identifier === '') {
            return false;
        }

        // Règle ciblant directement un utilisateur par son SAM
        if ($principal_type === 'user') {
            $userSam = trim((string)($user['sam'] ?? ''));

            return $userSam !== ''
                && strcasecmp($userSam, $identifier) === 0;
        }

        // Règle ciblant un groupe AD
        foreach ($user['groups'] ?? [] as $userGroup) {
            if (strcasecmp(trim((string)$userGroup), $identifier) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Affiche le formulaire de connexion (GET /login)
     */
    public function showLogin(): void
    {
        if (isset($_SESSION['user'])) {
            header('Location: /');
            exit;
        }

        $error = null;
        include __DIR__ . '/../../templates/login.php';
    }
}

?>