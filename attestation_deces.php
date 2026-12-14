<?php

require_once "droits.php";
require_once "connexion.php";

$id_bureau_session = obtenir_id_bureau();

$message = "";
$type_message = "";


// ==================================================
// 1. ENREGISTREMENT D'UNE ATTESTATION DE DECES
// ==================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $date_delivrance = trim($_POST["date_delivrance_attestation"] ?? "");
    $num_acte_deces = (int) ($_POST["num_acte_deces"] ?? 0);

    // L'administrateur choisit le bureau.
    // L'agent utilise automatiquement son propre bureau.

    if ($_SESSION["role"] === "agent") {

        $id_bureau = $id_bureau_session;

    } else {

        $id_bureau = (int) ($_POST["id_bureau"] ?? 0);
    }


    // Vérification de la date

    $date_valide = DateTime::createFromFormat("Y-m-d", $date_delivrance);

    if (
        $date_delivrance === "" ||
        !$date_valide ||
        $date_valide->format("Y-m-d") !== $date_delivrance ||
        $date_delivrance > date("Y-m-d") ||
        $id_bureau <= 0 ||
        $num_acte_deces <= 0
    ) {

        $message = "Veuillez remplir correctement tous les champs.";
        $type_message = "erreur";

    } else {

        // Vérifier que l'acte de décès existe
        // et qu'il appartient au bureau sélectionné.

        $verification = $connexion->prepare(
            "SELECT d.num_acte_deces
             FROM deces d
             INNER JOIN registre r
                ON d.id_registre = r.id_registre
             WHERE d.num_acte_deces = ?
             AND r.id_bureau = ?"
        );

        $verification->bind_param(
            "ii",
            $num_acte_deces,
            $id_bureau
        );

        $verification->execute();

        $resultat_acte = $verification->get_result();

        $acte_valide = $resultat_acte->num_rows > 0;

        $verification->close();


        // Vérifier que le bureau existe

        $verification = $connexion->prepare(
            "SELECT id_bureau
             FROM bureau_etat_civil
             WHERE id_bureau = ?"
        );

        $verification->bind_param("i", $id_bureau);
        $verification->execute();

        $resultat_bureau = $verification->get_result();

        $bureau_valide = $resultat_bureau->num_rows > 0;

        $verification->close();


        if (!$bureau_valide) {

            $message = "Le bureau sélectionné n'existe pas.";
            $type_message = "erreur";

        } elseif (!$acte_valide) {

            $message = "L'acte de décès sélectionné n'existe pas ou n'appartient pas à ce bureau.";
            $type_message = "erreur";

        } else {

            // Enregistrement de l'attestation

            $sql = "INSERT INTO attestation_deces
                    (date_delivrance_attestation, id_bureau, num_acte_deces)
                    VALUES (?, ?, ?)";

            $requete = $connexion->prepare($sql);

            $requete->bind_param(
                "sii",
                $date_delivrance,
                $id_bureau,
                $num_acte_deces
            );

            if ($requete->execute()) {

                $message = "Attestation de décès enregistrée avec succès !";
                $type_message = "succes";

            } else {

                $message = "Erreur lors de l'enregistrement de l'attestation.";
                $type_message = "erreur";
            }

            $requete->close();
        }
    }
}


// ==================================================
// 2. RECUPERATION DES BUREAUX
// ==================================================

if ($_SESSION["role"] === "agent") {

    $requete = $connexion->prepare(
        "SELECT id_bureau, num_commune, nom_ville
         FROM bureau_etat_civil
         WHERE id_bureau = ?"
    );

    $requete->bind_param("i", $id_bureau_session);
    $requete->execute();

    $bureaux = $requete->get_result();

} else {

    $bureaux = $connexion->query(
        "SELECT id_bureau, num_commune, nom_ville
         FROM bureau_etat_civil
         ORDER BY id_bureau"
    );
}


// ==================================================
// 3. RECUPERATION DES ACTES DE DECES
// ==================================================

if ($_SESSION["role"] === "agent") {

    $requete = $connexion->prepare(
        "SELECT
            d.num_acte_deces,
            d.date_deces,
            d.lieu_deces
         FROM deces d
         INNER JOIN registre r
            ON d.id_registre = r.id_registre
         WHERE r.id_bureau = ?
         ORDER BY d.num_acte_deces DESC"
    );

    $requete->bind_param("i", $id_bureau_session);
    $requete->execute();

    $actes = $requete->get_result();

} else {

    $actes = $connexion->query(
        "SELECT num_acte_deces, date_deces, lieu_deces
         FROM deces
         ORDER BY num_acte_deces DESC"
    );
}


// ==================================================
// 4. LISTE DES ATTESTATIONS ENREGISTREES
//    (+ RECHERCHE SECURISEE)
// ==================================================

// Récupération du terme de recherche (méthode GET)

$recherche = trim($_GET["recherche"] ?? "");

// Limiter la longueur pour éviter les abus

if (mb_strlen($recherche) > 100) {
    $recherche = mb_substr($recherche, 0, 100);
}


// Construction de la requête de base

$sql_liste = "
    SELECT
        a.num_attestation_deces,
        a.date_delivrance_attestation,
        a.id_bureau,
        a.num_acte_deces,
        b.num_commune,
        b.nom_ville,
        d.date_deces,
        d.lieu_deces
    FROM attestation_deces a

    INNER JOIN bureau_etat_civil b
        ON a.id_bureau = b.id_bureau

    INNER JOIN deces d
        ON a.num_acte_deces = d.num_acte_deces
";


// Conditions dynamiques (toujours paramétrées)

$conditions = [];
$parametres = [];
$types = "";


// Filtre par bureau pour les agents

if ($_SESSION["role"] === "agent") {

    $conditions[] = "a.id_bureau = ?";
    $parametres[] = $id_bureau_session;
    $types .= "i";
}


// Filtre de recherche (LIKE sécurisé avec paramètre)

if ($recherche !== "") {

    // Échapper les jokers LIKE pour que l'utilisateur ne puisse pas
    // utiliser % ou _ comme caractères génériques

    $recherche_echappee = str_replace(
        ["\\", "%", "_"],
        ["\\\\", "\\%", "\\_"],
        $recherche
    );

    $motif = "%" . $recherche_echappee . "%";

    $conditions[] = "(
        CAST(a.num_attestation_deces AS CHAR) LIKE ? ESCAPE '\\\\'
        OR CAST(a.num_acte_deces AS CHAR) LIKE ? ESCAPE '\\\\'
        OR b.nom_ville LIKE ? ESCAPE '\\\\'
        OR b.num_commune LIKE ? ESCAPE '\\\\'
        OR d.lieu_deces LIKE ? ESCAPE '\\\\'
        OR CAST(d.date_deces AS CHAR) LIKE ? ESCAPE '\\\\'
        OR CAST(a.date_delivrance_attestation AS CHAR) LIKE ? ESCAPE '\\\\'
    )";

    for ($i = 0; $i < 7; $i++) {

        $parametres[] = $motif;
        $types .= "s";

    }
}


// Assemblage final

if (!empty($conditions)) {

    $sql_liste .= " WHERE " . implode(" AND ", $conditions);

}

$sql_liste .= " ORDER BY a.num_attestation_deces DESC";


// Exécution (toujours via requête préparée)

$requete_liste = $connexion->prepare($sql_liste);

if (!empty($parametres)) {

    $requete_liste->bind_param($types, ...$parametres);

}

$requete_liste->execute();

$attestations = $requete_liste->get_result();


// ==================================================
// 5. NOMBRE D'ATTESTATIONS
// ==================================================

$nombre_attestations = $attestations
    ? $attestations->num_rows
    : 0;

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Attestations de décès</title>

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

        .bureau-agent {
            padding: 12px;
            background: #edf3fb;
            border: 1px solid #ccd5e1;
            border-radius: 7px;
            color: #173b70;
            font-weight: bold;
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

        /* --- BARRE DE RECHERCHE --- */

        .barre-recherche {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .barre-recherche input[type="search"] {
            flex: 1;
            min-width: 220px;
            padding: 12px;
            border: 1px solid #ccd5e1;
            border-radius: 7px;
            font-size: 14px;
            background: white;
        }

        .barre-recherche input[type="search"]:focus {
            outline: none;
            border-color: #2865b0;
            box-shadow: 0 0 0 3px rgba(40, 101, 176, 0.12);
        }

        .barre-recherche button {
            grid-column: auto;
            padding: 12px 20px;
            width: auto;
        }

        .barre-recherche .lien-reinit {
            display: inline-block;
            padding: 12px 18px;
            background: #f1f5fb;
            color: #173b70;
            border-radius: 7px;
            text-decoration: none;
            font-weight: bold;
        }

        .barre-recherche .lien-reinit:hover {
            background: #e3edf9;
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

            .barre-recherche button {
                grid-column: auto;
            }

        }

    </style>

</head>

<body>

<div class="conteneur">


    <div class="entete">

        <h1>Gestion des attestations de décès</h1>

        <p>
            Délivrance et consultation des attestations de décès.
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

        <div>Nombre d'attestations <?php echo $recherche !== "" ? "trouvées" : "enregistrées"; ?></div>

        <strong>
            <?php echo $nombre_attestations; ?>
        </strong>

    </div>


    <div class="carte">

        <h2>Enregistrer une attestation de décès</h2>

        <form method="POST" action="">


            <label for="date_delivrance_attestation">
                Date de délivrance :
            </label>

            <input
                type="date"
                name="date_delivrance_attestation"
                id="date_delivrance_attestation"
                max="<?php echo date('Y-m-d'); ?>"
                required
            >


            <?php if ($_SESSION["role"] === "administrateur") : ?>

                <label for="id_bureau">
                    Bureau d'état civil :
                </label>

                <select name="id_bureau" id="id_bureau" required>

                    <option value="">
                        -- Sélectionner un bureau --
                    </option>

                    <?php if ($bureaux) : ?>

                        <?php while ($b = $bureaux->fetch_assoc()) : ?>

                            <option value="<?php echo (int) $b["id_bureau"]; ?>">

                                <?php
                                echo htmlspecialchars(
                                    $b["num_commune"] . " - " .
                                    $b["nom_ville"]
                                );
                                ?>

                            </option>

                        <?php endwhile; ?>

                    <?php endif; ?>

                </select>

            <?php else : ?>

                <label>Bureau d'état civil :</label>

                <div class="bureau-agent">

                    <?php
                    $b = $bureaux->fetch_assoc();

                    if ($b) {
                        echo htmlspecialchars(
                            $b["num_commune"] . " - " .
                            $b["nom_ville"]
                        );
                    } else {
                        echo "Bureau non trouvé";
                    }
                    ?>

                </div>

            <?php endif; ?>


            <label for="num_acte_deces">
                Acte de décès :
            </label>

            <select
                name="num_acte_deces"
                id="num_acte_deces"
                required
            >

                <option value="">
                    -- Sélectionner un acte de décès --
                </option>

                <?php if ($actes) : ?>

                    <?php while ($d = $actes->fetch_assoc()) : ?>

                        <option value="<?php echo (int) $d["num_acte_deces"]; ?>">

                            <?php
                            echo "Acte numéro " .
                                 htmlspecialchars($d["num_acte_deces"]) .
                                 " - Date : " .
                                 htmlspecialchars($d["date_deces"]) .
                                 " - Lieu : " .
                                 htmlspecialchars($d["lieu_deces"]);
                            ?>

                        </option>

                    <?php endwhile; ?>

                <?php endif; ?>

            </select>


            <button type="submit">
                Enregistrer l'attestation
            </button>

        </form>

    </div>


    <div class="carte">

        <h2>Liste des attestations de décès enregistrées</h2>

        <!-- BARRE DE RECHERCHE (méthode GET, sécurisée côté serveur) -->

        <form method="GET" action="" class="barre-recherche">

            <input
                type="search"
                name="recherche"
                placeholder="Rechercher par n° attestation, n° acte, bureau, lieu, date..."
                value="<?php echo htmlspecialchars($recherche); ?>"
                aria-label="Recherche dans les attestations"
            >

            <button type="submit">
                🔍 Rechercher
            </button>

            <?php if ($recherche !== "") : ?>

                <a href="?" class="lien-reinit">
                    ✖ Réinitialiser
                </a>

            <?php endif; ?>

        </form>

        <div class="tableau">

            <table>

                <thead>

                    <tr>
                        <th>Numéro attestation</th>
                        <th>Date de délivrance</th>
                        <th>Bureau</th>
                        <th>Numéro acte de décès</th>
                        <th>Date du décès</th>
                        <th>Lieu du décès</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($attestations && $attestations->num_rows > 0) : ?>

                        <?php while ($a = $attestations->fetch_assoc()) : ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($a["num_attestation_deces"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($a["date_delivrance_attestation"]); ?>
                                </td>

                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        $a["num_commune"] . " - " .
                                        $a["nom_ville"]
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($a["num_acte_deces"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($a["date_deces"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($a["lieu_deces"]); ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else : ?>

                        <tr>

                            <td colspan="6">
                                <?php if ($recherche !== "") : ?>
                                    Aucune attestation ne correspond à votre recherche.
                                <?php else : ?>
                                    Aucune attestation de décès enregistrée.
                                <?php endif; ?>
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
