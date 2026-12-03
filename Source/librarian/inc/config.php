<?php
/**
 * Configuration centrale : base de données, URL publique, expéditeur des e-mails.
 *
 * Les valeurs par défaut correspondent au poste de développement local
 * (XAMPP/WAMP : utilisateur « root » sans mot de passe, base « project »).
 *
 * En production, créer `inc/config.local.php` (non versionné) à côté de ce
 * fichier, qui renvoie un tableau partiel :
 *
 *   <?php
 *   return array(
 *       'db_host'   => 'localhost',
 *       'db_name'   => 'compte_lms',      // préfixe cPanel + nom
 *       'db_user'   => 'compte_lms',
 *       'db_pass'   => 'motdepasse',
 *       'base_url'  => 'https://exemple.com',  // optionnel : détecté sinon
 *       'mail_from' => 'no-reply@exemple.com', // doit appartenir au domaine
 *   );
 *
 * Les mêmes valeurs peuvent venir de l'environnement (LMS_DB_HOST,
 * LMS_DB_NAME, LMS_DB_USER, LMS_DB_PASS, LMS_DB_PORT, LMS_BASE_URL,
 * LMS_MAIL_FROM), ce qui évite d'écrire un mot de passe sur le disque.
 */

if (!function_exists('lms_config')) {
    /** Configuration fusionnée (défauts < environnement < config.local.php). */
    function lms_config()
    {
        static $config = null;
        if ($config !== null) {
            return $config;
        }

        $config = array(
            'db_host'   => 'localhost',
            'db_port'   => 3306,
            'db_name'   => 'project',
            'db_user'   => 'root',
            'db_pass'   => '',
            'db_socket' => '',
            'base_url'  => '',
            'mail_from' => '',
            'smtp_user' => '',
            'smtp_pass' => '',
            'smtp_host' => 'smtp.gmail.com',
            'smtp_port' => 587,
        );

        $env = array(
            'db_host'   => 'LMS_DB_HOST',
            'db_port'   => 'LMS_DB_PORT',
            'db_name'   => 'LMS_DB_NAME',
            'db_user'   => 'LMS_DB_USER',
            'db_pass'   => 'LMS_DB_PASS',
            'db_socket' => 'LMS_DB_SOCKET',
            'base_url'  => 'LMS_BASE_URL',
            'mail_from' => 'LMS_MAIL_FROM',
            'smtp_user' => 'LMS_SMTP_USER',
            'smtp_pass' => 'LMS_SMTP_PASS',
            'smtp_host' => 'LMS_SMTP_HOST',
            'smtp_port' => 'LMS_SMTP_PORT',
        );
        foreach ($env as $key => $var) {
            $value = getenv($var);
            if ($value !== false && $value !== '') {
                $config[$key] = $value;
            }
        }

        $local = __DIR__ . '/config.local.php';
        if (is_file($local)) {
            $override = require $local;
            if (is_array($override)) {
                foreach ($override as $key => $value) {
                    if ($value !== null && $value !== '') {
                        $config[$key] = $value;
                    }
                }
            }
        }

        return $config;
    }

    /** Valeur de configuration (clé absente ou vide => $default). */
    function lms_setting($key, $default = '')
    {
        $config = lms_config();
        return (isset($config[$key]) && $config[$key] !== '') ? $config[$key] : $default;
    }

    /**
     * Paramètres de connexion MySQL. Une socket Unix l'emporte sur host/port
     * quand `db_socket` est renseignée (utile sur certains hébergements).
     */
    function lms_db_config()
    {
        return array(
            'dsn'  => lms_db_dsn(),
            'user' => (string) lms_setting('db_user'),
            'pass' => (string) lms_setting('db_pass', ''),
        );
    }

    /** DSN PDO MySQL construit à partir de la configuration. */
    function lms_db_dsn()
    {
        $socket = (string) lms_setting('db_socket', '');
        if ($socket !== '') {
            return 'mysql:unix_socket=' . $socket . ';dbname=' . lms_setting('db_name') . ';charset=utf8mb4';
        }

        $dsn = 'mysql:host=' . lms_setting('db_host') . ';port=' . (int) lms_setting('db_port', 3306);
        return $dsn . ';dbname=' . lms_setting('db_name') . ';charset=utf8mb4';
    }

    /**
     * Chemin URL du dossier de l'application, déduit de son emplacement réel
     * sous la racine web ('' si l'application est à la racine du domaine,
     * '/lms' si elle est dans un sous-dossier).
     */
    function lms_app_path()
    {
        static $path = null;
        if ($path !== null) {
            return $path;
        }

        $root = str_replace('\\', '/', dirname(__DIR__)); // .../librarian
        $doc  = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
        $path = '';

        if ($doc !== false) {
            $doc  = rtrim(str_replace('\\', '/', $doc), '/');
            $real = realpath($root);
            $real = $real === false ? $root : rtrim(str_replace('\\', '/', $real), '/');
            if ($real === $doc) {
                $path = '';
            } elseif (strpos($real . '/', $doc . '/') === 0) {
                $path = substr($real, strlen($doc));
            }
        }

        return $path;
    }

    /** URL de base absolue de l'application, sans barre finale. */
    function lms_base_url()
    {
        $configured = rtrim((string) lms_setting('base_url', ''), '/');
        if ($configured !== '') {
            return $configured;
        }

        $https  = (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);
        $host   = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';

        return ($https ? 'https' : 'http') . '://' . $host . lms_app_path();
    }

    /** URL absolue d'un chemin interne à l'application (ex. 'shared/verify.php'). */
    function lms_url($path = '')
    {
        return lms_base_url() . '/' . ltrim((string) $path, '/');
    }

    /**
     * Adresse expéditrice des e-mails. Sur un hébergement cPanel, elle doit
     * appartenir au domaine hébergé, sinon les messages sont rejetés (SPF).
     */
    function lms_mail_from()
    {
        $from = (string) lms_setting('mail_from', '');
        if ($from !== '') {
            return $from;
        }

        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
        $host = preg_replace('/:\d+$/', '', $host);
        if ($host === '' || filter_var('no-reply@' . $host, FILTER_VALIDATE_EMAIL) === false) {
            return 'no-reply@localhost';
        }

        return 'no-reply@' . $host;
    }

    /** En-têtes communs des e-mails HTML envoyés par mail(). */
    function lms_mail_headers()
    {
        return "From: " . lms_mail_from() . "\r\n"
            . "MIME-Version: 1.0\r\n"
            . "Content-type: text/html; charset=UTF-8\r\n";
    }

    /**
     * Envoi d'un e-mail HTML.
     *
     * L'hébergeur refuse le SMTP sortant (ports 25/465/587 refusés, donc mail()
     * ne peut rien livrer). Si une clé d'API est configurée (`mail_api_key`),
     * le message part en HTTPS : Brevo par défaut, ou Resend avec
     * `mail_api` = 'resend'. Sans clé, on garde mail() pour le développement.
     */
    function lms_mail_send($to, $subject, $html)
    {
        $to = trim((string) $to);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $key = (string) lms_setting('mail_api_key', '');
        if ($key === '') {
            return @mail($to, (string) $subject, (string) $html, lms_mail_headers());
        }

        $from = lms_mail_from();
        $api  = strtolower((string) lms_setting('mail_api', 'brevo'));

        if ($api === 'resend') {
            $url     = 'https://api.resend.com/emails';
            $payload = array(
                'from'    => $from,
                'to'      => array($to),
                'subject' => (string) $subject,
                'html'    => (string) $html,
            );
            $headers = array('Authorization: Bearer ' . $key);
        } else {
            $url     = 'https://api.brevo.com/v3/smtp/email';
            $payload = array(
                'sender'      => array('email' => $from, 'name' => 'LMS'),
                'to'          => array(array('email' => $to)),
                'subject'     => (string) $subject,
                'htmlContent' => (string) $html,
            );
            $headers = array('api-key: ' . $key);
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => array_merge($headers, array(
                'Content-Type: application/json',
                'Accept: application/json',
            )),
        ));
        $response = curl_exec($ch);
        $status   = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($status < 200 || $status >= 300) {
            error_log('LMS mail: échec ' . $api . ' (' . $status . ') ' . $response . ' ' . $error);
            return false;
        }

        return true;
    }
}
