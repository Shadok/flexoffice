<?php
// src/Services/LdapService.php

class LdapService
{
    use DisplayNameFormatter;

    private array $config;
    public function __construct(array $config) { $this->config = $config; }

    /**
     * Extraction des groupes AD
     */
    private function extractGroups(array $m): array
    {
        $g = [];
        for ($i = 0; $i < ($m['count'] ?? 0); $i++) {
            if (preg_match('/^CN=([^,]+)/i', $m[$i], $x)) $g[] = $x[1];
        }
        return $g;
    }

    /**
     * Résoud un utilisateur par son sAMAccountName via le service account LDAP.
     * Retourne un tableau ['sam','display_name','email','groups'] ou null si non trouvé.
     */
    public function resolveUser(string $sam): ?array
    {
        $config = $this->config;
        if (empty($config['bind_dn']) || empty($config['bind_password'])) return null;

        $uri = $config['host'];
        if (($config['port'] ?? 389) !== 389 && ($config['port'] ?? 389) !== 636) {
            $uri = rtrim($uri, '/') . ':' . $config['port'];
        }
        $ldap = @ldap_connect($uri);
        if (!$ldap) return null;
        ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($ldap, LDAP_OPT_REFERRALS, 0);

        if (!@ldap_bind($ldap, $config['bind_dn'], $config['bind_password'])) {
            @ldap_unbind($ldap);
            return null;
        }

        $filter = "(sAMAccountName=" . ldap_escape($sam, '', LDAP_ESCAPE_FILTER) . ")";
        $result = @ldap_search($ldap, $config['base_dn'], $filter, ['samaccountname', 'displayname', 'mail', 'memberof']);
        if (!$result) { @ldap_unbind($ldap); return null; }

        $entries = ldap_get_entries($ldap, $result);
        @ldap_unbind($ldap);

        if ($entries['count'] === 0) return null;

        $e = $entries[0];
        return [
            'sam' => $e['samaccountname'][0],
            'display_name' => $this->cleanDisplayName($e['displayname'][0] ?? $sam),
            'email' => $e['mail'][0] ?? '',
            'groups' => $this->extractGroups($e['memberof'] ?? []),
        ];
    }
}

?>