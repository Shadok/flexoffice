<!-- code: language=markdown -->
# Application Flex Office - Architecture PHP/MySQL

## 1. Concept

Il s'agit d'une solution web de gestion des espaces de travail partagés dans un bâtiment, développé pour la SNCF.  
Elle permet de structurer le bâtiment par étages et secteurs, de visualiser les plans, de gérer les bureaux fixes ou flexibles et de réserver des bureaux ou des salles de réunion.

L'accès repose sur une authentification Active Directory.  
Il peut être limité à des groupes AD précis, par exemple aux personnes rattachées au bâtiment.

---

## 2. Fonctionnalités

### Utilisateurs

- Connexion avec un compte Active Directory.
- Consultation des étages, secteurs et plans interactifs.
- Visualisation des bureaux libres, réservés, fixes ou fermés.
- Consultation des disponibilités à la journée, au matin ou l'après-midi.
- Réservation d'un bureau en flex office.
- Réservation pour un tiers, dans la limite configurée.
- Réservation d'une salle de réunion sur une plage horaire.
- Recherche d'une personne ou d'une équipe sur les plans.
- Interface et e-mails disponibles en français et en anglais, avec choix de la langue dans le profil.
- Consultation et annulation des réservations depuis le tableau de bord.
- Réception d'e-mails de confirmation, d'annulation et de rappel.
- Si un bureau fixe est assigné, possibilité de déclarer ses jours de TT et congés, afin que le bureau passe en flex sur ces périodes.

### Administrateurs

- Gestion des étages et de leur ordre d'affichage.
- Gestion des secteurs et de leur orientation.
- Création graphique des plans par secteur.
- Placement de bureaux horizontaux ou verticaux et de salles de réunion.
- Gestion des bureaux, de leur capacité et de leur statut.
- Assignation fixe d'une ou plusieurs personnes à un bureau.
- Ouverture partielle d'un bureau au flex selon le jour et la période.
- Gestion des équipes liées à des groupes AD.
- Restriction de bureaux (indépendamment de leur statut) à certaines équipes.
- Gestion des salles de réunion.
- Consultation et annulation des réservations.
- Gestion des groupes AD autorisés et de leur rôle.

---

## 3. Organisation des espaces

Chaque étage est découpé en secteurs, généralement selon leur orientation.  
Chaque secteur dispose de son propre plan.  
Un bureau possède un numéro, une capacité, un emplacement sur le plan et une représentation horizontale ou verticale.  
Une salle de réunion possède un nom, une capacité et un emplacement sur le plan.

---

## 4. Statuts des bureaux

| Statut | Description |
|---|---|
| `closed` | Bureau fermé et indisponible à la réservation. |
| `fixed` | Bureau attribué de manière fixe à une ou plusieurs personnes. |
| `flex_full` | Bureau ouvert au flex office (flex total). |
| `flex_partial` | Bureau fixe sur certains créneaux et ouvert au flex sur les créneaux configurés (flex partiel). |

Les réservations sont possibles à la journée entière, le matin ou l'après-midi.  
En vue « journée entière », une occupation limitée à une demi-journée est représentée par un hachurage.

### Règles de réservation

| # | Règle | Message d'erreur |
|---|---|---|
| 1 | Pas dans le passé | "Impossible de réserver dans le passé" |
| 2 | Pas de bureau fixe | "Vous avez un bureau fixe (bureau X). Flex non autorisé." |
| 3 | Pas de conflit de période | Voir tableau |
| 4 | Bureau en mode flex | "Ce bureau n'est pas en flex office" |
| 5 | Créneau ouvert (flex partiel) | "Bureau non disponible ce jour/créneau" |
| 6 | Groupe AD autorisé (si restrictions) | "Réservé aux équipes : X, Y" |
| 7 | Pas déjà réservé | "Bureau déjà réservé pour ce créneau" |

### Conflits de période (règle #3)

| Existant \ Demandé | full | morning | afternoon |
|---|---|---|---|
| **full** (journée entière) | ❌ | ❌ | ❌ |
| **morning** (matin) | ❌ | ❌ | ✅ |
| **afternoon** (après-midi) | ❌ | ✅ | ❌ |
| **morning + afternoon** | ❌ | ❌ | ❌ |

### Gestion du flex partiel
| Jour | Bureau en flex partiel | Couleur | Cliquable | Info affichée |
|---|---|---|---|---|
| Jour de flex, libre | libre | 🟢 Vert | ✅ + réservation | "Libre" |
| Jour de flex, réservé | réservé | 🔴 Rouge | ✅ info | Occupant du jour |
| Jour non-flex | Fixe | 🟠 Orange | ✅ info | Titulaire (via assignments) |

---

## 5. Authentification et droits

L'application utilise LDAP/Active Directory :

- un compte de service recherche l'utilisateur dans l'annuaire ;
- une seconde authentification valide le mot de passe de l'utilisateur ;
- l'accès peut être contrôlé par `required_group` dans `config/ldap.php` et/ou la table `app_access_rules`;
- la table `app_access_rules` permet d'autoriser des groupes/utilisateurs AD avec les rôles `user` ou `admin` ;
- les équipes sont associées à des groupes AD dans la table `teams`, permettant d'associer automatiquement les utilisateurs à leur(s) équipe(s).

---

## 6. Architecture technique

- PHP 8.1 ou version ultérieure ;
- MariaDB / MySQL 8 ou version ultérieure ;
- PDO MySQL ;
- LDAP/LDAPS ;
- serveur web Apache ou Nginx avec `public/` comme racine web ;
- templates PHP et JavaScript natif ;
- autoload Composer par classmap du dossier `src/`.

```text
config/      Modèles de configuration *.dist
cron/        Envoi planifié des rappels
lang/        Fichiers de langue
public/      Racine web, contrôleur frontal et ressources
src/         Authentification, contrôleurs, middlewares et services
templates/   Vues utilisateur, administration et e-mails
INSTALL/     Guide d'installation et schéma SQL
```

---

## 7. Documentations

### Installation

Consulter [INSTALL/INSTALL.fr.md](INSTALL/INSTALL.fr.md).

### Guide d'utilisation

Consulter [public/docs/index.fr.html](public/docs/index.fr.html).

### Guide d'administration

Consulter [public/docs/admin.fr.html](public/docs/admin.fr.html).

Les guides sont nommés `<nom>.<langue>.html` ; le lien « Aide » du pied de page pointe
automatiquement sur la version correspondant à la langue active, avec repli sur l'anglais.

### Langues

Les traductions de l'interface sont regroupées dans `lang/fr.php` (langue de référence) et `lang/en.php`.

La langue appliquée est déterminée ainsi :

- **avant connexion** (page de login, pages d'annulation ouvertes depuis un e-mail) : langue préférée
  du navigateur (en-tête `Accept-Language`), avec repli sur l'anglais (`Language::DEFAULT_LOCALE`)
  lorsqu'aucune langue proposée n'est prise en charge ;
- **après connexion** : langue choisie par l'utilisateur dans son profil. Elle est enregistrée dans la
  table `user_preferences` (clé `user_sam`) et rechargée en session à chaque connexion. À la première
  connexion, la langue détectée depuis le navigateur est enregistrée comme préférence initiale.

Le choix se fait depuis la carte **Langue** de la page `/profile`, qui appelle
`POST /api/profile/locale` (`ProfileController::updateLocale()`).

Les textes des scripts JavaScript sont transmis par `window.FLEX_I18N` afin d'utiliser la même langue
que les templates PHP ; les scripts inline utilisent le helper global `window.flexT(cle, valeurs)`
exposé par `templates/layout.php` et `templates/admin/layout.php`. Les dates sont formatées avec la
locale `Language::intlLocale()` côté PHP (`IntlDateFormatter`) et `window.FLEX_INTL_LOCALE` côté
JavaScript (`Intl`).

`lang/en.php` surcharge `lang/fr.php` : toute clé absente retombe automatiquement sur le français.

Les e-mails (`templates/emails/`) sont envoyés dans la langue du destinataire :
`MailService` lit la préférence stockée en base à partir du `sam` du destinataire (repli sur
`Language::DEFAULT_LOCALE`) et transmet aux gabarits la variable `$locale` ainsi qu'un traducteur
`$t('cle', ['placeholder' => 'valeur'])` lié à cette langue.

#### Ajouter une langue

Exemple avec l'espagnol (`es`) :

1. Créer `lang/es.php` sur le modèle de `lang/en.php`, de façon à hériter du français pour les clés
   non encore traduites :

   ```php
   <?php

   $translations = require __DIR__ . '/fr.php';

   return array_replace($translations, [
       'app.intl_locale' => 'es_ES',
       'app.language' => 'Idioma',
       // ... les autres clés traduites
   ]);
   ```

   La clé `app.intl_locale` est obligatoire : elle pilote le formatage des dates (PHP et JavaScript).

2. Déclarer le code dans `locales` (`config/app.php`) :

   ```php
   'locales'                   => ['fr', 'en'], // Langues proposées, dans l'ordre d'affichage (un fichier lang/<code>.php doit exister)
   ```

   L'ordre de ce tableau détermine l'ordre d'affichage dans la liste déroulante du profil, ainsi que
   l'ordre de préférence lors de la détection depuis le navigateur.

3. Ajouter le nom natif de la langue dans `lang/fr.php` :

   ```php
   'app.locale.es' => 'Español',
   ```

   Ce libellé n'est volontairement pas traduit dans les autres catalogues : chaque langue est affichée
   dans sa propre langue.

4. Vérifier que l'extension PHP `intl` connaît la locale déclarée en `app.intl_locale`.

5. Facultatif : traduire les guides HTML en créant `public/docs/index.es.html` et
   `public/docs/admin.es.html`. En leur absence, le lien « Aide » du pied de page renvoie vers la
   version anglaise.

Aucune autre modification n'est nécessaire : le sélecteur du profil, la détection navigateur, les
e-mails, le catalogue JavaScript et le repli sur le français sont automatiques.

> Les tâches planifiées (`cron/send_reminders.php`) utilisent l'autoloader Composer. Après l'ajout
> d'une classe dans `src/`, régénérer le classmap avec `composer dump-autoload`.

---

## 8. Fichiers à personnaliser

Les configurations et favicons sont distribués sous forme de modèles `.dist`. Ils doivent être copiés sans l'extension `.dist`, puis personnalisés :

```shell
cp config/app.php.dist config/app.php
cp config/database.php.dist config/database.php
cp config/ldap.php.dist config/ldap.php
cp config/mail.php.dist config/mail.php
cp public/assets/img/favicon.svg.dist public/assets/img/favicon.svg
cp public/assets/img/favicon.ico.dist public/assets/img/favicon.ico
```