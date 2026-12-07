# Site d'inscription en ligne avec dépôt de bulletin et notification par e-mail

Application PHP / MySQL sans dépendance externe (aucun Composer requis).

## Fonctionnement

1. Le candidat remplit le formulaire (`inscription.php`) et dépose son **bulletin du dernier trimestre en PDF**.
2. Il reçoit immédiatement un **e-mail de confirmation** avec son numéro de dossier (INS-AAAA-00001).
3. Le responsable se connecte à l'espace **/admin**, consulte le bulletin à côté de la fiche du candidat, puis choisit **Retenu** ou **Non retenu** (avec un message facultatif).
4. Le candidat reçoit automatiquement l'**e-mail de décision**. Le statut d'envoi (envoyé / échec) est enregistré, et l'e-mail peut être renvoyé en un clic.

## Prérequis

- Hébergement PHP 8.1 ou plus récent avec les extensions `pdo_mysql`, `fileinfo` et `mbstring`
- MySQL 5.7+ ou MariaDB 10.3+
- Une boîte e-mail avec accès SMTP (fournie par votre hébergeur)

## Installation

1. **Envoyer les fichiers** du dossier sur votre hébergement (par exemple dans `public_html/`).
2. **Créer la base** : dans phpMyAdmin, onglet « Importer », choisissez `database/schema.sql`.
   Sur un hébergement mutualisé où la base existe déjà, supprimez les deux premières lignes du fichier (`CREATE DATABASE` et `USE`) avant l'import.
3. **Modifier `config.php`** : nom de l'établissement, classes proposées, accès à la base, paramètres SMTP.
4. **Droits d'écriture** : le dossier `storage/bulletins/` doit être modifiable par PHP (permissions 750 ou 755).
5. **Créer le compte administrateur** : ouvrez `https://votre-site/admin/login.php`. À la première visite, vous êtes redirigé vers la création du compte. **Supprimez ensuite `admin/setup.php`.**
6. **Tester** : déposez un dossier avec votre propre adresse e-mail, puis prenez une décision depuis l'espace admin.

## Paramètres SMTP courants

| Cas | smtp_port | smtp_secure |
|---|---|---|
| Hébergeur (cPanel…) | 587 | `tls` |
| Hébergeur (cPanel…) | 465 | `ssl` |
| Gmail (mot de passe d'application requis) | 587 | `tls` |

Si l'envoi échoue, essayez `'mode' => 'mail'` dans `config.php` pour utiliser la fonction `mail()` du serveur. Les messages arrivent plus souvent dans les courriers indésirables : privilégiez une adresse d'expédition du même domaine que le site.

## Sécurité intégrée

- Requêtes SQL préparées, protection CSRF, mots de passe hachés (`password_hash`), session sécurisée
- Bulletin accepté uniquement s'il s'agit d'un vrai PDF (type MIME + signature `%PDF-`), 5 Mo maximum, renommé aléatoirement
- Les bulletins sont stockés dans `storage/` (accès web interdit par `.htaccess`) et ne sont lisibles que par un administrateur connecté
- Piège anti-robots (champ caché) et limitation des tentatives de connexion
- Export CSV protégé contre l'injection de formules Excel

Recommandations : activer HTTPS (certificat gratuit Let's Encrypt chez la plupart des hébergeurs), et si possible placer `storage/` **hors** du dossier public puis ajuster `upload_dir` dans `config.php`. Sur un serveur Nginx, `.htaccess` est ignoré : interdisez l'accès à `/storage`, `/lib` et `/database` dans la configuration du serveur.

## Structure

```
index.php, inscription.php, succes.php   pages publiques
admin/                                   connexion, liste, dossier, bulletin, export CSV
lib/                                     bootstrap, mise en page, envoi des e-mails
database/schema.sql                      tables candidatures et admins
storage/bulletins/                       PDF déposés
assets/                                  style.css, app.js
config.php                               tous les réglages
```

## Personnaliser

- **Classes proposées** : `config.php`, clé `classes`
- **Textes des e-mails** : `lib/mailer.php`, fonctions `mail_reception` et `mail_decision`
- **Couleurs et polices** : variables en tête de `assets/style.css`
