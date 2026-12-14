<?php

require_once "droits.php";
require_once "connexion.php";

$id_bureau = obtenir_id_bureau();

$message = "";
$type_message = "";


// ==================================================
// 1. ENREGISTREMENT D'UNE NAISSANCE
// ==================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nom_enfant = trim($_POST["nom_enfant"] ?? "");
    $prenom_enfant = trim($_POST["prenom_enfant"] ?? "");
    $date_naissance = trim($_POST["date_naissance"] ?? "");
    $ville_naissance = trim($_POST["ville_naissance"] ?? "");
    $pays_naissance = trim($_POST["pays_naissance"] ?? "");

    $nom_pere = trim($_POST["nom_pere"] ?? "");
    $prenom_pere = trim($_POST["prenom_pere"] ?? "");
    $nom_mere = trim($_POST["nom_mere"] ?? "");
    $prenom_mere = trim($_POST["prenom_mere"] ?? "");

    $prenom_grand_pere_paternel = trim($_POST["prenom_grand_pere_paternel"] ?? "");
    $prenom_grand_mere_paternelle = trim($_POST["prenom_grand_mere_paternelle"] ?? "");
    $prenom_grand_mere_maternelle = trim($_POST["prenom_grand_mere_maternelle"] ?? "");
    $prenom_grand_pere_maternel = trim($_POST["prenom_grand_pere_maternel"] ?? "");

    $id_registre = (int) ($_POST["id_registre"] ?? 0);
    $numero_certificat = (int) ($_POST["numero_certificat"] ?? 0);


    // Vérifier que tous les champs sont remplis

    if (
        $nom_enfant !== "" &&
        $prenom_enfant !== "" &&
        $date_naissance !== "" &&
        $ville_naissance !== "" &&
        $pays_naissance !== "" &&
        $nom_pere !== "" &&
        $prenom_pere !== "" &&
        $nom_mere !== "" &&
        $prenom_mere !== "" &&
        $prenom_grand_pere_paternel !== "" &&
        $prenom_grand_mere_paternelle !== "" &&
        $prenom_grand_mere_maternelle !== "" &&
        $prenom_grand_pere_maternel !== "" &&
        $id_registre > 0 &&
        $numero_certificat > 0
    ) {

        // Vérifier la date

        $date = DateTime::createFromFormat(
            '!Y-m-d',
            $date_naissance
        );

        if (
            !$date ||
            $date->format("Y-m-d") !== $date_naissance
        ) {

            $message = "La date de naissance est invalide.";
            $type_message = "erreur";

        } else {

            // Vérifier que le registre appartient au bureau de l'agent

            if ($_SESSION["role"] === "administrateur") {

                $verification = $connexion->prepare(
                    "SELECT id_registre
                     FROM registre
                     WHERE id_registre = ?"
                );

                $verification->bind_param("i", $id_registre);

            } else {

                $verification = $connexion->prepare(
                    "SELECT id_registre
                     FROM registre
                     WHERE id_registre = ?
                     AND id_bureau = ?"
                );

                $verification->bind_param(
                    "ii",
                    $id_registre,
                    $id_bureau
                );
            }

            $verification->execute();

            $registre_valide =
                $verification->get_result()->num_rows > 0;

            $verification->close();


            // Vérifier que le certificat est accessible au bureau

            if ($_SESSION["role"] === "administrateur") {

                $verification = $connexion->prepare(
                    "SELECT numero_certificat
                     FROM certificat_naissance
                     WHERE numero_certificat = ?"
                );

                $verification->bind_param(
                    "i",
                    $numero_certificat
                );

            } else {

                $verification = $connexion->prepare(
                    "SELECT c.numero_certificat
                     FROM certificat_naissance c
                     INNER JOIN recevoir r
                        ON c.id_declarant = r.id_declarant
                     WHERE c.numero_certificat = ?
                     AND r.id_bureau = ?"
                );

                $verification->bind_param(
                    "ii",
                    $numero_certificat,
                    $id_bureau
                );
            }

            $verification->execute();

            $certificat_valide =
                $verification->get_result()->num_rows > 0;

            $verification->close();


            if (!$registre_valide) {

                $message = "Le registre sélectionné n'existe pas ou n'appartient pas à votre bureau.";
                $type_message = "erreur";

            } elseif (!$certificat_valide) {

                $message = "Le certificat sélectionné n'existe pas ou n'est pas accessible à votre bureau.";
                $type_message = "erreur";

            } else {

                // Enregistrement dans la bonne table

                $sql = "INSERT INTO enregistrement_nouveau_ne (
                    nom_enfant,
                    prenom_enfant,
                    date_naissance,
                    ville_naissance,
                    pays_naissance,
                    nom_pere,
                    prenom_pere,
                    nom_mere,
                    prenom_mere,
                    prenom_grand_pere_paternel,
                    prenom_grand_mere_paternelle,
                    prenom_grand_mere_maternelle,
                    prenom_grand_pere_maternel,
                    id_registre,
                    numero_certificat
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

                $requete = $connexion->prepare($sql);

                $requete->bind_param(
                    "sssssssssssssii",
                    $nom_enfant,
                    $prenom_enfant,
                    $date_naissance,
                    $ville_naissance,
                    $pays_naissance,
                    $nom_pere,
                    $prenom_pere,
                    $nom_mere,
                    $prenom_mere,
                    $prenom_grand_pere_paternel,
                    $prenom_grand_mere_paternelle,
                    $prenom_grand_mere_maternelle,
                    $prenom_grand_pere_maternel,
                    $id_registre,
                    $numero_certificat
                );

                if ($requete->execute()) {

                    $message = "Naissance enregistrée avec succès !";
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
// 2. RECUPERATION DES REGISTRES
// ==================================================

if ($_SESSION["role"] === "administrateur") {

    $registres = $connexion->query(
        "SELECT id_registre, num_registre, annee
         FROM registre
         ORDER BY annee DESC, num_registre ASC"
    );

} else {

    $requete_registres = $connexion->prepare(
        "SELECT id_registre, num_registre, annee
         FROM registre
         WHERE id_bureau = ?
         ORDER BY annee DESC, num_registre ASC"
    );

    $requete_registres->bind_param("i", $id_bureau);
    $requete_registres->execute();

    $registres = $requete_registres->get_result();
}


// ==================================================
// 3. RECUPERATION DES CERTIFICATS
// ==================================================

if ($_SESSION["role"] === "administrateur") {

    $certificats = $connexion->query(
        "SELECT numero_certificat, date_de_delivrance
         FROM certificat_naissance
         ORDER BY numero_certificat DESC"
    );

} else {

    $requete_certificats = $connexion->prepare(
        "SELECT DISTINCT c.numero_certificat,
                c.date_de_delivrance
         FROM certificat_naissance c
         INNER JOIN recevoir r
            ON c.id_declarant = r.id_declarant
         WHERE r.id_bureau = ?
         ORDER BY c.numero_certificat DESC"
    );

    $requete_certificats->bind_param("i", $id_bureau);
    $requete_certificats->execute();

    $certificats = $requete_certificats->get_result();
}


// ==================================================
// 4. LISTE DES NAISSANCES
// ==================================================

$sql_liste = "
    SELECT
        n.*,
        r.num_registre,
        r.annee

    FROM enregistrement_nouveau_ne n

    INNER JOIN registre r
        ON n.id_registre = r.id_registre
";

if ($_SESSION["role"] === "agent") {

    $sql_liste .= " WHERE r.id_bureau = ? ";
}

$sql_liste .= " ORDER BY n.num_enregistrement DESC";


if ($_SESSION["role"] === "agent") {

    $requete_liste = $connexion->prepare($sql_liste);

    $requete_liste->bind_param("i", $id_bureau);

    $requete_liste->execute();

    $naissances = $requete_liste->get_result();

} else {

    $naissances = $connexion->query($sql_liste);

}

$nombre_naissances = $naissances->num_rows;

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Enregistrement des naissances</title>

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
            max-width: 1250px;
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

        .groupe {
            margin-bottom: 28px;
        }

        .groupe h3 {
            color: #2475c7;
            border-bottom: 1px solid #e1eaf4;
            padding-bottom: 10px;
            margin-bottom: 18px;
            font-size: 17px;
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
            padding: 14px 24px;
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
            min-width: 950px;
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

        .etiquette {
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

    <h1>ENREGISTREMENT DES NOUVEAU-NÉS</h1>

    <p>Gestion des informations relatives aux naissances</p>

</header>

<main>

    <!-- FORMULAIRE D'ENREGISTREMENT -->

    <section class="carte">

        <h2>📄 Enregistrer une naissance</h2>

        <?php if ($message !== ""): ?>

            <div class="message <?= htmlspecialchars($type_message) ?>">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>


        <form method="POST" action="">

            <!-- INFORMATIONS SUR L'ENFANT -->

            <div class="groupe">

                <h3>👶 Informations sur l'enfant</h3>

                <div class="formulaire">

                    <div class="champ">

                        <label>Nom de l'enfant :</label>

                        <input
                            type="text"
                            name="nom_enfant"
                            required
                        >

                    </div>

                    <div class="champ">

                        <label>Prénom de l'enfant :</label>

                        <input
                            type="text"
                            name="prenom_enfant"
                            required
                        >

                    </div>

                    <div class="champ">

                        <label>Date de naissance :</label>

                        <input
                            type="date"
                            name="date_naissance"
                            required
                        >

                    </div>

                    <div class="champ">

                        <label>Ville de naissance :</label>

                        <input
                            type="text"
                            name="ville_naissance"
                            required
                        >

                    </div>

                    <div class="champ">

                        <label>Pays de naissance :</label>

                        <input
                            type="text"
                            name="pays_naissance"
                            required
                        >

                    </div>

                </div>

            </div>


            <!-- INFORMATIONS SUR LES PARENTS -->

            <div class="groupe">

                <h3>👨‍👩‍👦 Informations sur les parents</h3>

                <div class="formulaire">

                    <div class="champ">

                        <label>Nom du père :</label>

                        <input
                            type="text"
                            name="nom_pere"
                            required
                        >

                    </div>

                    <div class="champ">

                        <label>Prénom du père :</label>

                        <input
                            type="text"
                            name="prenom_pere"
                            required
                        >

                    </div>

                    <div class="champ">

                        <label>Nom de la mère :</label>

                        <input
                            type="text"
                            name="nom_mere"
                            required
                        >

                    </div>

                    <div class="champ">

                        <label>Prénom de la mère :</label>

                        <input
                            type="text"
                            name="prenom_mere"
                            required
                        >

                    </div>

                </div>

            </div>


            <!-- INFORMATIONS SUR LES GRANDS-PARENTS -->

            <div class="groupe">

                <h3>👴 Informations sur les grands-parents</h3>

                <div class="formulaire">

                    <div class="champ">

                        <label>Prénom du grand-père paternel :</label>

                        <input
                            type="text"
                            name="prenom_grand_pere_paternel"
                            required
                        >

                    </div>

                    <div class="champ">

                        <label>Prénom de la grand-mère paternelle :</label>

                        <input
                            type="text"
                            name="prenom_grand_mere_paternelle"
                            required
                        >

                    </div>

                    <div class="champ">

                        <label>Prénom de la grand-mère maternelle :</label>

                        <input
                            type="text"
                            name="prenom_grand_mere_maternelle"
                            required
                        >

                    </div>

                    <div class="champ">

                        <label>Prénom du grand-père maternel :</label>

                        <input
                            type="text"
                            name="prenom_grand_pere_maternel"
                            required
                        >

                    </div>

                </div>

            </div>


            <!-- INFORMATIONS ADMINISTRATIVES -->

            <div class="groupe">

                <h3>📚 Informations administratives</h3>

                <div class="formulaire">

                    <div class="champ">

                        <label>Registre :</label>

                        <select name="id_registre" required>

                            <option value="">
                                -- Sélectionner un registre --
                            </option>

                            <?php while ($r = $registres->fetch_assoc()): ?>

                                <option value="<?= htmlspecialchars($r["id_registre"]) ?>">

                                    <?= "Registre N° " .
                                        htmlspecialchars($r["num_registre"]) .
                                        " - Année " .
                                        htmlspecialchars($r["annee"]) ?>

                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>


                    <div class="champ">

                        <label>Certificat de naissance :</label>

                        <select name="numero_certificat" required>

                            <option value="">
                                -- Sélectionner un certificat --
                            </option>

                            <?php while ($c = $certificats->fetch_assoc()): ?>

                                <option value="<?= htmlspecialchars($c["numero_certificat"]) ?>">

                                    <?= "Certificat N° " .
                                        htmlspecialchars($c["numero_certificat"]) .
                                        " - Délivré le " .
                                        htmlspecialchars($c["date_de_delivrance"]) ?>

                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>

                </div>

            </div>


            <button type="submit">
                Enregistrer la naissance
            </button>

        </form>

    </section>


    <!-- LISTE DES NAISSANCES -->

    <section class="carte">

        <h2>📋 Liste des naissances enregistrées</h2>

        <div class="statistique">
            <?= $nombre_naissances ?> naissance(s) enregistrée(s)
        </div>

        <div class="tableau-conteneur">

            <table>

                <thead>

                    <tr>
                        <th>Numéro d'enregistrement</th>
                        <th>Nom de l'enfant</th>
                        <th>Prénom de l'enfant</th>
                        <th>Date de naissance</th>
                        <th>Ville</th>
                        <th>Pays</th>
                        <th>Registre</th>
                        <th>Certificat</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($nombre_naissances > 0): ?>

                        <?php while ($n = $naissances->fetch_assoc()): ?>

                            <tr>

                                <td class="identifiant">
                                    <?= htmlspecialchars($n["num_enregistrement"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($n["nom_enfant"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($n["prenom_enfant"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($n["date_naissance"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($n["ville_naissance"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($n["pays_naissance"]) ?>
                                </td>

                                <td>
                                    <span class="etiquette">
                                        <?= "N° " .
                                            htmlspecialchars($n["num_registre"]) .
                                            " - " .
                                            htmlspecialchars($n["annee"]) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars($n["numero_certificat"]) ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="vide">
                                Aucune naissance enregistrée.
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