<?php
require_once "droits.php";
require_once "connexion.php";

// La gestion des départements est réservée à l'administrateur.
exiger_administrateur();

$message = "";
$type_message = "";

// ========================================
// 1. ENREGISTREMENT D'UN departement
// ========================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nom_departement = trim($_POST["nom_departement"] ?? "");
    $id_region = (int) ($_POST["id_region"] ?? 0);

    if ($nom_departement === "" || $id_region <= 0) {

        $message = "Veuillez remplir tous les champs.";
        $type_message = "erreur";

    } else {

        // Vérifier que la région existe.
        $verification_region = $connexion->prepare(
            "SELECT id_region FROM region WHERE id_region = ?"
        );

        $verification_region->bind_param("i", $id_region);
        $verification_region->execute();

        $region_existante = $verification_region->get_result();

        if ($region_existante->num_rows === 0) {

            $message = "La région sélectionnée n'existe pas.";
            $type_message = "erreur";

        } else {

            // Vérifier les doublons dans la même région.
            $verification = $connexion->prepare(
                "SELECT id_departement
                 FROM departement
                 WHERE nom_departement = ?
                 AND id_region = ?"
            );

            $verification->bind_param("si", $nom_departement, $id_region);
            $verification->execute();

            $departement_existant = $verification->get_result();

            if ($departement_existant->num_rows > 0) {

                $message = "Ce département existe déjà dans cette région.";
                $type_message = "erreur";

            } else {

                // Enregistrer le département.
                $requete = $connexion->prepare(
                    "INSERT INTO departement
                     (nom_departement, id_region)
                     VALUES (?, ?)"
                );

                $requete->bind_param("si", $nom_departement, $id_region);

                if ($requete->execute()) {

                    $message = "Le département a été enregistré avec succès !";
                    $type_message = "succes";

                } else {

                    $message = "Erreur lors de l'enregistrement : " . $requete->error;
                    $type_message = "erreur";
                }

                $requete->close();
            }

            $verification->close();
        }

        $verification_region->close();
    }
}

// ========================================
// 2. RECUPERATION DES REGIONS
// ========================================

$regions = $connexion->query(
    "SELECT id_region, nom_region
     FROM region
     ORDER BY nom_region"
);

if (!$regions) {
    die("Erreur lors du chargement des régions : " . $connexion->error);
}

// ========================================
// 3. RECUPERATION DES DEPARTEMENTS
// ========================================

$resultat = $connexion->query(
    "SELECT
        d.id_departement,
        d.nom_departement,
        r.nom_region
     FROM departement d
     INNER JOIN region r
        ON d.id_region = r.id_region
     ORDER BY d.id_departement DESC"
);

if (!$resultat) {
    die("Erreur lors du chargement des départements : " . $connexion->error);
}

$nombre_departements = $resultat->num_rows;
$nombre_regions = $regions->num_rows;

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestion des départements</title>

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

        input[type="text"],
        select {
            width: 100%;
            max-width: 550px;
            padding: 13px;
            border: 1px solid #ccd6e3;
            border-radius: 8px;
            font-size: 15px;
            background: white;
            outline: none;
        }

        input[type="text"]:focus,
        select:focus {
            border-color: #2878d0;
            box-shadow: 0 0 0 3px rgba(40, 120, 208, 0.12);
        }

        .champ {
            margin-bottom: 20px;
        }

        button {
            margin-top: 5px;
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
            min-width: 500px;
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

        .region {
            display: inline-block;
            background: #e8f7f4;
            color: #147d69;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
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

        .avertissement {
            padding: 13px;
            background: #fff6df;
            color: #8a6116;
            border-radius: 8px;
            margin-bottom: 18px;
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
        <h1>Gestion des départements</h1>
        <p>Enregistrement et consultation des départements par région</p>
    </div>
</header>

<main>

    <section class="carte">

        <h2>Ajouter un département</h2>

        <p class="description">
            Enregistrez un département et rattachez-le à sa région.
        </p>

        <?php if ($message !== ""): ?>
            <div class="message <?= htmlspecialchars($type_message) ?>">
                <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <?php if ($nombre_regions > 0): ?>

            <form method="POST" action="">

                <div class="champ">
                    <label for="nom_departement">
                        Nom du département
                    </label>

                    <input
                        type="text"
                        id="nom_departement"
                        name="nom_departement"
                        placeholder="Exemple : Rufisque"
                        required
                    >
                </div>

                <div class="champ">
                    <label for="id_region">
                        Région de rattachement
                    </label>

                    <select name="id_region" id="id_region" required>

                        <option value="">
                            Sélectionner une région
                        </option>

                        <?php while ($region = $regions->fetch_assoc()): ?>

                            <option value="<?= (int) $region["id_region"] ?>">
                                <?= htmlspecialchars($region["nom_region"], ENT_QUOTES, "UTF-8") ?>
                            </option>

                        <?php endwhile; ?>

                    </select>
                </div>

                <button type="submit">
                    Enregistrer le département
                </button>

            </form>

        <?php else: ?>

            <div class="avertissement">
                Aucune région n'est encore enregistrée.
                Vous devez d'abord ajouter une région avant de créer un département.
            </div>

        <?php endif; ?>

    </section>

    <section class="carte">

        <h2>Liste des départements</h2>

        <p class="description">
            Consultez les départements et les régions auxquels ils sont rattachés.
        </p>

        <div class="statistique">
            Nombre total de départements : <?= $nombre_departements ?>
        </div>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Identifiant</th>
                        <th>Département</th>
                        <th>Région de rattachement</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($nombre_departements > 0): ?>

                        <?php while ($ligne = $resultat->fetch_assoc()): ?>

                            <tr>

                                <td class="identifiant">
                                    <?= htmlspecialchars($ligne["id_departement"], ENT_QUOTES, "UTF-8") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ligne["nom_departement"], ENT_QUOTES, "UTF-8") ?>
                                </td>

                                <td>
                                    <span class="region">
                                        <?= htmlspecialchars($ligne["nom_region"], ENT_QUOTES, "UTF-8") ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3" class="vide">
                                Aucun département n'est encore enregistré.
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