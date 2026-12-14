<?php

require_once "droits.php";
require_once "connexion.php";

// ==================================================
// 1. VERIFICATION DES DROITS D'ACCES
// ==================================================

$role = $_SESSION["role"] ?? "";

if (!in_array($role, ["administrateur", "agent"], true)) {
    header("Location: deconnexion.php");
    exit;
}

$message = "";
$type_message = "";

// ==================================================
// 2. ENREGISTREMENT D'UN ETABLISSEMENT
// ==================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nom = trim($_POST["nom_etablissement"] ?? "");
    $type = trim($_POST["type_etablissement"] ?? "");
    $adresse = trim($_POST["adresse_etablissement"] ?? "");
    $ville = trim($_POST["ville_etablissement"] ?? "");

    $types_autorises = ["Hôpital", "Clinique", "Dispensaire"];

    if (
        $nom !== "" &&
        $type !== "" &&
        $adresse !== "" &&
        $ville !== ""
    ) {

        if (!in_array($type, $types_autorises, true)) {

            $message = "Veuillez sélectionner un type d'établissement valide.";
            $type_message = "erreur";

        } else {

            // Vérifier si l'établissement existe déjà
            $verification = $connexion->prepare(
                "SELECT id_etablissement_sante
                 FROM etablissement_sante
                 WHERE nom_etablissement = ?
                 AND adresse_etablissement = ?
                 AND ville_etablissement = ?"
            );

            $verification->bind_param(
                "sss",
                $nom,
                $adresse,
                $ville
            );

            $verification->execute();

            $etablissement_existe =
                $verification->get_result()->num_rows > 0;

            $verification->close();

            if ($etablissement_existe) {

                $message = "Cet établissement est déjà enregistré à cette adresse.";
                $type_message = "erreur";

            } else {

                // Enregistrer l'établissement
                $sql = "INSERT INTO etablissement_sante
                        (nom_etablissement, type_etablissement,
                         adresse_etablissement, ville_etablissement)
                        VALUES (?, ?, ?, ?)";

                $requete = $connexion->prepare($sql);

                $requete->bind_param(
                    "ssss",
                    $nom,
                    $type,
                    $adresse,
                    $ville
                );

                if ($requete->execute()) {

                    $message = "Établissement enregistré avec succès !";
                    $type_message = "succes";

                } else {

                    $message = "Erreur lors de l'enregistrement : " . $requete->error;
                    $type_message = "erreur";

                }

                $requete->close();
            }
        }

    } else {

        $message = "Veuillez remplir tous les champs.";
        $type_message = "erreur";

    }
}

// ==================================================
// 3. RECUPERATION DES ETABLISSEMENTS
// ==================================================

$resultat = $connexion->query(
    "SELECT *
     FROM etablissement_sante
     ORDER BY id_etablissement_sante DESC"
);

$nombre_etablissements = $resultat->num_rows;

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestion des établissements de santé</title>

    <link rel="stylesheet" href="style.css">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f3f6fb;
            font-family: Arial, sans-serif;
            color: #243247;
        }

        header {
            background: linear-gradient(135deg, #123b70, #2475c7);
            color: white;
            padding: 30px 20px;
            text-align: center;
        }

        header h1 {
            margin: 0 0 10px;
            font-size: 26px;
        }

        header p {
            margin: 0;
            opacity: 0.9;
        }

        main {
            width: 92%;
            max-width: 1200px;
            margin: 30px auto;
        }

        .carte {
            background: white;
            padding: 25px;
            margin-bottom: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(20, 50, 90, 0.07);
        }

        .carte h2 {
            color: #174b85;
            margin-top: 0;
            margin-bottom: 22px;
            font-size: 21px;
        }

        .formulaire {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .champ {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .champ label {
            font-weight: bold;
            color: #34465e;
        }

        .champ input,
        .champ select {
            width: 100%;
            padding: 13px;
            border: 1px solid #d5dfeb;
            border-radius: 8px;
            font-size: 15px;
            background: white;
        }

        .champ input:focus,
        .champ select:focus {
            outline: none;
            border-color: #2475c7;
            box-shadow: 0 0 0 3px rgba(36, 117, 199, 0.12);
        }

        .champ-complet {
            grid-column: 1 / -1;
        }

        button {
            background: #1765ad;
            color: white;
            border: none;
            padding: 13px 22px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s;
        }

        button:hover {
            background: #104b83;
            transform: translateY(-1px);
        }

        .message {
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: bold;
        }

        .succes {
            background: #e4f7ec;
            color: #187443;
        }

        .erreur {
            background: #fdeaea;
            color: #b42318;
        }

        .statistique {
            display: inline-block;
            background: #eaf3ff;
            color: #175b9e;
            padding: 10px 16px;
            border-radius: 9px;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .tableau-conteneur {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th {
            background: #eaf2fb;
            color: #174b85;
            padding: 14px;
            text-align: left;
        }

        td {
            padding: 14px;
            border-bottom: 1px solid #e8edf3;
        }

        tbody tr:hover {
            background: #f7faff;
        }

        .identifiant {
            color: #1765ad;
            font-weight: bold;
        }

        .type {
            display: inline-block;
            background: #eaf3ff;
            color: #175b9e;
            padding: 6px 10px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: bold;
        }

        .retour {
            display: inline-block;
            margin: 5px 0 30px;
            padding: 12px 18px;
            background: white;
            color: #1765ad;
            border: 1px solid #d5dfeb;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
        }

        .retour:hover {
            background: #eaf3ff;
        }

        .vide {
            text-align: center;
            color: #718096;
            padding: 25px;
        }

        @media (max-width: 650px) {

            .formulaire {
                grid-template-columns: 1fr;
            }

            .champ-complet {
                grid-column: auto;
            }

            .carte {
                padding: 18px;
            }

            header h1 {
                font-size: 21px;
            }
        }

    </style>

</head>

<body>

<header>
    <h1>GESTION DES ÉTABLISSEMENTS DE SANTÉ</h1>
    <p>Enregistrement des hôpitaux, cliniques et dispensaires</p>
</header>

<main>

    <!-- FORMULAIRE D'AJOUT -->

    <section class="carte">

        <h2>🏥 Ajouter un établissement de santé</h2>

        <?php if ($message !== ""): ?>

            <div class="message <?= htmlspecialchars($type_message) ?>">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="" class="formulaire">

            <div class="champ">

                <label>Nom de l'établissement</label>

                <input
                    type="text"
                    name="nom_etablissement"
                    placeholder="Exemple : Hôpital de Pikine"
                    required
                >

            </div>

            <div class="champ">

                <label>Type d'établissement</label>

                <select name="type_etablissement" required>

                    <option value="">Choisir un type</option>
                    <option value="Hôpital">Hôpital</option>
                    <option value="Clinique">Clinique</option>
                    <option value="Dispensaire">Dispensaire</option>

                </select>

            </div>

            <div class="champ">

                <label>Adresse</label>

                <input
                    type="text"
                    name="adresse_etablissement"
                    placeholder="Adresse de l'établissement"
                    required
                >

            </div>

            <div class="champ">

                <label>Ville</label>

                <input
                    type="text"
                    name="ville_etablissement"
                    placeholder="Exemple : Dakar"
                    required
                >

            </div>

            <div class="champ-complet">

                <button type="submit">
                    Enregistrer l'établissement
                </button>

            </div>

        </form>

    </section>


    <!-- LISTE DES ETABLISSEMENTS -->

    <section class="carte">

        <h2>📋 Liste des établissements enregistrés</h2>

        <div class="statistique">
            <?= $nombre_etablissements ?> établissement(s) enregistré(s)
        </div>

        <div class="tableau-conteneur">

            <table>

                <thead>

                    <tr>
                        <th>Identifiant</th>
                        <th>Nom</th>
                        <th>Type</th>
                        <th>Adresse</th>
                        <th>Ville</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($nombre_etablissements > 0): ?>

                        <?php while ($ligne = $resultat->fetch_assoc()): ?>

                            <tr>

                                <td class="identifiant">
                                    <?= htmlspecialchars($ligne["id_etablissement_sante"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ligne["nom_etablissement"]) ?>
                                </td>

                                <td>
                                    <span class="type">
                                        <?= htmlspecialchars($ligne["type_etablissement"]) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ligne["adresse_etablissement"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ligne["ville_etablissement"]) ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="vide">
                                Aucun établissement n'a encore été enregistré.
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