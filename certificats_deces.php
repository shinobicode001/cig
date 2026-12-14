<?php

require_once "droits.php";
require_once "connexion.php";

$id_bureau_session = obtenir_id_bureau();
$message = "";
$type_message = "";

// ==================================================
// 1. ENREGISTREMENT D'UN CERTIFICAT DE deces
// ==================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $date_de_delivrance = trim($_POST["date_de_delivrance"] ?? "");
    $nom_medecin = trim($_POST["nom_medecin"] ?? "");
    $id_declarant = (int) ($_POST["id_declarant"] ?? 0);
    $id_etablissement_sante = (int) ($_POST["id_etablissement_sante"] ?? 0);

    // Vérification de la date
    $date_valide = DateTime::createFromFormat("Y-m-d", $date_de_delivrance);

    if (
        $date_de_delivrance === "" ||
        !$date_valide ||
        $date_valide->format("Y-m-d") !== $date_de_delivrance ||
        $nom_medecin === "" ||
        $id_declarant <= 0 ||
        $id_etablissement_sante <= 0
    ) {

        $message = "Veuillez remplir correctement tous les champs.";
        $type_message = "erreur";

    } else {

        // Vérifier que le déclarant existe
        // et qu'il appartient au bureau de l'agent si nécessaire

        if ($_SESSION["role"] === "agent") {

            $verification = $connexion->prepare(
                "SELECT id_declarant
                 FROM recevoir
                 WHERE id_declarant = ?
                 AND id_bureau = ?"
            );

            $verification->bind_param(
                "ii",
                $id_declarant,
                $id_bureau_session
            );

        } else {

            $verification = $connexion->prepare(
                "SELECT id_declarant
                 FROM declarant
                 WHERE id_declarant = ?"
            );

            $verification->bind_param("i", $id_declarant);
        }

        $verification->execute();
        $resultat_declarant = $verification->get_result();

        $declarant_valide = $resultat_declarant->num_rows > 0;

        $verification->close();

        // Vérifier que l'établissement de santé existe

        $verification = $connexion->prepare(
            "SELECT id_etablissement_sante
             FROM etablissement_sante
             WHERE id_etablissement_sante = ?"
        );

        $verification->bind_param("i", $id_etablissement_sante);
        $verification->execute();

        $resultat_etablissement = $verification->get_result();

        $etablissement_valide = $resultat_etablissement->num_rows > 0;

        $verification->close();

        if (!$declarant_valide) {

            $message = "Ce déclarant n'existe pas ou n'est pas associé à votre bureau.";
            $type_message = "erreur";

        } elseif (!$etablissement_valide) {

            $message = "L'établissement de santé sélectionné n'existe pas.";
            $type_message = "erreur";

        } else {

            // Enregistrement du certificat

            $sql = "INSERT INTO certificat_deces
                    (date_de_delivrance, nom_medecin,
                     id_declarant, id_etablissement_sante)
                    VALUES (?, ?, ?, ?)";

            $requete = $connexion->prepare($sql);

            $requete->bind_param(
                "ssii",
                $date_de_delivrance,
                $nom_medecin,
                $id_declarant,
                $id_etablissement_sante
            );

            if ($requete->execute()) {

                $message = "Certificat de décès enregistré avec succès !";
                $type_message = "succes";

            } else {

                $message = "Erreur lors de l'enregistrement du certificat.";
                $type_message = "erreur";
            }

            $requete->close();
        }
    }
}


// ==================================================
// 2. RECUPERATION DES DECLARANTS
// ==================================================

if ($_SESSION["role"] === "agent") {

    $requete = $connexion->prepare(
        "SELECT DISTINCT
                d.id_declarant,
                d.nom_declarant,
                d.prenom_declarant,
                d.lien_parente
         FROM declarant d
         INNER JOIN recevoir r
            ON d.id_declarant = r.id_declarant
         WHERE r.id_bureau = ?
         ORDER BY d.nom_declarant ASC"
    );

    $requete->bind_param("i", $id_bureau_session);
    $requete->execute();

    $declarants = $requete->get_result();

} else {

    $declarants = $connexion->query(
        "SELECT id_declarant,
                nom_declarant,
                prenom_declarant,
                lien_parente
         FROM declarant
         ORDER BY nom_declarant ASC"
    );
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
// 4. LISTE DES CERTIFICATS DE deces
// ==================================================

$sql_liste = "
    SELECT
        c.num_certificat,
        c.date_de_delivrance,
        c.nom_medecin,
        d.nom_declarant,
        d.prenom_declarant,
        d.lien_parente,
        e.nom_etablissement
    FROM certificat_deces c

    INNER JOIN declarant d
        ON c.id_declarant = d.id_declarant

    INNER JOIN etablissement_sante e
        ON c.id_etablissement_sante = e.id_etablissement_sante
";

if ($_SESSION["role"] === "agent") {

    $sql_liste .= "
        INNER JOIN recevoir r
            ON d.id_declarant = r.id_declarant
        WHERE r.id_bureau = ?
    ";
}

$sql_liste .= " ORDER BY c.num_certificat DESC";

if ($_SESSION["role"] === "agent") {

    $requete_liste = $connexion->prepare($sql_liste);
    $requete_liste->bind_param("i", $id_bureau_session);
    $requete_liste->execute();

    $certificats = $requete_liste->get_result();

} else {

    $certificats = $connexion->query($sql_liste);
}


// ==================================================
// 5. NOMBRE DE CERTIFICATS
// ==================================================

$nombre_certificats = $certificats ? $certificats->num_rows : 0;

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Certificats de décès</title>

    <link rel="stylesheet" href="style.css">

    <style>
        body {
            background: #f3f6fb;
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 25px;
            color: #263445;
        }

        .conteneur {
            max-width: 1150px;
            margin: auto;
        }

        .entete {
            background: #ffffff;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }

        h1 {
            color: #173b70;
            margin-top: 0;
        }

        h2 {
            color: #173b70;
            margin-top: 0;
        }

        .retour {
            display: inline-block;
            text-decoration: none;
            background: #173b70;
            color: white;
            padding: 10px 16px;
            border-radius: 7px;
            margin-top: 10px;
        }

        .carte {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }

        .statistique {
            background: #fff0e8;
            border-left: 5px solid #ed8b43;
            padding: 18px;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        .statistique strong {
            font-size: 25px;
            color: #c56b25;
        }

        form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        label {
            font-weight: bold;
            color: #34445a;
            margin-bottom: -8px;
        }

        input, select {
            width: 100%;
            box-sizing: border-box;
            padding: 12px;
            border: 1px solid #ccd5e1;
            border-radius: 7px;
            background: white;
            font-size: 14px;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #2865b0;
        }

        button {
            grid-column: 1 / -1;
            padding: 13px;
            background: #173b70;
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #245493;
        }

        .message {
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .succes {
            background: #e5f7ec;
            color: #176b37;
        }

        .erreur {
            background: #fdeaea;
            color: #a12626;
        }

        .tableau {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }

        th {
            background: #173b70;
            color: white;
        }

        tr:hover td {
            background: #f5f8fc;
        }

        @media (max-width: 650px) {
            body {
                padding: 12px;
            }

            form {
                grid-template-columns: 1fr;
            }

            button {
                grid-column: 1;
            }
        }
    </style>
</head>

<body>

<div class="conteneur">

    <div class="entete">

        <h1>Gestion des certificats de décès</h1>

        <p>
            Enregistrement et consultation des certificats de décès.
        </p>

        <a href="tableau_bord.php" class="retour">
            ← Retour au tableau de bord
        </a>

    </div>


    <?php if ($message !== "") : ?>

        <div class="message <?php echo htmlspecialchars($type_message); ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>


    <div class="statistique">

        <div>Nombre de certificats de décès</div>

        <strong>
            <?php echo $nombre_certificats; ?>
        </strong>

    </div>


    <div class="carte">

        <h2>Enregistrer un certificat de décès</h2>

        <form method="POST" action="">

            <label for="id_declarant">Déclarant :</label>

            <select name="id_declarant" id="id_declarant" required>

                <option value="">-- Sélectionner un déclarant --</option>

                <?php if ($declarants) : ?>

                    <?php while ($d = $declarants->fetch_assoc()) : ?>

                        <option value="<?php echo (int) $d["id_declarant"]; ?>">

                            <?php
                            echo htmlspecialchars(
                                $d["nom_declarant"] . " " .
                                $d["prenom_declarant"] . " - " .
                                $d["lien_parente"]
                            );
                            ?>

                        </option>

                    <?php endwhile; ?>

                <?php endif; ?>

            </select>


            <label for="id_etablissement_sante">Établissement de santé :</label>

            <select
                name="id_etablissement_sante"
                id="id_etablissement_sante"
                required
            >

                <option value="">-- Sélectionner un établissement --</option>

                <?php if ($etablissements) : ?>

                    <?php while ($e = $etablissements->fetch_assoc()) : ?>

                        <option value="<?php echo (int) $e["id_etablissement_sante"]; ?>">

                            <?php echo htmlspecialchars($e["nom_etablissement"]); ?>

                        </option>

                    <?php endwhile; ?>

                <?php endif; ?>

            </select>


            <label for="nom_medecin">Nom du médecin :</label>

            <input
                type="text"
                name="nom_medecin"
                id="nom_medecin"
                placeholder="Nom du médecin"
                required
            >


            <label for="date_de_delivrance">Date de délivrance :</label>

            <input
                type="date"
                name="date_de_delivrance"
                id="date_de_delivrance"
                required
            >


            <button type="submit">
                Enregistrer le certificat
            </button>

        </form>

    </div>


    <div class="carte">

        <h2>Liste des certificats de décès enregistrés</h2>

        <div class="tableau">

            <table>

                <thead>

                    <tr>
                        <th>Numéro</th>
                        <th>Date de délivrance</th>
                        <th>Médecin</th>
                        <th>Déclarant</th>
                        <th>Lien de parenté</th>
                        <th>Établissement de santé</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($certificats && $certificats->num_rows > 0) : ?>

                        <?php while ($c = $certificats->fetch_assoc()) : ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($c["num_certificat"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($c["date_de_delivrance"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($c["nom_medecin"]); ?>
                                </td>

                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        $c["nom_declarant"] . " " .
                                        $c["prenom_declarant"]
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($c["lien_parente"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($c["nom_etablissement"]); ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else : ?>

                        <tr>
                            <td colspan="6">
                                Aucun certificat de décès enregistré.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>