<?php

require_once "droits.php";
require_once "connexion.php";

exiger_administrateur();

$message = "";
$type_message = "";

function h($valeur) {
    return htmlspecialchars((string) $valeur, ENT_QUOTES, "UTF-8");
}

// ==================================================
// 1. CREATION D'UN COMPTE OFFICIER
// ==================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $matricule = trim($_POST["matricule_officier"] ?? "");
    $nom_utilisateur = trim($_POST["nom_utilisateur"] ?? "");
    $mot_de_passe = $_POST["mot_de_passe"] ?? "";
    $confirmation = $_POST["confirmation"] ?? "";

    if (
        $matricule === "" ||
        $nom_utilisateur === "" ||
        $mot_de_passe === "" ||
        $confirmation === ""
    ) {

        $message = "Veuillez remplir tous les champs.";
        $type_message = "erreur";

    } elseif ($mot_de_passe !== $confirmation) {

        $message = "Les deux mots de passe ne correspondent pas.";
        $type_message = "erreur";

    } elseif (strlen($mot_de_passe) < 8) {

        $message = "Le mot de passe doit contenir au moins 8 caractères.";
        $type_message = "erreur";

    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $nom_utilisateur)) {

        $message = "Le nom d'utilisateur doit contenir entre 3 et 50 caractères : lettres, chiffres, point, tiret ou underscore.";
        $type_message = "erreur";

    } else {

        // Vérifier que l'officier existe et récupérer ses informations
        $verification = $connexion->prepare(
            "SELECT matricule_officier, nom, prenom, id_bureau
             FROM officier_etat_civil
             WHERE matricule_officier = ?"
        );

        $verification->bind_param("s", $matricule);
        $verification->execute();

        $officier = $verification->get_result()->fetch_assoc();

        $verification->close();

        if (!$officier) {

            $message = "L'officier sélectionné n'existe pas.";
            $type_message = "erreur";

        } else {

            // Vérifier si l'officier possède déjà un compte
            $verification = $connexion->prepare(
                "SELECT id_utilisateur
                 FROM utilisateur
                 WHERE matricule_officier = ?"
            );

            $verification->bind_param("s", $matricule);
            $verification->execute();

            $compte_existe = $verification->get_result()->num_rows > 0;

            $verification->close();

            if ($compte_existe) {

                $message = "Cet officier possède déjà un compte de connexion.";
                $type_message = "erreur";

            } else {

                // Vérifier si le nom d'utilisateur est déjà utilisé
                $verification = $connexion->prepare(
                    "SELECT id_utilisateur
                     FROM utilisateur
                     WHERE nom_utilisateur = ?"
                );

                $verification->bind_param("s", $nom_utilisateur);
                $verification->execute();

                $identifiant_existe = $verification->get_result()->num_rows > 0;

                $verification->close();

                if ($identifiant_existe) {

                    $message = "Ce nom d'utilisateur est déjà utilisé.";
                    $type_message = "erreur";

                } else {

                    // Hacher le mot de passe
                    $mot_de_passe_hache = password_hash(
                        $mot_de_passe,
                        PASSWORD_DEFAULT
                    );

                    // Récupérer automatiquement les informations de l'officier
                    $nom = $officier["nom"];
                    $prenom = $officier["prenom"];
                    $id_bureau = (int) $officier["id_bureau"];

                    // Créer le compte avec le rôle agent
                    $requete = $connexion->prepare(
                        "INSERT INTO utilisateur
                         (nom, prenom, nom_utilisateur, mot_de_passe,
                          role, id_bureau, matricule_officier, statut)
                         VALUES (?, ?, ?, ?, 'agent', ?, ?, 'actif')"
                    );

                    $requete->bind_param(
                        "ssssis",
                        $nom,
                        $prenom,
                        $nom_utilisateur,
                        $mot_de_passe_hache,
                        $id_bureau,
                        $matricule
                    );

                    if ($requete->execute()) {

                        $message = "Le compte de " . $prenom . " " . $nom .
                                   " a été créé avec succès !";

                        $type_message = "succes";

                    } else {

                        $message = "Erreur lors de la création du compte : " .
                                   $requete->error;

                        $type_message = "erreur";

                    }

                    $requete->close();
                }
            }
        }
    }
}

// ==================================================
// 2. RECUPERATION DES OFFICIERS SANS COMPTE
// ==================================================

$officiers = $connexion->query(
    "SELECT o.matricule_officier,
            o.nom,
            o.prenom,
            b.num_commune,
            b.nom_ville
     FROM officier_etat_civil o
     INNER JOIN bureau_etat_civil b
        ON o.id_bureau = b.id_bureau
     LEFT JOIN utilisateur u
        ON o.matricule_officier = u.matricule_officier
     WHERE u.id_utilisateur IS NULL
     ORDER BY o.nom, o.prenom"
);

// ==================================================
// 3. RECUPERATION DES COMPTES DES OFFICIERS
// ==================================================

$comptes = $connexion->query(
    "SELECT u.id_utilisateur,
            u.nom,
            u.prenom,
            u.nom_utilisateur,
            u.statut,
            u.matricule_officier,
            b.num_commune,
            b.nom_ville
     FROM utilisateur u
     INNER JOIN officier_etat_civil o
        ON u.matricule_officier = o.matricule_officier
     INNER JOIN bureau_etat_civil b
        ON u.id_bureau = b.id_bureau
     WHERE u.role = 'agent'
     ORDER BY u.id_utilisateur DESC"
);

$nombre_comptes = $comptes->num_rows;

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Comptes des officiers</title>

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
        }

        button:hover {
            background: #104b83;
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

        .matricule {
            color: #1765ad;
            font-weight: bold;
        }

        .statut {
            color: #187443;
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

    <h1>COMPTES DES OFFICIERS D'ÉTAT CIVIL</h1>

    <p>Création et gestion des accès à la plateforme</p>

</header>

<main>

    <!-- CREATION D'UN COMPTE -->

    <section class="carte">

        <h2>🔐 Créer un compte officier</h2>

        <?php if ($message !== ""): ?>

            <div class="message <?= h($type_message) ?>">
                <?= h($message) ?>
            </div>

        <?php endif; ?>

        <?php if ($officiers->num_rows > 0): ?>

            <form method="POST" action="" class="formulaire">

                <div class="champ champ-complet">

                    <label>Choisir un officier déjà enregistré</label>

                    <select name="matricule_officier" required>

                        <option value="">Sélectionner un officier</option>

                        <?php while ($officier = $officiers->fetch_assoc()): ?>

                            <option value="<?= h($officier["matricule_officier"]) ?>">

                                <?= h($officier["prenom"]) ?>
                                <?= h($officier["nom"]) ?>
                                —
                                <?= h($officier["matricule_officier"]) ?>
                                —
                                Bureau <?= h($officier["num_commune"]) ?>
                                (<?= h($officier["nom_ville"]) ?>)

                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>

                <div class="champ">

                    <label>Nom d'utilisateur</label>

                    <input
                        type="text"
                        name="nom_utilisateur"
                        placeholder="Exemple : momodou.mbalo"
                        minlength="3"
                        maxlength="50"
                        required
                    >

                </div>

                <div class="champ">

                    <label>Mot de passe</label>

                    <input
                        type="password"
                        name="mot_de_passe"
                        placeholder="Minimum 8 caractères"
                        minlength="8"
                        required
                    >

                </div>

                <div class="champ champ-complet">

                    <label>Confirmer le mot de passe</label>

                    <input
                        type="password"
                        name="confirmation"
                        placeholder="Saisir à nouveau le mot de passe"
                        required
                    >

                </div>

                <div class="champ-complet">

                    <button type="submit">
                        Créer le compte de l'officier
                    </button>

                </div>

            </form>

        <?php else: ?>

            <p class="vide">
                Tous les officiers enregistrés possèdent déjà un compte,
                ou aucun officier n'est disponible.
            </p>

        <?php endif; ?>

    </section>


    <!-- LISTE DES COMPTES -->

    <section class="carte">

        <h2>📋 Comptes des officiers enregistrés</h2>

        <div class="statistique">

            <?= $nombre_comptes ?> compte(s) officier(s)

        </div>

        <div class="tableau-conteneur">

            <table>

                <thead>

                    <tr>
                        <th>Matricule</th>
                        <th>Nom</th>
                        <th>Prénom</th>
                        <th>Nom d'utilisateur</th>
                        <th>Bureau</th>
                        <th>Statut</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($nombre_comptes > 0): ?>

                        <?php while ($ligne = $comptes->fetch_assoc()): ?>

                            <tr>

                                <td class="matricule">
                                    <?= h($ligne["matricule_officier"]) ?>
                                </td>

                                <td>
                                    <?= h($ligne["nom"]) ?>
                                </td>

                                <td>
                                    <?= h($ligne["prenom"]) ?>
                                </td>

                                <td>
                                    <?= h($ligne["nom_utilisateur"]) ?>
                                </td>

                                <td>
                                    <?= h($ligne["num_commune"]) ?>
                                    — <?= h($ligne["nom_ville"]) ?>
                                </td>

                                <td class="statut">
                                    <?= h($ligne["statut"]) ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="6" class="vide">
                                Aucun compte officier n'a encore été créé.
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