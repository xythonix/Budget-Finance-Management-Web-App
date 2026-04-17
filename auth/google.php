<?php
require_once __DIR__ . '/../includes/auth.php';
// Google OAuth - configure GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in config/database.php
// This stub redirects to Google. In production, use league/oauth2-google or similar.

$redirectUri = APP_URL . '/auth/google-callback.php';
$params = http_build_query([
    'client_id'     => GOOGLE_CLIENT_ID,
    'redirect_uri'  => $redirectUri,
    'response_type' => 'code',
    'scope'         => 'email profile',
    'access_type'   => 'online',
]);
header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $params);
exit;
