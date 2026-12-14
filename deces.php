<?php

require_once "droits.php";
require_once "connexion.php";

$id_bureau_session = obtenir_id_bureau();

$message = "";
$type_message = "";


// ==================================================
// 1. ENREGISTREMENT D'UN ACTE DE deces
// ==================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $date_deces = trim($_POST["date_deces"] ?? "");
    $lieu_deces = trim($_POST["lieu_deces"] ?? "");
    $id_registre = (int) ($_POST["id_registre"] ?? 0);
    $num_certificat = (int) ($_POST["num_certificat"] ?? 0);

    // Vérification de la date

    $date_valide = DateTime::createFromFormat("Y-m-d", $date_deces);

    if (
        $date_deces === "" ||
        !$date_valide ||
        $date_valide->format("Y-m-d") !== $date_deces ||
        $date_deces > date("Y-m-d") ||
        $lieu_deces === "" ||
        $id_registre <= 0 ||
        $num_certificat <= 0
    ) {

        $message = "Veuillez remplir correctement tous les champs. La date du décès ne peut pas être dans le futur.";
        $type_message = "erreur";

    } else {

        // Vérifier que le registre existe
        // et qu'il appartient au bureau de l'agent si nécessaire

        if ($_SESSION["role"] === "agent") {

            $verification = $connexion->prepare(
                "SELECT id_registre
                 FROM registre
                 WHERE id_registre = ?
                 AND id_bureau = ?"
            );

            $verification->bind_param(
                "ii",
                $id_registre,
                $id_bureau_session
            );

        } else {

            $verification = $connexion->prepare(
                "SELECT id_registre
                 FROM registre
                 WHERE id_registre = ?"
            );

            $verification->bind_param("i", $id_registre);
        }

        $verification->execute();
        $resultat_registre = $verification->get_result();

        $registre_valide = $resultat_registre->num_rows > 0;

        $verification->close();


        // Vérifier que le certificat existe
        // et qu'il est associé au bureau de l'agent

        if ($_SESSION["role"] === "agent") {

            $verification = $connexion->prepare(
                "SELECT c.num_certificat
                 FROM certificat_deces c
                 INNER JOIN recevoir r
                    ON c.id_declarant = r.id_declarant
                 WHERE c.num_certificat = ?
                 AND r.id_bureau = ?"
            );

            $verification->bind_param(
                "ii",
                $num_certificat,
                $id_bureau_session
            );

        } else {

            $verification = $connexion->prepare(
                "SELECT num_certificat
                 FROM certificat_deces
                 WHERE num_certificat = ?"
            );

            $verification->bind_param("i", $num_certificat);
        }

        $verification->execute();
        $resultat_certificat = $verification->get_result();

        $certificat_valide = $resultat_certificat->num_rows > 0;

        $verification->close();


        // Vérifier que le certificat n'a pas déjà été utilisé

        $verification = $connexion->prepare(
            "SELECT num_acte_deces
             FROM deces
             WHERE num_certificat = ?"
        );

        $verification->bind_param("i", $num_certificat);
        $verification->execute();

        $resultat_utilisation = $verification->get_result();

        $certificat_deja_utilise = $resultat_utilisation->num_rows > 0;

        $verification->close();


        // Vérification finale avant insertion

        if (!$registre_valide) {

            $message = "Le registre sélectionné n'existe pas ou n'appartient pas à votre bureau.";
            $type_message = "erreur";

        } elseif (!$certificat_valide) {

            $message = "Le certificat de décès sélectionné n'existe pas ou n'est pas associé à votre bureau.";
            $type_message = "erreur";

        } elseif ($certificat_deja_utilise) {

            $message = "Ce certificat de décès a déjà été utilisé pour un acte de décès.";
            $type_message = "erreur";

        } else {

            // Enregistrement de l'acte de décès

            $sql = "INSERT INTO deces
                    (date_deces, lieu_deces, id_registre, num_certificat)
                    VALUES (?, ?, ?, ?)";

            $requete = $connexion->prepare($sql);

            $requete->bind_param(
                "ssii",
                $date_deces,
                $lieu_deces,
                $id_registre,
                $num_certificat
            );

            if ($requete->execute()) {

                $message = "Acte de décès enregistré avec succès !";
                $type_message = "succes";

            } else {

                $message = "Erreur lors de l'enregistrement de l'acte de décès.";
                $type_message = "erreur";
            }

            $requete->close();
        }
    }
}


// ==================================================
// 2. RECUPERATION DES REGISTRES
// ==================================================

if ($_SESSION["role"] === "agent") {

    $requete = $connexion->prepare(
        "SELECT id_registre, num_registre, annee
         FROM registre
         WHERE id_bureau = ?
         ORDER BY annee DESC, num_registre ASC"
    );

    $requete->bind_param("i", $id_bureau_session);
    $requete->execute();

    $registres = $requete->get_result();

} else {

    $registres = $connexion->query(
        "SELECT id_registre, num_registre, annee
         FROM registre
         ORDER BY annee DESC, num_registre ASC"
    );
}


// ==================================================
// 3. RECUPERATION DES CERTIFICATS DE deces
// ==================================================

if ($_SESSION["role"] === "agent") {

    $requete = $connexion->prepare(
        "SELECT DISTINCT
                c.num_certificat,
                c.date_de_delivrance,
                c.nom_medecin
         FROM certificat_deces c
         INNER JOIN recevoir r
            ON c.id_declarant = r.id_declarant
         WHERE r.id_bureau = ?
         ORDER BY c.num_certificat DESC"
    );

    $requete->bind_param("i", $id_bureau_session);
    $requete->execute();

    $certificats = $requete->get_result();

} else {

    $certificats = $connexion->query(
        "SELECT num_certificat,
                date_de_delivrance,
                nom_medecin
         FROM certificat_deces
         ORDER BY num_certificat DESC"
    );
}


// ==================================================
// 4. LISTE DES ACTES DE deces
// ==================================================

$sql_actes = "
    SELECT
        d.num_acte_deces,
        d.date_deces,
        d.lieu_deces,
        r.num_registre,
        r.annee,
        c.num_certificat,
        c.nom_medecin
    FROM deces d

    INNER JOIN registre r
        ON d.id_registre = r.id_registre

    INNER JOIN certificat_deces c
        ON d.num_certificat = c.num_certificat
";

if ($_SESSION["role"] === "agent") {

    $sql_actes .= "
        WHERE r.id_bureau = ?
    ";
}

$sql_actes .= " ORDER BY d.num_acte_deces DESC";


if ($_SESSION["role"] === "agent") {

    $requete_actes = $connexion->prepare($sql_actes);

    $requete_actes->bind_param("i", $id_bureau_session);
    $requete_actes->execute();

    $actes = $requete_actes->get_result();

} else {

    $actes = $connexion->query($sql_actes);
}


// ==================================================
// 5. NOMBRE D'ACTES DE deces
// ==================================================

$nombre_actes = $actes ? $actes->num_rows : 0;

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Enregistrement des décès</title>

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
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }

        h1, h2 {
            color: #173b70;
        }

        h1 {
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
            min-width: 700px;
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

        <h1>Enregistrement des décès</h1>

        <p>
            Enregistrement et consultation des actes de décès.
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

        <div>Nombre d'actes de décès enregistrés</div>

        <strong>
            <?php echo $nombre_actes; ?>
        </strong>

    </div>


    <div class="carte">

        <h2>Enregistrer un nouvel acte de décès</h2>

        <form method="POST" action="">


            <label for="date_deces">
                Date du décès :
            </label>

            <input
                type="date"
                name="date_deces"
                id="date_deces"
                max="<?php echo date('Y-m-d'); ?>"
                required
            >


            <label for="lieu_deces">
                Lieu du décès :
            </label>

            <input
                type="text"
                name="lieu_deces"
                id="lieu_deces"
                placeholder="Lieu du décès"
                required
            >


            <label for="id_registre">
                Registre :
            </label>

            <select name="id_registre" id="id_registre" required>

                <option value="">
                    -- Sélectionner un registre --
                </option>

                <?php if ($registres) : ?>

                    <?php while ($r = $registres->fetch_assoc()) : ?>

                        <option value="<?php echo (int) $r["id_registre"]; ?>">

                            <?php
                            echo "Registre " .
                                 htmlspecialchars($r["num_registre"]) .
                                 " - Année " .
                                 htmlspecialchars($r["annee"]);
                            ?>

                        </option>

                    <?php endwhile; ?>

                <?php endif; ?>

            </select>


            <label for="num_certificat">
                Certificat de décès :
            </label>

            <select name="num_certificat" id="num_certificat" required>

                <option value="">
                    -- Sélectionner un certificat --
                </option>

                <?php if ($certificats) : ?>

                    <?php while ($c = $certificats->fetch_assoc()) : ?>

                        <option value="<?php echo (int) $c["num_certificat"]; ?>">

                            <?php
                            echo "Certificat numéro " .
                                 htmlspecialchars($c["num_certificat"]) .
                                 " - Médecin : " .
                                 htmlspecialchars($c["nom_medecin"]);
                            ?>

                        </option>

                    <?php endwhile; ?>

                <?php endif; ?>

            </select>


            <button type="submit">
                Enregistrer l'acte de décès
            </button>

        </form>

    </div>


    <div class="carte">

        <h2>Liste des actes de décès enregistrés</h2>

        <div class="tableau">

            <table>

                <thead>

                    <tr>
                        <th>Numéro de l'acte</th>
                        <th>Date du décès</th>
                        <th>Lieu du décès</th>
                        <th>Registre</th>
                        <th>Année</th>
                        <th>Certificat</th>
                        <th>Médecin</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($actes && $actes->num_rows > 0) : ?>

                        <?php while ($a = $actes->fetch_assoc()) : ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($a["num_acte_deces"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($a["date_deces"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($a["lieu_deces"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($a["num_registre"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($a["annee"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($a["num_certificat"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($a["nom_medecin"]); ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else : ?>

                        <tr>

                            <td colspan="7">
                                Aucun acte de décès enregistré.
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