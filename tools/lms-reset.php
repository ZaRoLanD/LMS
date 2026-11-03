<?php
/**
 * Génère dist/lms-reset.sql : vide toutes les données de la base et recrée
 * un seul compte administrateur (rôle « librarian ») pour gérer le site.
 *
 * Le script produit conserve le schéma (aucune table supprimée) : il tronque
 * toutes les tables existantes de la base ciblée, y compris les tables
 * historiques issues de project.sql (utilisateurs de démonstration, prêts,
 * amendes, messages…), puis insère l'administrateur avec un mot de passe
 * haché en bcrypt (password_hash), jamais en clair.
 *
 * Usage :
 *   php tools/lms-reset.php                       # admin / mot de passe généré
 *   php tools/lms-reset.php --admin=s.kone --name="S. Koné" --email=s.kone@exemple.ci
 *   php tools/lms-reset.php --password='MonMotDePasse' --out=/chemin/reset.sql
 *
 * Le fichier généré s'importe dans phpMyAdmin (onglet « Importer ») :
 *   mysql -u UTILISATEUR -p NOM_DE_LA_BASE < dist/lms-reset.sql
 *
 * ⚠️  Opération destructive et irréversible : faire une sauvegarde avant.
 */

const DEFAULT_OUT = 'dist/lms-reset.sql';
const PASSWORD_ALPHABET = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';

/** Option de ligne de commande (--clé=valeur), ou $default. */
function opt(array $args, $key, $default = null)
{
    foreach ($args as $arg) {
        if (strpos($arg, "--$key=") === 0) {
            return substr($arg, strlen($key) + 3);
        }
    }
    return $default;
}

/** Mot de passe aléatoire (sans caractères ambigus : 0/O, 1/l/I). */
function random_password($length = 20)
{
    $max = strlen(PASSWORD_ALPHABET) - 1;
    $out = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= PASSWORD_ALPHABET[random_int(0, $max)];
    }
    return $out;
}

/** Chaîne littérale SQL échappée (le fichier reste en utf8mb4). */
function sql_string($value)
{
    return "'" . str_replace(
        array('\\', "'"),
        array('\\\\', "\\'"),
        (string) $value
    ) . "'";
}

$args   = array_slice($argv, 1);
$admin  = (string) opt($args, 'admin', 'admin');
$name   = (string) opt($args, 'name', 'Administrateur');
$email  = (string) opt($args, 'email', 'admin@institutfinak.ci');
$plain  = opt($args, 'password');
$out    = (string) opt($args, 'out', dirname(__DIR__) . '/' . DEFAULT_OUT);

if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{2,49}$/', $admin)) {
    fwrite(STDERR, "Identifiant invalide : 3 à 50 caractères, lettres/chiffres/._-\n");
    exit(1);
}
if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    fwrite(STDERR, "Adresse e-mail invalide : $email\n");
    exit(1);
}

$generated = ($plain === null || $plain === '');
if ($generated) {
    $plain = random_password(20);
}
if (strlen($plain) < 8) {
    fwrite(STDERR, "Mot de passe trop court (8 caractères minimum).\n");
    exit(1);
}

$hash = password_hash($plain, PASSWORD_DEFAULT);

$sql = <<<SQL
-- LMS — remise à zéro de la base.
--
-- 1. Tronque TOUTES les tables de la base ciblée (comptes de démonstration,
--    prêts, amendes, messages, demandes, livres, tables historiques de
--    project.sql).
-- 2. Recrée un unique compte administrateur (rôle « librarian »).
--
-- Le schéma est conservé : ce fichier ne crée ni ne supprime aucune table.
-- Import : phpMyAdmin → Importer, ou
--          mysql -u UTILISATEUR -p NOM_DE_LA_BASE < lms-reset.sql
--
-- /!\\ Opération destructive et irréversible : sauvegarder avant.

SET NAMES utf8mb4;

DROP PROCEDURE IF EXISTS `lms_wipe_data`;

DELIMITER $$

CREATE PROCEDURE `lms_wipe_data`()
BEGIN
    DECLARE fini INT DEFAULT 0;
    DECLARE nom  VARCHAR(64);
    DECLARE tables CURSOR FOR
        SELECT table_name
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
          AND table_type = 'BASE TABLE';
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET fini = 1;

    SET FOREIGN_KEY_CHECKS = 0;
    OPEN tables;
    efface: LOOP
        FETCH tables INTO nom;
        IF fini = 1 THEN
            LEAVE efface;
        END IF;
        SET @lms_sql = CONCAT('TRUNCATE TABLE `', REPLACE(nom, '`', '``'), '`');
        PREPARE lms_stmt FROM @lms_sql;
        EXECUTE lms_stmt;
        DEALLOCATE PREPARE lms_stmt;
    END LOOP;
    CLOSE tables;
    SET FOREIGN_KEY_CHECKS = 1;
END$$

DELIMITER ;

CALL `lms_wipe_data`();
DROP PROCEDURE IF EXISTS `lms_wipe_data`;

-- Compte administrateur unique ------------------------------------------------
INSERT INTO `users`
      (`username`, `password`, `role`, `name`, `email`, `phone`, `address`,
       `photo`, `status`, `email_verified`, `verification_key`, `created_at`)
VALUES
      (@@ADMIN@@, @@HASH@@, 'librarian', @@NAME@@, @@EMAIL@@,
       '', '', '', 'active', 1, NULL, NOW());

-- Vérification : doit renvoyer 1 ligne « librarian » et 0 autre compte.
SELECT `id`, `username`, `role`, `status` FROM `users`;

SQL;

$sql = str_replace(
    array('@@ADMIN@@', '@@HASH@@', '@@NAME@@', '@@EMAIL@@'),
    array(sql_string($admin), sql_string($hash), sql_string($name), sql_string($email)),
    $sql
);

$dir = dirname($out);
if (!is_dir($dir)) {
    mkdir($dir, 0775, true);
}
if (file_put_contents($out, $sql) === false) {
    fwrite(STDERR, "Impossible d'écrire $out\n");
    exit(1);
}

echo "Fichier généré : $out\n";
echo "Administrateur : $admin ($email)\n";
if ($generated) {
    echo "Mot de passe   : $plain\n";
    echo "(généré une seule fois : note-le, il n'est pas récupérable depuis la base)\n";
}
echo "Import         : mysql -u UTILISATEUR -p NOM_DE_LA_BASE < $out\n";
