<?php
require_once "protection.php";

// Vérifier que l'utilisateur est administrateur
function exiger_administrateur() {
    if ($_SESSION["role"] !== "administrateur") {
        header("Location: index.php");
        exit;
    }
}

// Vérifier que l'utilisateur est un agent
function exiger_agent() {
    if ($_SESSION["role"] !== "agent") {
        header("Location: index.php");
        exit;
    }

    if (empty($_SESSION["id_bureau"])) {
        die("Erreur : aucun bureau n'est associé à ce compte.");
    }
}

// Récupérer le bureau de l'utilisateur connecté
function obtenir_id_bureau() {
    if ($_SESSION["role"] === "administrateur") {
        return null;
    }

    return (int) $_SESSION["id_bureau"];
}
?>