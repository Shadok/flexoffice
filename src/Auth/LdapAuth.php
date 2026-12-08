<?php
// src/Auth/LdapAuth.php

class LdapAuth
{
    use DisplayNameFormatter;

    private string $ldapHost;
    private int $ldapPort;
    private string $baseDn;
    private string $bindDn;
    private string $bindPassword;
    private string $userBindFormat;
    private string $requiredGroup;

    // Codes LDAP signifiant que le couple identifiant / mot de passe saisi est refusé
    private const USER_CREDENTIAL_ERRORS = [
        0x31, // 49 : Invalid credentials
        0x22, // 34 : Invalid DN syntax (identifiant saisi inexploitable)
    ];

    public function __construct(array $config)
    {
        $this->ldapHost       = $config['host'];
        $this->ldapPort       = $config['port'] ?? 389;
        $this->baseDn         = $config['base_dn'];
        $this->bindDn         = $config['bind_dn'] ?? '';
        $this->bindPassword   = $config['bind_password'] ?? '';
        $this->userBindFormat = $config['user_bind_format'] ?? '';
        $this->requiredGroup  = $config['required_group'] ?? '';
    }

    /**
     * Authentifie un utilisateur via LDAP/AD.
     *
     * @return array|null|false
     *   - array : succès (infos utilisateur)
     *   - null  : identifiant/mot de passe incorrect
     *   - false : auth OK mais pas membre du groupe requis
     *
     * @throws LdapUnavailableException si l'annuaire est inutilisable (serveur injoignable,
     *         compte de service refusé, recherche en erreur) : ce n'est pas la faute de l'utilisateur.
     */
    public function authenticate(string $username, string $password): array|null|false
    {
        // Rejet explicite des mots de passe vides (évite le bind anonyme LDAP)
        if ($password === '' || $username === '') {
            return null;
        }

        $uri = $this->ldapHost;
        if ($this->ldapPort && $this->ldapPort !== 389 && $this->ldapPort !== 636) {
            $uri = rtrim($uri, '/') . ':' . $this->ldapPort;
        }

        $ldap = @ldap_connect($uri);
        if (!$ldap) {
            throw new LdapUnavailableException("connexion impossible ({$uri})");
        }

        ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($ldap, LDAP_OPT_REFERRALS, 0);

        try {
            if ($this->hasServiceAccount()) {
                $user = $this->authenticateWithServiceAccount($ldap, $username, $password);
            } else {
                $user = $this->authenticateDirectBind($ldap, $username, $password);
            }

            if ($user === null) {
                return null; // Auth échouée
            }

            // Vérification du groupe requis (recherche récursive via LDAP)
            if (!empty($this->requiredGroup)
                && !$this->isMemberOfRecursive($ldap, $username, $this->requiredGroup)) {
                return false; // Auth OK mais pas dans le groupe
            }

            return $user;
        } finally {
            @ldap_unbind($ldap);
        }
    }

    /**
     * Construit l'exception avec le code et le message LDAP (jamais le mot de passe).
     */
    private function failure($ldap, string $context): LdapUnavailableException
    {
        return new LdapUnavailableException(
            sprintf('%s — [%d] %s', $context, ldap_errno($ldap), ldap_error($ldap))
        );
    }

    /**
     * Bind de l'utilisateur : un refus d'identifiants renvoie false ; toute autre erreur
     * (serveur injoignable, TLS, timeout…) est une indisponibilité de l'annuaire.
     */
    private function bindUser($ldap, string $identity, string $password): bool
    {
        if (@ldap_bind($ldap, $identity, $password)) {
            return true;
        }
        if (in_array(ldap_errno($ldap), self::USER_CREDENTIAL_ERRORS, true)) {
            return false;
        }
        throw $this->failure($ldap, "bind utilisateur impossible ({$identity})");
    }

    /**
     * Auth en bind direct : bind avec format configuré → search pour les attributs
     */
    private function authenticateDirectBind($ldap, string $username, string $password): ?array
    {
        // Rejet explicite des mots de passe vides (évite le bind anonyme LDAP)
        if ($password === '' || $username === '') {
            return null;
        }

        $bindIdentity = $this->buildUserBindIdentity($username);

        if (!$this->bindUser($ldap, $bindIdentity, $password)) {
            return null;
        }

        $filter = "(sAMAccountName=" . ldap_escape($username, '', LDAP_ESCAPE_FILTER) . ")";
        $attrs = ['cn', 'displayname', 'mail', 'memberof', 'samaccountname'];
        $result = @ldap_search($ldap, $this->baseDn, $filter, $attrs);
        if (!$result) {
            throw $this->failure($ldap, "recherche utilisateur en échec ({$username})");
        }

        $entries = ldap_get_entries($ldap, $result);
        if ($entries['count'] === 0) { return null; }

        $user = $entries[0];
        $groups = $this->extractGroups($user['memberof'] ?? []);

        return [
            'sam'          => $user['samaccountname'][0],
            'display_name' => $this->cleanDisplayName( $user['displayname'][0] ?? $username ),
            'email'        => $user['mail'][0] ?? '',
            'groups'       => $groups,
        ];
    }

    /**
     * Auth avec compte de service : bind service → search user → re-bind user
     */
    private function authenticateWithServiceAccount($ldap, string $username, string $password): ?array
    {
        // Rejet explicite des mots de passe vides (évite le bind anonyme LDAP)
        if ($password === '' || $username === '') {
            return null;
        }

        // Bind avec le compte de service : tout échec ici est un problème de configuration/annuaire
        if (!@ldap_bind($ldap, $this->bindDn, $this->bindPassword)) {
            throw $this->failure($ldap, "bind du compte de service refusé ({$this->bindDn})");
        }

        // Rechercher l'utilisateur
        $filter = "(sAMAccountName=" . ldap_escape($username, '', LDAP_ESCAPE_FILTER) . ")";
        $attrs = ['dn', 'cn', 'displayname', 'mail', 'memberof', 'samaccountname'];
        $result = @ldap_search($ldap, $this->baseDn, $filter, $attrs);
        if (!$result) {
            throw $this->failure($ldap, "recherche utilisateur en échec ({$username})");
        }

        $entries = ldap_get_entries($ldap, $result);
        if ($entries['count'] === 0) { return null; }

        $userEntry = $entries[0];
        $userDn = $userEntry['dn'];

        // Re-bind avec le DN de l'utilisateur + son mot de passe
        if (!$this->bindUser($ldap, $userDn, $password)) {
            return null;
        }

        $groups = $this->extractGroups($userEntry['memberof'] ?? []);

        return [
            'sam'          => $userEntry['samaccountname'][0],
            'display_name' => $this->cleanDisplayName( $userEntry['displayname'][0] ?? $username ),
            'email'        => $userEntry['mail'][0] ?? '',
            'groups'       => $groups,
        ];
    }

    /**
     * Construction du bind utilisateur
     */
    private function buildUserBindIdentity(string $username): string
    {
        if (empty($this->userBindFormat)) {
            return $username;
        }

        $escaped = str_contains($this->userBindFormat, '=')
            ? ldap_escape($username, '', LDAP_ESCAPE_DN)
            : $username;

        return str_replace(
            ['{username}', '{base_dn}'], 
            [$escaped, $this->baseDn], 
            $this->userBindFormat
        );
    }

    /**
     * Extrait les noms courts (CN) des groupes depuis les DN memberOf
     */
    private function extractGroups(array $memberOf): array
    {
        $groups = [];
        $count = $memberOf['count'] ?? 0;
        for ($i = 0; $i < $count; $i++) {
            if (preg_match('/^CN=([^,]+)/i', $memberOf[$i], $m)) {
                $groups[] = $m[1];
            }
        }
        return $groups;
    }

    /**
     * Vérification de la présence d'un compte de service (déclaré dans config/ldap.php)
     */
    private function hasServiceAccount(): bool
    {
        return !empty($this->bindDn) && !empty($this->bindPassword);
    }

    /**
     * Vérifie l'appartenance au groupe requis via recherche récursive AD.
     * Utilise le filtre LDAP_MATCHING_RULE_IN_CHAIN (OID 1.2.840.113556.1.4.1941)
     * qui parcourt toute la chaîne de groupes imbriqués.
     *
     * La connexion LDAP doit déjà être bindée (soit par le service account,
     * soit par l'utilisateur lui-même).
     */
    private function isMemberOfRecursive($ldap, string $username, string $groupDn): bool
    {
        $escapedUsername = ldap_escape($username, '', LDAP_ESCAPE_FILTER);
        $escapedGroupDn = ldap_escape($groupDn, '', LDAP_ESCAPE_FILTER);

        // Filtre récursif : cherche l'utilisateur qui est membre (direct ou imbriqué) du groupe
        $filter = "(&(sAMAccountName={$escapedUsername})(memberOf:1.2.840.113556.1.4.1941:={$escapedGroupDn}))";

        $result = @ldap_search($ldap, $this->baseDn, $filter, ['dn']);
        if (!$result) {
            throw $this->failure($ldap, "vérification du groupe requis en échec ({$username})");
        }

        $entries = ldap_get_entries($ldap, $result);
        return ($entries['count'] > 0);
    }
}

?>