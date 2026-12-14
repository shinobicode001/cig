<?php

require_once "droits.php";
require_once "connexion.php";

exiger_administrateur();

$message = "";
$type_message = "";

// ==================================================
// 1. ENREGISTREMENT D'UN registre
// ==================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $num_registre = (int) ($_POST["num_registre"] ?? 0);
    $annee = (int) ($_POST["annee"] ?? 0);
    $id_bureau = (int) ($_POST["id_bureau"] ?? 0);
    $matricule_officier = trim($_POST["matricule_officier"] ?? "");

    if (
        $num_registre > 0 &&
        $annee >= 1900 &&
        $annee <= 2100 &&
        $id_bureau > 0 &&
        $matricule_officier !== ""
    ) {

        // Vérifier que le bureau existe
        $verification = $connexion->prepare(
            "SELECT id_bureau
             FROM bureau_etat_civil
             WHERE id_bureau = ?"
        );

        $verification->bind_param("i", $id_bureau);
        $verification->execute();

        $bureau_existe = $verification->get_result()->num_rows > 0;

        $verification->close();

        if (!$bureau_existe) {

            $message = "Le bureau sélectionné n'existe pas.";
            $type_message = "erreur";

        } else {

            // Vérifier que l'officier existe et appartient au bureau choisi
            $verification = $connexion->prepare(
                "SELECT matricule_officier
                 FROM officier_etat_civil
                 WHERE matricule_officier = ?
                 AND id_bureau = ?"
            );

            $verification->bind_param(
                "si",
                $matricule_officier,
                $id_bureau
            );

            $verification->execute();

            $officier_valide = $verification->get_result()->num_rows > 0;

            $verification->close();

            if (!$officier_valide) {

                $message = "L'officier sélectionné n'appartient pas au bureau choisi.";
                $type_message = "erreur";

            } else {

                // Vérifier si le registre existe déjà pour ce bureau et cette année
                $verification = $connexion->prepare(
                    "SELECT id_registre
                     FROM registre
                     WHERE num_registre = ?
                     AND annee = ?
                     AND id_bureau = ?"
                );

                $verification->bind_param(
                    "iii",
                    $num_registre,
                    $annee,
                    $id_bureau
                );

                $verification->execute();

                $registre_existe = $verification->get_result()->num_rows > 0;

                $verification->close();

                if ($registre_existe) {

                    $message = "Ce numéro de registre existe déjà pour ce bureau et cette année.";
                    $type_message = "erreur";

                } else {

                    // Enregistrer le registre
                    $sql = "INSERT INTO registre
                            (num_registre, annee, id_bureau, matricule_officier)
                            VALUES (?, ?, ?, ?)";

                    $requete = $connexion->prepare($sql);

                    $requete->bind_param(
                        "iiis",
                        $num_registre,
                        $annee,
                        $id_bureau,
                        $matricule_officier
                    );

                    if ($requete->execute()) {

                        $message = "Registre enregistré avec succès !";
                        $type_message = "succes";

                    } else {

                        $message = "Erreur lors de l'enregistrement : " . $requete->error;
                        $type_message = "erreur";

                    }

                    $requete->close();
                }
            }
        }

    } else {

        $message = "Veuillez remplir correctement tous les champs.";
        $type_message = "erreur";

    }
}

// ==================================================
// 2. RECUPERATION DES BUREAUX
// ==================================================

$bureaux = $connexion->query(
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
     ORDER BY b.id_bureau"
);

// ==================================================
// 3. RECUPERATION DES OFFICIERS ET DE LEURS BUREAUX
// ==================================================

$officiers = $connexion->query(
    "SELECT o.matricule_officier,
            o.nom,
            o.prenom,
            b.id_bureau,
            b.num_commune,
            b.nom_ville,
            c.nom_commune,
            d.nom_departement
     FROM officier_etat_civil o
     INNER JOIN bureau_etat_civil b
        ON o.id_bureau = b.id_bureau
     INNER JOIN commune c
        ON b.id_commune = c.id_commune
     INNER JOIN departement d
        ON c.id_departement = d.id_departement
     ORDER BY o.nom, o.prenom"
);

// ==================================================
// 4. RECUPERATION DES REGISTRES
// ==================================================

$resultat = $connexion->query(
    "SELECT r.id_registre,
            r.num_registre,
            r.annee,
            b.num_commune,
            b.nom_ville,
            c.nom_commune,
            d.nom_departement,
            o.matricule_officier,
            o.nom,
            o.prenom
     FROM registre r
     INNER JOIN bureau_etat_civil b
        ON r.id_bureau = b.id_bureau
     INNER JOIN commune c
        ON b.id_commune = c.id_commune
     INNER JOIN departement d
        ON c.id_departement = d.id_departement
     INNER JOIN officier_etat_civil o
        ON r.matricule_officier = o.matricule_officier
     ORDER BY r.id_registre DESC"
);

$nombre_registres = $resultat->num_rows;

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestion des registres</title>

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
            min-width: 1050px;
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
    <h1>GESTION DES REGISTRES D'ÉTAT CIVIL</h1>
    <p>Enregistrement et consultation des registres</p>
</header>

<main>

    <!-- FORMULAIRE D'AJOUT -->

    <section class="carte">

        <h2>📚 Ajouter un registre</h2>

        <?php if ($message !== ""): ?>

            <div class="message <?= htmlspecialchars($type_message) ?>">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>

        <?php if ($bureaux->num_rows > 0 && $officiers->num_rows > 0): ?>

            <form method="POST" action="" class="formulaire">

                <div class="champ">

                    <label>Numéro du registre</label>

                    <input
                        type="number"
                        name="num_registre"
                        placeholder="Exemple : 001"
                        min="1"
                        required
                    >

                </div>

                <div class="champ">

                    <label>Année</label>

                    <input
                        type="number"
                        name="annee"
                        placeholder="Exemple : 2025"
                        min="1900"
                        max="2100"
                        required
                    >

                </div>

                <div class="champ champ-complet">

                    <label>Choisir le bureau</label>

                    <select name="id_bureau" required>

                        <option value="">Sélectionner un bureau</option>

                        <?php while ($bureau = $bureaux->fetch_assoc()): ?>

                            <option value="<?= (int) $bureau["id_bureau"] ?>">

                                <?= htmlspecialchars($bureau["num_commune"]) ?>
                                —
                                <?= htmlspecialchars($bureau["nom_ville"]) ?>
                                —
                                <?= htmlspecialchars($bureau["nom_commune"]) ?>
                                (<?= htmlspecialchars($bureau["nom_departement"]) ?>)

                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>

                <div class="champ champ-complet">

                    <label>Choisir l'officier responsable</label>

                    <select name="matricule_officier" required>

                        <option value="">Sélectionner un officier</option>

                        <?php while ($officier = $officiers->fetch_assoc()): ?>

                            <option value="<?= htmlspecialchars($officier["matricule_officier"]) ?>">

                                <?= htmlspecialchars(
                                    $officier["nom"] . " " .
                                    $officier["prenom"] . " — " .
                                    $officier["matricule_officier"] . " — " .
                                    $officier["nom_ville"] . " (" .
                                    $officier["nom_commune"] . ", " .
                                    $officier["nom_departement"] . ")"
                                ) ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>

                <div class="champ-complet">

                    <button type="submit">
                        Enregistrer le registre
                    </button>

                </div>

            </form>

        <?php else: ?>

            <p class="vide">
                Vous devez d'abord enregistrer au moins un bureau et un officier
                avant de pouvoir créer un registre.
            </p>

        <?php endif; ?>

    </section>


    <!-- LISTE DES REGISTRES -->

    <section class="carte">

        <h2>📋 Liste des registres enregistrés</h2>

        <div class="statistique">
            <?= $nombre_registres ?> registre(s) enregistré(s)
        </div>

        <div class="tableau-conteneur">

            <table>

                <thead>

                    <tr>
                        <th>Identifiant</th>
                        <th>Numéro du registre</th>
                        <th>Année</th>
                        <th>Numéro de commune</th>
                        <th>Ville</th>
                        <th>Commune</th>
                        <th>Département</th>
                        <th>Officier responsable</th>
                        <th>Matricule</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($nombre_registres > 0): ?>

                        <?php while ($ligne = $resultat->fetch_assoc()): ?>

                            <tr>

                                <td class="identifiant">
                                    <?= htmlspecialchars($ligne["id_registre"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ligne["num_registre"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ligne["annee"]) ?>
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

                                <td>
                                    <?= htmlspecialchars($ligne["nom"] . " " . $ligne["prenom"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ligne["matricule_officier"]) ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="9" class="vide">
                                Aucun registre n'a encore été enregistré.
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