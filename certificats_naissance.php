<?php

require_once "droits.php";
require_once "connexion.php";

$message = "";
$type_message = "";

$id_bureau = obtenir_id_bureau();


// ==================================================
// 1. ENREGISTREMENT D'UN CERTIFICAT
// ==================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $date_de_delivrance = trim($_POST["date_de_delivrance"] ?? "");
    $id_declarant = (int) ($_POST["id_declarant"] ?? 0);
    $id_etablissement_sante = (int) ($_POST["id_etablissement_sante"] ?? 0);

    if (
        $date_de_delivrance !== "" &&
        $id_declarant > 0 &&
        $id_etablissement_sante > 0
    ) {

        // Vérifier le format de la date
        $date = DateTime::createFromFormat(
            '!Y-m-d',
            $date_de_delivrance
        );

        if (
            !$date ||
            $date->format("Y-m-d") !== $date_de_delivrance
        ) {

            $message = "La date de délivrance est invalide.";
            $type_message = "erreur";

        } else {

            // Vérifier que le déclarant existe
            // Pour un agent, vérifier également son association à son bureau

            if ($_SESSION["role"] === "administrateur") {

                $verification = $connexion->prepare(
                    "SELECT id_declarant
                     FROM declarant
                     WHERE id_declarant = ?"
                );

                $verification->bind_param("i", $id_declarant);

            } else {

                $verification = $connexion->prepare(
                    "SELECT d.id_declarant
                     FROM declarant d
                     INNER JOIN recevoir r
                        ON d.id_declarant = r.id_declarant
                     WHERE d.id_declarant = ?
                     AND r.id_bureau = ?"
                );

                $verification->bind_param(
                    "ii",
                    $id_declarant,
                    $id_bureau
                );
            }

            $verification->execute();

            $declarant_valide =
                $verification->get_result()->num_rows > 0;

            $verification->close();


            // Vérifier que l'établissement existe

            $verification = $connexion->prepare(
                "SELECT id_etablissement_sante
                 FROM etablissement_sante
                 WHERE id_etablissement_sante = ?"
            );

            $verification->bind_param(
                "i",
                $id_etablissement_sante
            );

            $verification->execute();

            $etablissement_valide =
                $verification->get_result()->num_rows > 0;

            $verification->close();


            if (!$declarant_valide) {

                $message = "Ce déclarant n'existe pas ou n'est pas associé à votre bureau.";
                $type_message = "erreur";

            } elseif (!$etablissement_valide) {

                $message = "L'établissement de santé sélectionné n'existe pas.";
                $type_message = "erreur";

            } else {

                // Enregistrer le certificat

                $sql = "INSERT INTO certificat_naissance
                        (date_de_delivrance, id_declarant, id_etablissement_sante)
                        VALUES (?, ?, ?)";

                $requete = $connexion->prepare($sql);

                $requete->bind_param(
                    "sii",
                    $date_de_delivrance,
                    $id_declarant,
                    $id_etablissement_sante
                );

                if ($requete->execute()) {

                    $message = "Certificat de naissance enregistré avec succès !";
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
// 2. RECUPERATION DES DECLARANTS
// ==================================================

if ($_SESSION["role"] === "administrateur") {

    $declarants = $connexion->query(
        "SELECT id_declarant, nom_declarant,
                prenom_declarant, lien_parente
         FROM declarant
         ORDER BY nom_declarant ASC"
    );

} else {

    $requete_declarants = $connexion->prepare(
        "SELECT DISTINCT d.id_declarant,
                d.nom_declarant,
                d.prenom_declarant,
                d.lien_parente
         FROM declarant d
         INNER JOIN recevoir r
            ON d.id_declarant = r.id_declarant
         WHERE r.id_bureau = ?
         ORDER BY d.nom_declarant ASC"
    );

    $requete_declarants->bind_param("i", $id_bureau);
    $requete_declarants->execute();

    $declarants = $requete_declarants->get_result();
}


// ==================================================
// 3. RECUPERATION DES ETABLISSEMENTS DE SANTE
// ==================================================

$etablissements = $connexion->query(
    "SELECT id_etablissement_sante, nom_etablissement
     FROM etablissement_sante
     ORDER BY nom_etablissement ASC"
);


// ==================================================
// 4. LISTE DES CERTIFICATS
// ==================================================

$sql_liste = "
    SELECT
        c.numero_certificat,
        c.date_de_delivrance,
        d.nom_declarant,
        d.prenom_declarant,
        d.lien_parente,
        e.nom_etablissement

    FROM certificat_naissance c

    INNER JOIN declarant d
        ON c.id_declarant = d.id_declarant

    INNER JOIN etablissement_sante e
        ON c.id_etablissement_sante = e.id_etablissement_sante
";

if ($_SESSION["role"] === "agent") {

    $sql_liste .= "
        WHERE EXISTS (
            SELECT 1
            FROM recevoir r
            WHERE r.id_declarant = c.id_declarant
            AND r.id_bureau = ?
        )
    ";
}

$sql_liste .= " ORDER BY c.numero_certificat DESC";


if ($_SESSION["role"] === "agent") {

    $requete_liste = $connexion->prepare($sql_liste);

    $requete_liste->bind_param("i", $id_bureau);

    $requete_liste->execute();

    $certificats = $requete_liste->get_result();

} else {

    $certificats = $connexion->query($sql_liste);

}

$nombre_certificats = $certificats->num_rows;

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Certificats de naissance</title>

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

    <h1>GESTION DES CERTIFICATS DE NAISSANCE</h1>

    <p>Enregistrement et consultation des certificats de naissance</p>

</header>

<main>

    <!-- FORMULAIRE -->

    <section class="carte">

        <h2>📄 Ajouter un certificat de naissance</h2>

        <?php if ($message !== ""): ?>

            <div class="message <?= htmlspecialchars($type_message) ?>">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="" class="formulaire">

            <div class="champ">

                <label>Déclarant :</label>

                <select name="id_declarant" required>

                    <option value="">-- Sélectionner un déclarant --</option>

                    <?php while ($d = $declarants->fetch_assoc()): ?>

                        <option value="<?= htmlspecialchars($d["id_declarant"]) ?>">

                            <?= htmlspecialchars(
                                $d["nom_declarant"] . " " .
                                $d["prenom_declarant"] . " - " .
                                $d["lien_parente"]
                            ) ?>

                        </option>

                    <?php endwhile; ?>

                </select>

            </div>


            <div class="champ">

                <label>Établissement de santé :</label>

                <select name="id_etablissement_sante" required>

                    <option value="">-- Sélectionner un établissement --</option>

                    <?php while ($e = $etablissements->fetch_assoc()): ?>

                        <option value="<?= htmlspecialchars($e["id_etablissement_sante"]) ?>">

                            <?= htmlspecialchars($e["nom_etablissement"]) ?>

                        </option>

                    <?php endwhile; ?>

                </select>

            </div>


            <div class="champ">

                <label>Date de délivrance du certificat :</label>

                <input
                    type="date"
                    name="date_de_delivrance"
                    required
                >

            </div>


            <div class="champ-complet">

                <button type="submit">
                    Enregistrer le certificat
                </button>

            </div>

        </form>

    </section>


    <!-- LISTE DES CERTIFICATS -->

    <section class="carte">

        <h2>📋 Liste des certificats de naissance</h2>

        <div class="statistique">
            <?= $nombre_certificats ?> certificat(s) enregistré(s)
        </div>

        <div class="tableau-conteneur">

            <table>

                <thead>

                    <tr>
                        <th>Numéro du certificat</th>
                        <th>Date de délivrance</th>
                        <th>Déclarant</th>
                        <th>Lien de parenté</th>
                        <th>Établissement de santé</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($nombre_certificats > 0): ?>

                        <?php while ($c = $certificats->fetch_assoc()): ?>

                            <tr>

                                <td class="identifiant">
                                    <?= htmlspecialchars($c["numero_certificat"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($c["date_de_delivrance"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $c["nom_declarant"] . " " .
                                        $c["prenom_declarant"]
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($c["lien_parente"]) ?>
                                </td>

                                <td>
                                    <span class="type">
                                        <?= htmlspecialchars($c["nom_etablissement"]) ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="vide">
                                Aucun certificat de naissance enregistré.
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