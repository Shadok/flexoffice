<?php
// src/Auth/LdapUnavailableException.php

/**
 * Problème côté infrastructure LDAP/AD (serveur injoignable, compte de service refusé,
 * recherche en erreur…), sans rapport avec les identifiants saisis par l'utilisateur.
 */
class LdapUnavailableException extends RuntimeException
{
}
