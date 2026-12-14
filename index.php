<?php
require_once "protection.php";
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des états civils</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <!-- En-tête de l'application -->
    <header>
        <h1>GESTION DES ÉTATS CIVILS</h1>
        <p>Plateforme de gestion des actes d'état civil</p>
    </header>

    <!-- Menu de navigation -->
    <nav>
        <a href="index.php">Accueil</a>
        <a href="#naissances">Naissances</a>
        <a href="#deces">Décès</a>
        <a href="#consultation">Consultation</a>
        <a href="#documents">Documents</a>
    </nav>

    <!-- Contenu principal -->
    <main>

        <section class="bienvenue">
            <h2>Bienvenue dans votre espace de gestion</h2>
            <p>
                Gérez les déclarations de naissance et de décès
                ainsi que la production des documents officiels.
            </p>
        </section>

        <!-- Les différentes fonctionnalités -->
        <section class="tableau-bord">

            <div class="carte" id="naissances">
                <h3>Déclaration de naissance</h3>
                <p>Enregistrer une nouvelle déclaration de naissance.</p>
            </div>

            <div class="carte" id="deces">
                <h3>Déclaration de décès</h3>
                <p>Enregistrer une nouvelle déclaration de décès.</p>
            </div>

            <div class="carte" id="consultation">
                <h3>Consultation</h3>
                <p>Consulter les déclarations enregistrées par année.</p>
            </div>

            <div class="carte" id="documents">
                <h3>Documents officiels</h3>
                <p>Produire un extrait de naissance ou une attestation de décès.</p>
            </div>

        </section>

    </main>

    <!-- Pied de page -->
    <footer>
        <p>Gestion des états civils - Tous droits réservés</p>
    </footer>

</body>
</html>