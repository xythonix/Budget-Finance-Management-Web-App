<?php
require_once __DIR__ . '/../includes/auth.php';
$params = http_build_query(['client_id'=>GITHUB_CLIENT_ID,'scope'=>'user:email']);
header('Location: https://github.com/login/oauth/authorize?' . $params);
exit;
