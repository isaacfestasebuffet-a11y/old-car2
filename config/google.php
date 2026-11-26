<?php
require_once __DIR__ . '/env.php';

if (!defined('GOOGLE_CLIENT_ID'))     { define('GOOGLE_CLIENT_ID',     app_env('GOOGLE_CLIENT_ID', '')); }
if (!defined('GOOGLE_CLIENT_SECRET')) { define('GOOGLE_CLIENT_SECRET', app_env('GOOGLE_CLIENT_SECRET', '')); }
if (!defined('GOOGLE_REDIRECT_URI'))  { define('GOOGLE_REDIRECT_URI',  app_env('GOOGLE_REDIRECT_URI', '')); }


if (!defined('GOOGLE_AUTH_URL'))     { define('GOOGLE_AUTH_URL',     'https://accounts.google.com/o/oauth2/v2/auth'); }
if (!defined('GOOGLE_TOKEN_URL'))    { define('GOOGLE_TOKEN_URL',    'https://oauth2.googleapis.com/token'); }
if (!defined('GOOGLE_USERINFO_URL')) { define('GOOGLE_USERINFO_URL', 'https://openidconnect.googleapis.com/v1/userinfo'); }

function googleConfigurado(): bool
{
    return GOOGLE_CLIENT_ID !== '' && GOOGLE_CLIENT_SECRET !== '';
}

function googleRedirectUri(): string
{
    if (GOOGLE_REDIRECT_URI !== '') {
        return GOOGLE_REDIRECT_URI;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
    return ($https ? 'https' : 'http') . '://' . $host . $dir . '/index.php?controller=auth&action=google_callback';
}
