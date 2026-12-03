<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($usuario === 'Agus' && $password === '1234') {
        $_SESSION['usuario'] = $usuario;
        header('Location: menu.php');
        exit;
    }

    header('Location: login.html?error=1');
    exit;
}

header('Location: login.html');
exit;