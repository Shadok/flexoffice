<!-- code: language=markdown -->
# Installation de l'application Flex Office

## 1. Pré-requis

### OS

Un OS Linux (les pré-requis donnés ci-dessous sont pour Ubuntu 24+), ayant les flux vers l'AD et le SMTP SNCF (présents par défaut sur les masters FAST).

### Packages

- `Serveur web` : nginx (ou apache2)
- `BDD` : mariadb-server ou mysql-server (8 ou ultérieur)
- `PHP` (8.1 ou ultérieur) : php-fpm php-mysql php-curl php-gd php-mbstring php-xml php-zip php-ldap php-intl
- `Composer` : composer

---

## 2. Récupération des sources

### Via Git

### Via une release

---

## 3. Configuration

Configurez votre serveur web pour servir un virtual host, sur le fqdn de votre choix (ssl recommandé), pour cibler le dossier `public/`, dans l'emplacement des sources du site, que vous avez récupéré au point 1.  

Créez une base de données, ainsi qu'un utilisateur dédié ayant les droits dessus, et chargez-y la structure de la base, contenue dans le fichier [SCHEMA.fr.sql](SCHEMA.fr.sql).  
Dans la table `app_access_rules`, pensez à ajouter le CN d'un de vos groupes AD / votre CP avec le rôle `admin`, afin de pouvoir accéder à l'interface d'administration, une fois connecté sur le site (ou renseignez la variable `required_group` du fichier de config `ldap.php`).

Copiez chaque fichier en `.php.dist`, du dossier `config`, vers son équivalent en `.php`, et renseignez leur contenu.  
Faites en de même pour les fichiers `favicon.*.dist` dans `public/assets/img` ou apportez vos propres fichiers favicon.

Passez tous les fichiers, du virtual host, propriété de l'utilisateur et groupe `www-data` (ou tout autre utilisateur portant votre serveur web).

Pour nginx, voici le paramètrage à utiliser (pour apache2, c'est géré par le .htaccess), le reste étant standard :
```text
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

### Reverse proxy

Si l'application est servie derrière un reverse proxy (ou un load balancer), `REMOTE_ADDR` correspondra à l'IP du proxy et non à celle du client. Cela fausse la limitation des tentatives de connexion (tous les utilisateurs partagent le même compteur et peuvent être bloqués ensemble), les adresses IP des logs et la détection du HTTPS (cookie de session `Secure`).

Renseignez alors, dans `config/app.php`, la clé `trusted_proxies` avec l'IP (ou le réseau CIDR, IPv4 ou IPv6) de vos proxies :
```php
'trusted_proxies' => ['10.0.0.5', '192.168.1.0/24'],
```
- Par défaut, la liste est vide : l'application n'utilise que `REMOTE_ADDR` et ignore tous les en-têtes `X-Forwarded-*`.
- Les en-têtes `X-Forwarded-For` et `X-Forwarded-Proto` ne sont lues que si la requête provient d'un proxy listé. Sans cela, n'importe quel client pourrait falsifier son IP et contourner la limitation des tentatives de connexion.
- N'indiquez que les proxies que vous maîtrisez, jamais un réseau entier de clients.
- Votre proxy doit transmettre ces en-têtes, par exemple avec nginx :
```text
proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
proxy_set_header X-Forwarded-Proto $scheme;
```
- Si le proxy termine le HTTPS, c'est `X-Forwarded-Proto: https` qui active le flag `Secure` du cookie de session.
- Alternative : si votre serveur web réécrit déjà `REMOTE_ADDR` (module `real_ip` de nginx, `mod_remoteip` d'Apache), l'IP est correcte et `trusted_proxies` peut rester vide. Dans ce cas, le HTTPS doit être transmis à PHP (`fastcgi_param HTTPS on;` côté nginx) pour que le cookie de session soit `Secure`.

### API des écrans de salles de réunion

L'endpoint `GET /api/room-display` fournit l'état d'une salle de réunion, par exemple pour un écran placé à son entrée. Il n'utilise pas de session utilisateur : il est protégé par une clé d'API, à définir dans `config/app.php` (l'API est désactivée tant que la clé est vide) :
```php
'room_display_api_key' => 'une-longue-valeur-aleatoire',
```

Appel, avec l'identifiant (`id`) ou le nom (`name`) de la salle, et la clé dans l'en-tête `X-API-Key` (ou `Authorization: Bearer <clé>`) :
```text
curl -H "X-API-Key: <clé>" "https://flexoffice.example.com/api/room-display?id=3"
```

Réponse :
```json
{
  "success": true,
  "generated_at": "2026-12-03T16:47:39+01:00",
  "room": { "label": "Salle A", "capacity": 8, "status": "open" },
  "current_booking": { "user_display_name": "Alice", "booking_date": "2026-12-03", "start_time": "16:00:00", "end_time": "17:00:00", "subject": "Point projet" },
  "next_booking": { "user_display_name": "Bob", "booking_date": "2026-12-04", "start_time": "09:00:00", "end_time": "10:00:00", "subject": null }
}
```
- `current_booking` : la réservation en cours à l'instant de l'appel, ou `null`.
- `next_booking` : la prochaine réservation qui n'a pas encore commencé (aujourd'hui ou un jour suivant), ou `null`.
- Codes d'erreur : `400` (paramètre manquant), `401` (clé invalide), `403` (API désactivée), `404` (salle inconnue), `409` (plusieurs salles portent ce `name` : utilisez `id`).
- La clé est un secret : utilisez HTTPS et ne l'exposez pas dans une page web accessible publiquement.

---

## 4. Mise en place de composer

Dans votre dossier web, où se trouvent les sources du site, lancer :

```shell
composer install --no-dev --optimize-autoloader
```

En cas de mise à jour du fichier `composer.json`, ou suite à l'ajout de dossier(s) dans `src/`, il faudra mettre à jour la configuration de composer, via cette commande, toujours à lancer depuis la racine des sources du site :

```shell
composer dump-autoload --optimize
```

---

## 5. Rappels planifiés

Le script `cron/send_reminders.php` envoie les rappels.  
L'exemple fourni prévoit une exécution toutes les 5 minutes en mode `imminent`, ainsi que du lundi au vendredi à 17h en mode `daily`.

Ils sont à lancer avec l'utilisateur applicatif web (recommandé) ou root et il faudra un logrotate sur le fichier /var/log/flexoffice-reminders.log.

```cron
# Rappels veille (bureaux + salles) — 17h, lun-ven
0 17 * * 1-5 /usr/bin/php /var/www/flexoffice/cron/send_reminders.php daily >> /var/log/flexoffice-reminders.log 2>&1
# Rappels 30 min avant pour les salles — toutes les 5 min, lun-ven 8h-19h
*/5 8-19 * * 1-5 /usr/bin/php /var/www/flexoffice/cron/send_reminders.php imminent >> /var/log/flexoffice-reminders.log 2>&1
```

Cette exécution prépare normalement les rappels des réservations concernées par `ReminderService`.

---

## 6. Ménages des logs

Le script `cron/purge_logs.php` purge les logs de modification plus anciens qu'un nombre de jours défini dans `config/app.php` (défaut à 60).  
Il est à lancer avec l'utilisateur applicatif web (recommandé) ou root.

```cron
# Purge des logs en bdd
0 5 * * * /usr/bin/php /var/www/flexoffice/cron/purge_logs.php >/dev/null 2>&1
```

---

## 7. Ménages des tentatives de connexion

Le script `cron/purge_login_attempts.php` purge la table `login_attempts` (tentatives de connexion échouées, utilisées pour limiter les attaques par force brute sur `/login`) en conservant 1 jour d'historique.  
Il est à lancer avec l'utilisateur applicatif web (recommandé) ou root.

```cron
# Purge des tentatives de connexion échouées
30 5 * * * /usr/bin/php /var/www/flexoffice/cron/purge_login_attempts.php >/dev/null 2>&1
```

---

## 8. Ordre de configuration fonctionnelle

Après installation, l'ordre recommandé est :
1. groupes d'accès ;
2. étages ;
3. secteurs ;
4. plans de secteurs ;
5. bureaux et salles ;
6. équipes ;
7. assignations et créneaux flex partiels ;
8. restrictions d'équipes ;
9. test des réservations.