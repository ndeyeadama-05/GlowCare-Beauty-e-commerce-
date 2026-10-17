<?php

require_once __DIR__ . '/../vendor/autoload.php';
 
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

 
/* =========================================================
   FUSEAU HORAIRE
========================================================= */
 
date_default_timezone_set('Africa/Dakar');

/* =========================================================
   ERREURS : affichées seulement en local
========================================================= */
 
$appEnv = $_ENV['APP_ENV'] ?? 'production';
 
ini_set('display_errors', $appEnv === 'local' ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);


 
if (!defined('WHATSAPP_NUMBER')) {
    define('WHATSAPP_NUMBER', preg_replace('/\D/', '', $_ENV['WHATSAPP_NUMBER'] ?? ''));
}

/* =========================================================
   COOKIE DE SESSION SÉCURISÉ
   (appliqué si la session n'est pas encore démarrée)
========================================================= */
 
if (session_status() === PHP_SESSION_NONE) {
 
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
 
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
/* =========================================================
   URL DE BASE DU SITE
========================================================= */

$host = $_SERVER['HTTP_HOST'] ?? '';

$requestPath = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/',
    PHP_URL_PATH
);


/* =========================================================
   LARAGON - DOMAINE .TEST
========================================================= */

if (stripos($host, 'GlowCare-Beauty.test') !== false) {

    define('BASE_URL', '');

}


/* =========================================================
   NGROK
========================================================= */

elseif (stripos($host, 'ngrok') !== false) {

    /*
     * Si Ngrok ouvre :
     * https://xxxx.ngrok-free.app/GlowCare-Beauty/
     *
     * alors BASE_URL = /GlowCare-Beauty
     *
     * Si Ngrok ouvre directement :
     * https://xxxx.ngrok-free.app/
     *
     * alors BASE_URL = ''
     */

    if (
        strpos($requestPath, '/GlowCare-Beauty') === 0
    ) {

        define('BASE_URL', '/GlowCare-Beauty');

    } else {

        define('BASE_URL', '');
    }

}


/* =========================================================
   LOCALHOST
========================================================= */

elseif (
    stripos($host, 'localhost') !== false ||
    stripos($host, '127.0.0.1') !== false
) {

    define('BASE_URL', '/GlowCare-Beauty');

}


/* =========================================================
   VALEUR PAR DÉFAUT
========================================================= */

else {

    define('BASE_URL', '/GlowCare-Beauty');

}