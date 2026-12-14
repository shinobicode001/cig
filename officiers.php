<?php

require_once "droits.php";
require_once "connexion.php";

exiger_administrateur();

$message = "";
$type_message = "";

// ==================================================
// 1. ENREGISTREMENT D'UN OFFICIER
// ==================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $matricule_officier = trim($_POST["matricule_officier"] ?? "");
    $nom = trim($_POST["nom"] ?? "");
    $prenom = trim($_POST["prenom"] ?? "");
    $date_prise_service = $_POST["date_prise_service"] ?? "";
    $id_bureau = (int) ($_POST["id_bureau"] ?? 0);

    if (
        $matricule_officier !== "" &&
        $nom !== "" &&
        $prenom !== "" &&
        $date_prise_service !== "" &&
        $id_bureau > 0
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

            // Vérifier si le matricule est déjà utilisé
            $verification = $connexion->prepare(
                "SELECT matricule_officier
                 FROM officier_etat_civil
                 WHERE matricule_officier = ?"
            );

            $verification->bind_param("s", $matricule_officier);
            $verification->execute();

            $matricule_existe = $verification->get_result()->num_rows > 0;

            $verification->close();

            if ($matricule_existe) {

                $message = "Ce matricule est déjà attribué à un officier.";
                $type_message = "erreur";

            } else {

                // Enregistrer l'officier
                $sql = "INSERT INTO officier_etat_civil
                        (matricule_officier, nom, prenom,
                         date_prise_service, id_bureau)
                        VALUES (?, ?, ?, ?, ?)";

                $requete = $connexion->prepare($sql);

                $requete->bind_param(
                    "ssssi",
                    $matricule_officier,
                    $nom,
                    $prenom,
                    $date_prise_service,
                    $id_bureau
                );

                if ($requete->execute()) {

                    $message = "Officier enregistré avec succès !";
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
// 3. RECUPERATION DES OFFICIERS
// ==================================================

$resultat = $connexion->query(
    "SELECT o.matricule_officier,
            o.nom,
            o.prenom,
            o.date_prise_service,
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
     ORDER BY o.matricule_officier DESC"
);

$nombre_officiers = $resultat->num_rows;

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestion des officiers d'état civil</title>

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

        .matricule {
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
    <h1>GESTION DES OFFICIERS D'ÉTAT CIVIL</h1>
    <p>Enregistrement et consultation des officiers</p>
</header>

<main>

    <!-- FORMULAIRE D'AJOUT -->

    <section class="carte">

        <h2>👨‍💼 Ajouter un officier d'état civil</h2>

        <?php if ($message !== ""): ?>

            <div class="message <?= htmlspecialchars($type_message) ?>">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>

        <?php if ($bureaux->num_rows > 0): ?>

            <form method="POST" action="" class="formulaire">

                <div class="champ">

                    <label>Matricule de l'officier</label>

                    <input
                        type="text"
                        name="matricule_officier"
                        placeholder="Exemple : OFF-001"
                        required
                    >

                </div>

                <div class="champ">

                    <label>Nom</label>

                    <input
                        type="text"
                        name="nom"
                        placeholder="Nom de l'officier"
                        required
                    >

                </div>

                <div class="champ">

                    <label>Prénom</label>

                    <input
                        type="text"
                        name="prenom"
                        placeholder="Prénom de l'officier"
                        required
                    >

                </div>

                <div class="champ">

                    <label>Date de prise de service</label>

                    <input
                        type="date"
                        name="date_prise_service"
                        required
                    >

                </div>

                <div class="champ champ-complet">

                    <label>Choisir le bureau d'affectation</label>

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

                <div class="champ-complet">

                    <button type="submit">
                        Enregistrer l'officier
                    </button>

                </div>

            </form>

        <?php else: ?>

            <p class="vide">
                Aucun bureau n'est disponible. Veuillez d'abord enregistrer un bureau d'état civil.
            </p>

        <?php endif; ?>

    </section>


    <!-- LISTE DES OFFICIERS -->

    <section class="carte">

        <h2>📋 Liste des officiers enregistrés</h2>

        <div class="statistique">
            <?= $nombre_officiers ?> officier(s) enregistré(s)
        </div>

        <div class="tableau-conteneur">

            <table>

                <thead>

                    <tr>
                        <th>Matricule</th>
                        <th>Nom</th>
                        <th>Prénom</th>
                        <th>Date de prise de service</th>
                        <th>Numéro de commune</th>
                        <th>Ville du bureau</th>
                        <th>Commune</th>
                        <th>Département</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($nombre_officiers > 0): ?>

                        <?php while ($ligne = $resultat->fetch_assoc()): ?>

                            <tr>

                                <td class="matricule">
                                    <?= htmlspecialchars($ligne["matricule_officier"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ligne["nom"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ligne["prenom"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ligne["date_prise_service"]) ?>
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
                            <td colspan="8" class="vide">
                                Aucun officier n'a encore été enregistré.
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