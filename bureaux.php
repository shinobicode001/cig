<?php

require_once "droits.php";
require_once "connexion.php";

exiger_administrateur();

$message = "";
$type_message = "";

// ==================================================
// 1. ENREGISTREMENT D'UN NOUVEAU BUREAU
// ==================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $num_commune = trim($_POST["num_commune"] ?? "");
    $nom_ville = trim($_POST["nom_ville"] ?? "");
    $id_commune = (int) ($_POST["id_commune"] ?? 0);

    if ($num_commune !== "" && $nom_ville !== "" && $id_commune > 0) {

        // Vérifier que la commune existe
        $verification = $connexion->prepare(
            "SELECT id_commune
             FROM commune
             WHERE id_commune = ?"
        );

        $verification->bind_param("i", $id_commune);
        $verification->execute();
        $commune_existe = $verification->get_result()->num_rows > 0;
        $verification->close();

        if (!$commune_existe) {

            $message = "La commune sélectionnée n'existe pas.";
            $type_message = "erreur";

        } else {

            // Vérifier si ce bureau existe déjà avec les mêmes informations
            $verification = $connexion->prepare(
                "SELECT id_bureau
                 FROM bureau_etat_civil
                 WHERE num_commune = ?
                 AND nom_ville = ?
                 AND id_commune = ?"
            );

            $verification->bind_param(
                "ssi",
                $num_commune,
                $nom_ville,
                $id_commune
            );

            $verification->execute();
            $bureau_existe = $verification->get_result()->num_rows > 0;
            $verification->close();

            if ($bureau_existe) {

                $message = "Ce bureau est déjà enregistré.";
                $type_message = "erreur";

            } else {

                // Insérer le nouveau bureau
                $sql = "INSERT INTO bureau_etat_civil
                        (num_commune, nom_ville, id_commune)
                        VALUES (?, ?, ?)";

                $requete = $connexion->prepare($sql);

                $requete->bind_param(
                    "ssi",
                    $num_commune,
                    $nom_ville,
                    $id_commune
                );

                if ($requete->execute()) {

                    $message = "Bureau d'état civil enregistré avec succès !";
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
// 2. RECUPERATION DES COMMUNES ET DE LEURS DEPARTEMENTS
// ==================================================

$communes = $connexion->query(
    "SELECT c.id_commune,
            c.nom_commune,
            d.nom_departement
     FROM commune c
     INNER JOIN departement d
        ON c.id_departement = d.id_departement
     ORDER BY d.nom_departement, c.nom_commune"
);

// ==================================================
// 3. RECUPERATION DES BUREAUX ENREGISTRES
// ==================================================

$resultat = $connexion->query(
    "SELECT b.id_bureau,
            b.num_commune,
            b.nom_ville,
            c.nom_commune,
            d.nom_departement
     FROM bureau_etat_civil b
     INNER JOIN commune c
        ON b.id_commune = c.id_commune
     INNER JOIN departement d
        ON c.id_departement = d.id_departement
     ORDER BY b.id_bureau DESC"
);

$nombre_bureaux = $resultat->num_rows;

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestion des bureaux d'état civil</title>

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
            max-width: 1150px;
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
            background: #fff;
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
            min-width: 650px;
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
    <h1>GESTION DES BUREAUX D'ÉTAT CIVIL</h1>
    <p>Enregistrement et consultation des bureaux</p>
</header>

<main>

    <!-- FORMULAIRE D'AJOUT -->

    <section class="carte">

        <h2>🏢 Ajouter un bureau d'état civil</h2>

        <?php if ($message !== ""): ?>
            <div class="message <?= htmlspecialchars($type_message) ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if ($communes->num_rows > 0): ?>

            <form method="POST" action="" class="formulaire">

                <div class="champ">
                    <label>Numéro de commune</label>

                    <input
                        type="text"
                        name="num_commune"
                        placeholder="Exemple : COM-001"
                        required
                    >
                </div>

                <div class="champ">
                    <label>Nom de la ville</label>

                    <input
                        type="text"
                        name="nom_ville"
                        placeholder="Exemple : Dakar"
                        required
                    >
                </div>

                <div class="champ champ-complet">
                    <label>Choisir la commune</label>

                    <select name="id_commune" required>

                        <option value="">Sélectionner une commune</option>

                        <?php while ($commune = $communes->fetch_assoc()): ?>

                            <option value="<?= (int) $commune["id_commune"] ?>">
                                <?= htmlspecialchars($commune["nom_commune"]) ?>
                                — Département de <?= htmlspecialchars($commune["nom_departement"]) ?>
                            </option>

                        <?php endwhile; ?>

                    </select>
                </div>

                <div class="champ-complet">
                    <button type="submit">
                        Enregistrer le bureau
                    </button>
                </div>

            </form>

        <?php else: ?>

            <p class="vide">
                Aucune commune n'est disponible. Veuillez d'abord enregistrer une commune.
            </p>

        <?php endif; ?>

    </section>


    <!-- LISTE DES BUREAUX -->

    <section class="carte">

        <h2>📋 Liste des bureaux enregistrés</h2>

        <div class="statistique">
            <?= $nombre_bureaux ?> bureau(x) enregistré(s)
        </div>

        <div class="tableau-conteneur">

            <table>

                <thead>
                    <tr>
                        <th>Identifiant</th>
                        <th>Numéro de commune</th>
                        <th>Nom de la ville</th>
                        <th>Commune</th>
                        <th>Département</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($nombre_bureaux > 0): ?>

                        <?php while ($ligne = $resultat->fetch_assoc()): ?>

                            <tr>

                                <td class="identifiant">
                                    <?= htmlspecialchars($ligne["id_bureau"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ligne["num_commune"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ligne["nom_ville"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ligne["nom_commune"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ligne["nom_departement"]) ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="vide">
                                Aucun bureau n'a encore été enregistré.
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