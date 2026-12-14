<?php
session_start();

// Vider les informations de session
$_SESSION = [];

// Détruire la session
session_destroy();

// Retourner à la page de connexion
header("Location: login.php");
exit;
?>