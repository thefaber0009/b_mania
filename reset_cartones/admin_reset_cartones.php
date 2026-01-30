<?php
session_start();
include("includes/auth_check.php");

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    die("Acceso denegado");
}

unset($_SESSION['cartones']);

header("Location: ../cartones/seleccionar_cartones.php");
exit;

