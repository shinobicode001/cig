<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si l'utilisateur est connecté sinon il est rediriger vers la page de login
if (!isset($_SESSION["id_utilisateur"])) {
    header("Location: login.php");
    exit;
}
?>