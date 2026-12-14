<?php

require_once "droits.php";
require_once "connexion.php";

$id_bureau_session = obtenir_id_bureau();

$message = "";
$type_message = "";


// ==================================================
// 1. ENREGISTREMENT D'UN EXTRAIT DE NAISSANCE
// ==================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $date_delivrance = trim($_POST["date_delivrance_extrait"] ?? "");
    $id_bureau = (int) ($_POST["id_bureau"] ?? 0);
    $num_enregistrement = (int) ($_POST["num_enregistrement"] ?? 0);

    if (
        $date_delivrance !== "" &&
        $id_bureau > 0 &&
        $num_enregistrement > 0
    ) {

        // Vérifier le format de la date

        $date = DateTime::createFromFormat(
            '!Y-m-d',
            $date_delivrance
        );

        if (
            !$date ||
            $date->format("Y-m-d") !== $date_delivrance
        ) {

            $message = "La date de délivrance est invalide.";
            $type_message = "erreur";

        } else {

            // Vérifier que le bureau existe et que l'agent y est associé

            if ($_SESSION["role"] === "administrateur") {

                $verification = $connexion->prepare(
                    "SELECT id_bureau
                     FROM bureau_etat_civil
                     WHERE id_bureau = ?"
                );

                $verification->bind_param("i", $id_bureau);

            } else {

                $verification = $connexion->prepare(
                    "SELECT id_bureau
                     FROM bureau_etat_civil
                     WHERE id_bureau = ?
                     AND id_bureau = ?"
                );

                $verification->bind_param(
                    "ii",
                    $id_bureau,
                    $id_bureau_session
                );
            }

            $verification->execute();

            $bureau_valide =
                $verification->get_result()->num_rows > 0;

            $verification->close();


            // Vérifier que la naissance appartient au bureau sélectionné

            if ($_SESSION["role"] === "administrateur") {

                $verification = $connexion->prepare(
                    "SELECT n.num_enregistrement
                     FROM enregistrement_nouveau_ne n
                     WHERE n.num_enregistrement = ?"
                );

                $verification->bind_param(
                    "i",
                    $num_enregistrement
                );

            } else {

                $verification = $connexion->prepare(
                    "SELECT n.num_enregistrement
                     FROM enregistrement_nouveau_ne n
                     INNER JOIN registre r
                        ON n.id_registre = r.id_registre
                     WHERE n.num_enregistrement = ?
                     AND r.id_bureau = ?"
                );

                $verification->bind_param(
                    "ii",
                    $num_enregistrement,
                    $id_bureau_session
                );
            }

            $verification->execute();

            $naissance_valide =
                $verification->get_result()->num_rows > 0;

            $verification->close();


            if (!$bureau_valide) {

                $message = "Le bureau sélectionné n'existe pas ou ne correspond pas à votre compte.";
                $type_message = "erreur";

            } elseif (!$naissance_valide) {

                $message = "La naissance sélectionnée n'existe pas ou n'appartient pas à votre bureau.";
                $type_message = "erreur";

            } else {

                // Enregistrer l'extrait

                $sql = "INSERT INTO extrait_naissance
                        (date_delivrance_extrait, id_bureau, num_enregistrement)
                        VALUES (?, ?, ?)";

                $requete = $connexion->prepare($sql);

                $requete->bind_param(
                    "sii",
                    $date_delivrance,
                    $id_bureau,
                    $num_enregistrement
                );

                if ($requete->execute()) {

                    $message = "Extrait de naissance enregistré avec succès !";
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
// 2. RECUPERATION DES BUREAUX
// ==================================================

if ($_SESSION["role"] === "administrateur") {

    $bureaux = $connexion->query(
        "SELECT id_bureau, num_commune, nom_ville
         FROM bureau_etat_civil
         ORDER BY id_bureau ASC"
    );

} else {

    $requete_bureaux = $connexion->prepare(
        "SELECT id_bureau, num_commune, nom_ville
         FROM bureau_etat_civil
         WHERE id_bureau = ?"
    );

    $requete_bureaux->bind_param("i", $id_bureau_session);
    $requete_bureaux->execute();

    $bureaux = $requete_bureaux->get_result();
}


// ==================================================
// 3. RECUPERATION DES NAISSANCES
// ==================================================

if ($_SESSION["role"] === "administrateur") {

    $naissances = $connexion->query(
        "SELECT n.num_enregistrement,
                n.nom_enfant,
                n.prenom_enfant,
                n.date_naissance,
                r.num_registre,
                r.annee
         FROM enregistrement_nouveau_ne n
         INNER JOIN registre r
            ON n.id_registre = r.id_registre
         ORDER BY n.num_enregistrement DESC"
    );

} else {

    $requete_naissances = $connexion->prepare(
        "SELECT n.num_enregistrement,
                n.nom_enfant,
                n.prenom_enfant,
                n.date_naissance,
                r.num_registre,
                r.annee
         FROM enregistrement_nouveau_ne n
         INNER JOIN registre r
            ON n.id_registre = r.id_registre
         WHERE r.id_bureau = ?
         ORDER BY n.num_enregistrement DESC"
    );

    $requete_naissances->bind_param("i", $id_bureau_session);
    $requete_naissances->execute();

    $naissances = $requete_naissances->get_result();
}


// ==================================================
// 4. LISTE DES EXTRAITS ENREGISTRES (+ RECHERCHE SECURISEE)
// ==================================================

// Récupération du terme de recherche (méthode GET)

$recherche = trim($_GET["recherche"] ?? "");


// Construction de la requête de base

$sql_extraits = "
    SELECT
        e.num_extrait_naissance,
        e.date_delivrance_extrait,
        e.num_enregistrement,
        b.num_commune,
        b.nom_ville,
        n.nom_enfant,
        n.prenom_enfant

    FROM extrait_naissance e

    INNER JOIN bureau_etat_civil b
        ON e.id_bureau = b.id_bureau

    INNER JOIN enregistrement_nouveau_ne n
        ON e.num_enregistrement = n.num_enregistrement
";


// Conditions dynamiques (toujours paramétrées)

$conditions = [];
$parametres = [];
$types = "";


// Filtre par bureau pour les agents

if ($_SESSION["role"] === "agent") {

    $conditions[] = "e.id_bureau = ?";
    $parametres[] = $id_bureau_session;
    $types .= "i";
}


// Filtre de recherche (LIKE sécurisé avec paramètre)

if ($recherche !== "") {

    $motif = "%" . $recherche . "%";

    $conditions[] = "(
        CAST(e.num_extrait_naissance AS CHAR) LIKE ?
        OR CAST(e.num_enregistrement AS CHAR) LIKE ?
        OR n.nom_enfant LIKE ?
        OR n.prenom_enfant LIKE ?
        OR b.nom_ville LIKE ?
        OR b.num_commune LIKE ?
        OR e.date_delivrance_extrait LIKE ?
    )";

    for ($i = 0; $i < 7; $i++) {

        $parametres[] = $motif;
        $types .= "s";

    }
}


// Assemblage final

if (!empty($conditions)) {

    $sql_extraits .= " WHERE " . implode(" AND ", $conditions);

}

$sql_extraits .= " ORDER BY e.num_extrait_naissance DESC";


// Exécution (toujours via requête préparée)

$requete_extraits = $connexion->prepare($sql_extraits);

if (!empty($parametres)) {

    $requete_extraits->bind_param($types, ...$parametres);

}

$requete_extraits->execute();

$extraits = $requete_extraits->get_result();

$nombre_extraits = $extraits->num_rows;

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestion des extraits de naissance</title>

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
            padding: 13px;
            border: 1px solid #d5dfeb;
            border-radius: 8px;
            font-size: 15px;
            background: white;
        }

        .barre-recherche input[type="search"]:focus {
            outline: none;
            border-color: #2475c7;
            box-shadow: 0 0 0 3px rgba(36, 117, 199, 0.12);
        }

        .barre-recherche .lien-reinit {
            display: inline-block;
            padding: 13px 18px;
            background: #f1f5fb;
            color: #1765ad;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
        }

        .barre-recherche .lien-reinit:hover {
            background: #e3edf9;
        }

        .tableau-conteneur {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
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

    <h1>GESTION DES EXTRAITS DE NAISSANCE</h1>

    <p>Délivrance et consultation des extraits de naissance</p>

</header>

<main>

    <!-- FORMULAIRE D'AJOUT -->

    <section class="carte">

        <h2>📄 Délivrer un extrait de naissance</h2>

        <?php if ($message !== ""): ?>

            <div class="message <?= htmlspecialchars($type_message) ?>">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="" class="formulaire">

            <div class="champ">

                <label>Date de délivrance de l'extrait :</label>

                <input
                    type="date"
                    name="date_delivrance_extrait"
                    required
                >

            </div>


            <div class="champ">

                <label>Bureau d'état civil :</label>

                <select name="id_bureau" required>

                    <option value="">
                        Choisir un bureau
                    </option>

                    <?php while ($b = $bureaux->fetch_assoc()): ?>

                        <option value="<?= htmlspecialchars($b["id_bureau"]) ?>">

                            <?= htmlspecialchars(
                                $b["num_commune"] . " - " . $b["nom_ville"]
                            ) ?>

                        </option>

                    <?php endwhile; ?>

                </select>

            </div>


            <div class="champ champ-complet">

                <label>Enregistrement de naissance :</label>

                <select name="num_enregistrement" required>

                    <option value="">
                        Choisir un enregistrement
                    </option>

                    <?php while ($n = $naissances->fetch_assoc()): ?>

                        <option value="<?= htmlspecialchars($n["num_enregistrement"]) ?>">

                            <?= "Acte numéro " .
                                htmlspecialchars($n["num_enregistrement"]) .
                                " - " .
                                htmlspecialchars(
                                    $n["nom_enfant"] . " " .
                                    $n["prenom_enfant"]
                                ) .
                                " - " .
                                htmlspecialchars($n["date_naissance"]) .
                                " - Registre N° " .
                                htmlspecialchars($n["num_registre"]) .
                                " (" .
                                htmlspecialchars($n["annee"]) .
                                ")" ?>

                        </option>

                    <?php endwhile; ?>

                </select>

            </div>


            <div class="champ-complet">

                <button type="submit">
                    Enregistrer l'extrait
                </button>

            </div>

        </form>

    </section>


    <!-- LISTE DES EXTRAITS -->

    <section class="carte">

        <h2>📋 Liste des extraits de naissance</h2>

        <!-- BARRE DE RECHERCHE (méthode GET, sécurisée côté serveur) -->

        <form method="GET" action="" class="barre-recherche">

            <input
                type="search"
                name="recherche"
                placeholder="Rechercher par n° extrait, n° acte, nom, prénom, bureau, date..."
                value="<?= htmlspecialchars($recherche) ?>"
                aria-label="Recherche dans les extraits"
            >

            <button type="submit">
                🔍 Rechercher
            </button>

            <?php if ($recherche !== ""): ?>

                <a href="?" class="lien-reinit">
                    ✖ Réinitialiser
                </a>

            <?php endif; ?>

        </form>

        <div class="statistique">
            <?= $nombre_extraits ?> extrait(s) <?= $recherche !== "" ? "trouvé(s)" : "enregistré(s)" ?>
        </div>

        <div class="tableau-conteneur">

            <table>

                <thead>

                    <tr>
                        <th>Numéro extrait</th>
                        <th>Date de délivrance</th>
                        <th>Bureau</th>
                        <th>Enregistrement</th>
                        <th>Nom de l'enfant</th>
                        <th>Prénom de l'enfant</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($nombre_extraits > 0): ?>

                        <?php while ($e = $extraits->fetch_assoc()): ?>

                            <tr>

                                <td class="identifiant">
                                    <?= htmlspecialchars($e["num_extrait_naissance"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($e["date_delivrance_extrait"]) ?>
                                </td>

                                <td>
                                    <span class="etiquette">
                                        <?= htmlspecialchars(
                                            $e["num_commune"] . " - " .
                                            $e["nom_ville"]
                                        ) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars($e["num_enregistrement"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($e["nom_enfant"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($e["prenom_enfant"]) ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="vide">
                                <?php if ($recherche !== ""): ?>
                                    Aucun extrait ne correspond à votre recherche.
                                <?php else: ?>
                                    Aucun extrait de naissance enregistré.
                                <?php endif; ?>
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
