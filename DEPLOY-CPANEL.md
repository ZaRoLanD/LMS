# Déploiement sur cPanel

Procédure complète pour mettre le LMS en ligne sur un hébergement cPanel
(PHP 8, MySQL/MariaDB). Deux fichiers suffisent, générés par
`python tools/build-deploy.py` :

| Fichier | Rôle |
| --- | --- |
| `dist/lms-deploy.zip` | Contenu de `Source/librarian` à la racine de l'archive (281 fichiers, ~65 Mo). |
| `dist/lms-database.sql` | Base complète : données de démonstration + schéma unifié, prêt pour phpMyAdmin. |
| `dist/lms-reset.sql` | Remise à zéro : vide toutes les tables et recrée **un seul administrateur** (généré par `php tools/lms-reset.php`). |

> Les identifiants de production ne sont **jamais** dans le dépôt : ils vivent
> dans `inc/config.local.php`, ignoré par Git.

## 1. Créer la base et l'utilisateur MySQL

1. cPanel → **MySQL® Databases**.
2. *Create New Database* : nom `lms` → cPanel le préfixe (ex. `moncompte_lms`). Noter le nom complet.
3. *Add New User* : utilisateur `lms`, mot de passe fort (générateur intégré). Noter le nom complet (`moncompte_lms`).
4. *Add User To Database* → cocher **ALL PRIVILEGES** → *Make Changes*.
5. Noter les deux noms complets et le mot de passe : ils vont dans `config.local.php`.
   L'hôte reste `localhost` dans la quasi-totalité des cas.

## 2. Importer la base

1. cPanel → **phpMyAdmin** → sélectionner la base à gauche (ne pas laisser « Information_schema »).
2. Onglet **Importer** → *Choisir un fichier* → `dist/lms-database.sql` → **Exécuter**.
3. Vérifier : la table `users` contient 13 lignes, `books` 6, `book_loans` 5.
   Le dump assouplit `sql_mode` en tête, sinon la date corrompue `02/0419` de
   `project.sql` ferait échouer l'import (erreur 1411).

### 2 bis. Repartir d'une base vide (production)

Le dump contient les données de démonstration (13 comptes, 6 livres, 5 prêts,
11 amendes). Pour un site réel, les effacer immédiatement :

```bash
php tools/lms-reset.php --admin=admin --name="Bibliothécaire" --email=admin@mon-domaine.com
```

Le script affiche le mot de passe généré (une seule fois) et écrit
`dist/lms-reset.sql`. L'importer de la même façon que le dump :

1. phpMyAdmin → base sélectionnée → onglet **Importer** → `dist/lms-reset.sql`.
2. Ou en ligne de commande : `mysql -u COMPTE_BASE -p COMPTE_BASE < dist/lms-reset.sql`.

Le fichier tronque **toutes** les tables existantes (comptes, profils, livres,
prêts, amendes, messages, demandes et anciennes tables de `project.sql`) sans
toucher au schéma, puis recrée l'administrateur avec un mot de passe bcrypt.
Il se termine par un `SELECT` de contrôle qui doit renvoyer une seule ligne
`librarian`.

> Opération **irréversible** : exporter la base avant (`phpMyAdmin → Exporter`).
> Le mot de passe n'est pas récupérable depuis la base : le noter au moment de
génération, ou en générer un nouveau avec `php tools/lms-reset.php` (le fichier
produit écrase l'ancien administrateur sans toucher aux autres tables vides —
relancer le reset efface de nouveau tout le reste).

## 3. Téléverser l'application

**Option A — site à la racine du domaine**

1. cPanel → **File Manager** → `public_html`.
2. *Upload* → `dist/lms-deploy.zip`. Si la limite d'envoi est dépassée,
   passer par FTP (FileZilla) avec les identifiants du compte cPanel.
3. Clic droit sur l'archive → **Extract** dans `public_html`.
4. Supprimer l'archive, et supprimer `index.html`/`default.php` par défaut
   s'ils existent (le `index.php` du LMS doit répondre en premier).

**Option B — sous-domaine ou sous-dossier**

1. cPanel → **Domains** → *Create A New Domain* (ex. `lms.exemple.com`) et
   pointer son *Document Root* sur `public_html/lms` (ou créer le dossier dans
   `public_html/lms`).
2. Extraire le zip dans ce dossier : l'application détecte seule son chemin
   d'URL (`https://exemple.com/lms`), aucun réglage nécessaire.

## 4. Créer la configuration de production

Dans **File Manager**, dossier `inc/` :

1. Dupliquer `config.local.example.php` → **`config.local.php`**.
2. Éditer (`Edit`) et renseigner :

```php
return array(
    'db_host' => 'localhost',
    'db_name' => 'moncompte_lms',
    'db_user' => 'moncompte_lms',
    'db_pass' => 'le-mot-de-passe-de-la-base',
    'mail_from' => 'no-reply@mon-domaine.com', // doit appartenir au domaine
);
```

`base_url` peut rester vide (détection automatique). Le fichier est protégé
par `.htaccess` (403 en direct) et ignoré par Git.

## 5. Régler PHP et les permissions

1. cPanel → **MultiPHP Manager** : appliquer **PHP 8.2** ou 8.3 au domaine.
2. cPanel → **Select PHP Version** → *Extensions* : vérifier
   `pdo_mysql`, `fileinfo`, `openssl`, `mbstring` sont cochés.
   Sans `fileinfo`, les téléversements d'images/PDF sont refusés par sécurité.
3. cPanel → **MultiPHP INI Editor** (si les PDF dépassent 2 Mo) :
   `upload_max_filesize = 20M`, `post_max_size = 24M`.
4. Permissions dans File Manager : dossiers **755**, fichiers **644**.
   Les dossiers suivants doivent être inscriptibles par PHP (755 suffit quand
   le propriétaire est le compte cPanel) :
   `upload/`, `books-image/`, `books-file/`, `shared/upload/`.

## 6. Vérifier en ligne

| Test | Attendu |
| --- | --- |
| `https://votre-domaine/` | page de connexion bibliothécaire |
| connexion de l'administrateur créé par le reset | tableau de bord, compteurs à 0 sur une base neuve |
| `https://votre-domaine/display-books.php` | tableau vide (« aucun livre »), sans erreur |
| connexion `admin`/`admin` après reset | **refusée** (le compte de démo n'existe plus) |
| `https://votre-domaine/user/` | site public, portails étudiant/enseignant |
| `https://votre-domaine/inc/config.local.php` | **403** (ou 404 selon la règle Apache du serveur : dans les deux cas, rien ne s'affiche) |
| `https://votre-domaine/tests/` | **403** (ou 404) |

Puis, immédiatement :

1. **Changer le mot de passe `admin`** (menu profil → `changepass.php`).
2. Si le reset n'a pas été importé : vider les données de démonstration
   (`mamun22`, `samir22`, mot de passe `123456`) avec `dist/lms-reset.sql`.
3. Activer **AutoSSL** (cPanel → SSL/TLS Status → *Run AutoSSL*), puis
   éventuellement forcer HTTPS (cPanel → Domains → *Force HTTPS Redirect*).

## 7. Dépannage

| Symptôme | Cause probable |
| --- | --- |
| « Connexion à la base de données impossible » | `config.local.php` absent ou identifiants/préfixe erronés. Le détail est dans `error_log`, jamais affiché à l'écran. |
| Erreur 500 sur toutes les pages | `.htaccess` incompatible : vérifier `error_log` cPanel, puis commenter les blocs `mod_deflate`/`mod_expires`. |
| Page blanche | MultiPHP sur une version < 8.0, ou extension `pdo_mysql` désactivée. |
| E-mails non reçus | `mail_from` hors domaine (SPF) : utiliser une adresse du domaine, et vérifier **Email Deliverability** dans cPanel. |
| Téléversement refusé | `fileinfo` absent, ou fichier > `upload_max_filesize`. |
| Images ou PDF absents | Dossiers `upload/`, `books-image/`, `books-file/` non inscriptibles (644 au lieu de 755). |

## 8. Mettre à jour le site plus tard

1. `python tools/build-deploy.py` en local, puis envoyer le nouveau zip.
2. Extraire par-dessus l'existant (File Manager écrase les fichiers) : la base
   et `inc/config.local.php` ne sont pas dans l'archive, donc rien n'est perdu.
3. Si une migration SQL est ajoutée (nouveau fichier à la racine), l'importer
   via phpMyAdmin **avant** de remplacer les fichiers PHP.
