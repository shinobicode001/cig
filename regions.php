<?php
require_once "droits.php";
require_once "connexion.php";

// La gestion des régions est réservée à l'administrateur.
exiger_administrateur();

$message = "";
$type_message = "";

// ========================================
// 1. ENREGISTREMENT D'UNE region
// ========================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nom_region = trim($_POST["nom_region"] ?? "");

    if ($nom_region === "") {

        $message = "Veuillez saisir le nom de la région.";
        $type_message = "erreur";

    } else {

        // Vérifier si la région existe déjà.
        $verification = $connexion->prepare(
            "SELECT id_region FROM region WHERE nom_region = ?"
        );

        $verification->bind_param("s", $nom_region);
        $verification->execute();

        $existant = $verification->get_result();

        if ($existant->num_rows > 0) {

            $message = "Cette région existe déjà dans la base de données.";
            $type_message = "erreur";

        } else {

            // Enregistrer la nouvelle région.
            $requete = $connexion->prepare(
                "INSERT INTO region (nom_region) VALUES (?)"
            );

            $requete->bind_param("s", $nom_region);

            if ($requete->execute()) {

                $message = "La région a été enregistrée avec succès !";
                $type_message = "succes";

            } else {

                $message = "Erreur lors de l'enregistrement : " . $requete->error;
                $type_message = "erreur";
            }

            $requete->close();
        }

        $verification->close();
    }
}

// ========================================
// 2. RECUPERATION DES REGIONS
// ========================================

$resultat = $connexion->query(
    "SELECT * FROM region ORDER BY id_region DESC"
);

if (!$resultat) {
    die("Erreur lors du chargement des régions : " . $connexion->error);
}

$nombre_regions = $resultat->num_rows;
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestion des régions</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f3f6fb;
            color: #263445;
        }

        header {
            background: linear-gradient(135deg, #174ea6, #2878d0);
            color: white;
            padding: 30px 20px;
        }

        .entete {
            max-width: 1100px;
            margin: auto;
        }

        header h1 {
            margin: 0 0 8px;
            font-size: 27px;
        }

        header p {
            margin: 0;
            opacity: 0.9;
        }

        main {
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 18px;
        }

        .carte {
            background: white;
            padding: 25px;
            margin-bottom: 25px;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .carte h2 {
            margin-top: 0;
            color: #174ea6;
            font-size: 21px;
        }

        .description {
            color: #718096;
            margin-bottom: 22px;
        }

        label {
            display: block;
            margin-bottom: 9px;
            font-weight: bold;
        }

        input[type="text"] {
            width: 100%;
            max-width: 550px;
            padding: 13px;
            border: 1px solid #ccd6e3;
            border-radius: 8px;
            font-size: 15px;
            outline: none;
        }

        input[type="text"]:focus {
            border-color: #2878d0;
            box-shadow: 0 0 0 3px rgba(40, 120, 208, 0.12);
        }

        button {
            margin-top: 17px;
            padding: 12px 22px;
            background: #2166bd;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #174ea6;
        }

        .message {
            padding: 13px;
            margin-bottom: 20px;
            border-radius: 8px;
        }

        .succes {
            background: #e5f7ed;
            color: #167442;
        }

        .erreur {
            background: #fdeaea;
            color: #b42318;
        }

        .statistique {
            display: inline-block;
            background: #eaf2ff;
            color: #174ea6;
            padding: 12px 18px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-weight: bold;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 400px;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e8edf4;
        }

        th {
            background: #f0f5fc;
            color: #174ea6;
        }

        tr:hover td {
            background: #f8faff;
        }

        .identifiant {
            font-weight: bold;
            color: #2878d0;
        }

        .vide {
            text-align: center;
            color: #718096;
            padding: 25px;
        }

        .retour {
            display: inline-block;
            margin: 5px 0 25px;
            color: #2166bd;
            text-decoration: none;
            font-weight: bold;
        }

        .retour:hover {
            text-decoration: underline;
        }

        @media (max-width: 600px) {
            header h1 {
                font-size: 22px;
            }

            .carte {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<header>
    <div class="entete">
        <h1>Gestion des régions</h1>
        <p>Administration et consultation des régions enregistrées</p>
    </div>
</header>

<main>

    <section class="carte">

        <h2>Ajouter une région</h2>

        <p class="description">
            Enregistrez une nouvelle région dans le système de gestion des états civils.
        </p>

        <?php if ($message !== ""): ?>
            <div class="message <?= htmlspecialchars($type_message) ?>">
                <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <label for="nom_region">Nom de la région</label>

            <input
                type="text"
                id="nom_region"
                name="nom_region"
                placeholder="Exemple : Dakar"
                required
            >

            <br>

            <button type="submit">
                Enregistrer la région
            </button>

        </form>

    </section>

    <section class="carte">

        <h2>Liste des régions</h2>

        <p class="description">
            Consultez les régions déjà enregistrées dans la base de données.
        </p>

        <div class="statistique">
            Nombre total de régions : <?= $nombre_regions ?>
        </div>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Identifiant</th>
                        <th>Nom de la région</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($nombre_regions > 0): ?>

                        <?php while ($ligne = $resultat->fetch_assoc()): ?>

                            <tr>
                                <td class="identifiant">
                                    <?= htmlspecialchars($ligne["id_region"], ENT_QUOTES, "UTF-8") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ligne["nom_region"], ENT_QUOTES, "UTF-8") ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="2" class="vide">
                                Aucune région n'est encore enregistrée.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <a href="tableau_bord.php" class="retour">
        ← Retour au tableau de bord
    </a>

</main>

</body>
</html>