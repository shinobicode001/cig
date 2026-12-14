<?php
require_once "droits.php";
require_once "connexion.php";

// La gestion des communes est réservée à l'administrateur.
exiger_administrateur();

$message = "";
$type_message = "";

// ========================================
// 1. ENREGISTREMENT D'UNE commune
// ========================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nom_commune = trim($_POST["nom_commune"] ?? "");
    $id_departement = (int) ($_POST["id_departement"] ?? 0);

    if ($nom_commune === "" || $id_departement <= 0) {

        $message = "Veuillez remplir tous les champs.";
        $type_message = "erreur";

    } else {

        // Vérifier que le département existe.
        $verification_departement = $connexion->prepare(
            "SELECT id_departement
             FROM departement
             WHERE id_departement = ?"
        );

        $verification_departement->bind_param("i", $id_departement);
        $verification_departement->execute();

        $departement_existant = $verification_departement->get_result();

        if ($departement_existant->num_rows === 0) {

            $message = "Le département sélectionné n'existe pas.";
            $type_message = "erreur";

        } else {

            // Vérifier les doublons dans le même département.
            $verification = $connexion->prepare(
                "SELECT id_commune
                 FROM commune
                 WHERE nom_commune = ?
                 AND id_departement = ?"
            );

            $verification->bind_param("si", $nom_commune, $id_departement);
            $verification->execute();

            $commune_existante = $verification->get_result();

            if ($commune_existante->num_rows > 0) {

                $message = "Cette commune existe déjà dans ce département.";
                $type_message = "erreur";

            } else {

                // Enregistrer la commune.
                $requete = $connexion->prepare(
                    "INSERT INTO commune
                     (nom_commune, id_departement)
                     VALUES (?, ?)"
                );

                $requete->bind_param("si", $nom_commune, $id_departement);

                if ($requete->execute()) {

                    $message = "La commune a été enregistrée avec succès !";
                    $type_message = "succes";

                } else {

                    $message = "Erreur lors de l'enregistrement : " . $requete->error;
                    $type_message = "erreur";
                }

                $requete->close();
            }

            $verification->close();
        }

        $verification_departement->close();
    }
}

// ========================================
// 2. RECUPERATION DES DEPARTEMENTS
// ========================================

$departements = $connexion->query(
    "SELECT id_departement, nom_departement
     FROM departement
     ORDER BY nom_departement"
);

if (!$departements) {
    die("Erreur lors du chargement des départements : " . $connexion->error);
}

// ========================================
// 3. RECUPERATION DES COMMUNES
// ========================================

$resultat = $connexion->query(
    "SELECT
        c.id_commune,
        c.nom_commune,
        d.nom_departement
     FROM commune c
     INNER JOIN departement d
        ON c.id_departement = d.id_departement
     ORDER BY c.id_commune DESC"
);

if (!$resultat) {
    die("Erreur lors du chargement des communes : " . $connexion->error);
}

$nombre_communes = $resultat->num_rows;
$nombre_departements = $departements->num_rows;

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestion des communes</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f3f6fb;
            color: #263445;
        }

        header {
            background: linear-gradient(135deg, #174ea6, #2878d0);
            color: white;
            padding: 30px 20px;
        }

        .entete {
            max-width: 1100px;
            margin: auto;
        }

        header h1 {
            margin: 0 0 8px;
            font-size: 27px;
        }

        header p {
            margin: 0;
            opacity: 0.9;
        }

        main {
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 18px;
        }

        .carte {
            background: white;
            padding: 25px;
            margin-bottom: 25px;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .carte h2 {
            margin-top: 0;
            color: #174ea6;
            font-size: 21px;
        }

        .description {
            color: #718096;
            margin-bottom: 22px;
        }

        label {
            display: block;
            margin-bottom: 9px;
            font-weight: bold;
        }

        input[type="text"],
        select {
            width: 100%;
            max-width: 550px;
            padding: 13px;
            border: 1px solid #ccd6e3;
            border-radius: 8px;
            font-size: 15px;
            background: white;
            outline: none;
        }

        input[type="text"]:focus,
        select:focus {
            border-color: #2878d0;
            box-shadow: 0 0 0 3px rgba(40, 120, 208, 0.12);
        }

        .champ {
            margin-bottom: 20px;
        }

        button {
            margin-top: 5px;
            padding: 12px 22px;
            background: #2166bd;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #174ea6;
        }

        .message {
            padding: 13px;
            margin-bottom: 20px;
            border-radius: 8px;
        }

        .succes {
            background: #e5f7ed;
            color: #167442;
        }

        .erreur {
            background: #fdeaea;
            color: #b42318;
        }

        .statistique {
            display: inline-block;
            background: #eaf2ff;
            color: #174ea6;
            padding: 12px 18px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-weight: bold;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 500px;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e8edf4;
        }

        th {
            background: #f0f5fc;
            color: #174ea6;
        }

        tr:hover td {
            background: #f8faff;
        }

        .identifiant {
            font-weight: bold;
            color: #2878d0;
        }

        .departement {
            display: inline-block;
            background: #e8f7f4;
            color: #147d69;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
        }

        .vide {
            text-align: center;
            color: #718096;
            padding: 25px;
        }

        .retour {
            display: inline-block;
            margin: 5px 0 25px;
            color: #2166bd;
            text-decoration: none;
            font-weight: bold;
        }

        .retour:hover {
            text-decoration: underline;
        }

        .avertissement {
            padding: 13px;
            background: #fff6df;
            color: #8a6116;
            border-radius: 8px;
            margin-bottom: 18px;
        }

        @media (max-width: 600px) {
            header h1 {
                font-size: 22px;
            }

            .carte {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<header>
    <div class="entete">
        <h1>Gestion des communes</h1>
        <p>Enregistrement et consultation des communes par département</p>
    </div>
</header>

<main>

    <section class="carte">

        <h2>Ajouter une commune</h2>

        <p class="description">
            Enregistrez une commune et rattachez-la à son département.
        </p>

        <?php if ($message !== ""): ?>
            <div class="message <?= htmlspecialchars($type_message) ?>">
                <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <?php if ($nombre_departements > 0): ?>

            <form method="POST" action="">

                <div class="champ">
                    <label for="nom_commune">
                        Nom de la commune
                    </label>

                    <input
                        type="text"
                        id="nom_commune"
                        name="nom_commune"
                        placeholder="Exemple : Rufisque"
                        required
                    >
                </div>

                <div class="champ">
                    <label for="id_departement">
                        Département de rattachement
                    </label>

                    <select
                        name="id_departement"
                        id="id_departement"
                        required
                    >

                        <option value="">
                            Sélectionner un département
                        </option>

                        <?php while ($departement = $departements->fetch_assoc()): ?>

                            <option value="<?= (int) $departement["id_departement"] ?>">
                                <?= htmlspecialchars($departement["nom_departement"], ENT_QUOTES, "UTF-8") ?>
                            </option>

                        <?php endwhile; ?>

                    </select>
                </div>

                <button type="submit">
                    Enregistrer la commune
                </button>

            </form>

        <?php else: ?>

            <div class="avertissement">
                Aucun département n'est encore enregistré.
                Vous devez d'abord ajouter un département avant de créer une commune.
            </div>

        <?php endif; ?>

    </section>

    <section class="carte">

        <h2>Liste des communes</h2>

        <p class="description">
            Consultez les communes déjà enregistrées et leurs départements.
        </p>

        <div class="statistique">
            Nombre total de communes : <?= $nombre_communes ?>
        </div>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Identifiant</th>
                        <th>Commune</th>
                        <th>Département de rattachement</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($nombre_communes > 0): ?>

                        <?php while ($ligne = $resultat->fetch_assoc()): ?>

                            <tr>

                                <td class="identifiant">
                                    <?= htmlspecialchars($ligne["id_commune"], ENT_QUOTES, "UTF-8") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ligne["nom_commune"], ENT_QUOTES, "UTF-8") ?>
                                </td>

                                <td>
                                    <span class="departement">
                                        <?= htmlspecialchars($ligne["nom_departement"], ENT_QUOTES, "UTF-8") ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3" class="vide">
                                Aucune commune n'est encore enregistrée.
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