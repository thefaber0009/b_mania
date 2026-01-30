<?php
// includes/check_auth.php
require_once('auth_check.php');

$autenticado = verificarAutenticacion();

header('Content-Type: application/json');
echo json_encode(['autenticado' => $autenticado]);
?>