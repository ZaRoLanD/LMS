# LMS — Système de Gestion de Bibliothèque

LMS est une application web conçue pour la gestion des bibliothèques de collèges
et d'universités. Elle est développée en PHP natif, avec une base de données
simple et une interface entièrement en français.

![Tableau de bord du bibliothécaire](docs/screenshots/02-tableau-de-bord.png)

## Captures d'écran

| Page | Aperçu |
| --- | --- |
| Connexion bibliothécaire | ![Connexion bibliothécaire](docs/screenshots/01-connexion-bibliothecaire.png) |
| Tableau de bord | ![Tableau de bord](docs/screenshots/02-tableau-de-bord.png) |
| Liste des livres | ![Liste des livres](docs/screenshots/03-liste-des-livres.png) |
| Emprunts en cours | ![Emprunts en cours](docs/screenshots/04-emprunts-en-cours.png) |
| Site public | ![Site public](docs/screenshots/05-site-public.png) |

## Installation

1. Démarrez MySQL/MariaDB (par ex. avec XAMPP) et créez la base `project`.
2. Importez le dump de base : `project.sql`.
3. Appliquez la migration de modernisation : `schema-modernization.sql`
   (idempotente — peut être relancée sans risque ; voir la note sur le mode
   STRICT dans son en-tête). L'ancien script `password-hash-migration.sql` est
   obsolète : `users.password` est déjà en `VARCHAR(255)`.

L'application PHP (`Source/librarian`) fonctionne sur le **schéma unifié**
produit par la migration : `users` (avec `student_profiles` /
`teacher_profiles`), `books`, `book_loans`, `fine_records`, `messages` et
`book_requests`. Les anciennes tables sont conservées (non utilisées) jusqu'à
ce que vous soyez prêt à les retirer — le bloc `RENAME TABLE` en bas de
`schema-modernization.sql` s'en charge.

Les paramètres de connexion MySQL, l'URL publique et l'expéditeur des e-mails
sont lus par `inc/config.php`. Les valeurs par défaut visent le poste local
(`localhost`, base `project`, utilisateur `root` sans mot de passe) ; en
production, copier `inc/config.local.example.php` en `inc/config.local.php` et
renseigner les identifiants fournis par l'hébergeur (fichier ignoré par Git).

Les mots de passe sont stockés sous forme de hachages bcrypt. Les mots de passe
en clair hérités des anciennes versions sont vérifiés par comparaison à
constante de temps puis re-hachés de façon transparente à chaque prochaine
connexion réussie de l'utilisateur.

## Lancement

Toute version de PHP 8 convient, par exemple le serveur intégré :

```bash
php -S 127.0.0.1:8080 -t Source/librarian
```

Ouvrez ensuite <http://127.0.0.1:8080/> (panneau bibliothécaire, connexion
par défaut `admin` / `admin` avec les données d'exemple) ou
<http://127.0.0.1:8080/user/> (site public avec les portails étudiant et
enseignant).

## Déploiement sur cPanel

`python tools/build-deploy.py` génère deux fichiers dans `dist/` :
`lms-deploy.zip` (l'application, prête à extraire dans `public_html`) et
`lms-database.sql` (base complète pour phpMyAdmin). La procédure détaillée —
création de la base, import, configuration, SSL, numéros de vérification — est
dans [DEPLOY-CPANEL.md](DEPLOY-CPANEL.md).

## Repartir d'une base vide

Pour un site réel, les données de démonstration doivent disparaître :

```bash
php tools/lms-reset.php --admin=admin --email=admin@mon-domaine.com
```

Le script affiche un mot de passe fort (généré, affiché une seule fois) et
écrit `dist/lms-reset.sql`, à importer dans la base après le dump. Il tronque
toutes les tables, conserve le schéma et recrée un unique administrateur
(`role = librarian`) avec un mot de passe bcrypt.

## Test de fumée

`Source/librarian/tests/smoke-test.php` vérifie les deux portails face à la
base de données migrée (connexions, tableaux de bord, listes) et exerce le
cycle complet prêt → retour → amende de retard avant de restaurer la base :

```bash
php -S 127.0.0.1:8090 -t Source/librarian &
php Source/librarian/tests/smoke-test.php http://127.0.0.1:8090
```

Résultat attendu : `ALL CHECKS PASSED` et code de sortie 0.
