<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once "droits.php";
require_once "connexion.php";

$message = "";
$type_message = "";
$role = $_SESSION["role"];
$id_bureau_agent = obtenir_id_bureau();

// ==================================================
// 1. RECUPERATION DES BUREAUX
// ==================================================

if ($role === "administrateur") {
    $bureaux = $connexion->query(
        "SELECT id_bureau, num_commune, nom_ville
         FROM bureau_etat_civil
         ORDER BY id_bureau"
    );
} else {
    $stmt = $connexion->prepare(
        "SELECT id_bureau, num_commune, nom_ville
         FROM bureau_etat_civil
         WHERE id_bureau = ?"
    );

    $stmt->bind_param("i", $id_bureau_agent);
    $stmt->execute();
    $bureaux = $stmt->get_result();
    $stmt->close();
}

// ==================================================
// 2. ENREGISTREMENT D'UN NOUVEAU declarant
// ==================================================

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "nouveau"
) {
    $nom_declarant = trim($_POST["nom_declarant"] ?? "");
    $prenom_declarant = trim($_POST["prenom_declarant"] ?? "");
    $lien_parente = trim($_POST["lien_parente"] ?? "");
    $adresse = trim($_POST["adresse"] ?? "");

    $id_bureau = ($role === "administrateur")
        ? (int) ($_POST["id_bureau"] ?? 0)
        : (int) $id_bureau_agent;

    if (
        $nom_declarant !== "" &&
        $prenom_declarant !== "" &&
        $lien_parente !== "" &&
        $adresse !== "" &&
        $id_bureau > 0
    ) {
        try {
            $connexion->begin_transaction();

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
                throw new Exception("Le bureau sélectionné n'existe pas.");
            }

            $sql = "INSERT INTO declarant
                    (nom_declarant, prenom_declarant, lien_parente, adresse)
                    VALUES (?, ?, ?, ?)";

            $requete = $connexion->prepare($sql);

            $requete->bind_param(
                "ssss",
                $nom_declarant,
                $prenom_declarant,
                $lien_parente,
                $adresse
            );

            $requete->execute();

            $id_declarant = $connexion->insert_id;
            $requete->close();

            $sql2 = "INSERT INTO recevoir
                     (id_bureau, id_declarant)
                     VALUES (?, ?)";

            $requete2 = $connexion->prepare($sql2);

            $requete2->bind_param(
                "ii",
                $id_bureau,
                $id_declarant
            );

            $requete2->execute();
            $requete2->close();

            $connexion->commit();

            $message = "Déclarant enregistré et associé au bureau avec succès.";
            $type_message = "succes";

        } catch (Throwable $e) {
            $connexion->rollback();

            $message = "Erreur lors de l'enregistrement : " . $e->getMessage();
            $type_message = "erreur";
        }

    } else {
        $message = "Veuillez remplir tous les champs.";
        $type_message = "erreur";
    }
}

// ==================================================
// 3. ASSOCIATION D'UN declarant A UN AUTRE BUREAU
// ==================================================

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "associer"
) {
    if ($role !== "administrateur") {
        $message = "Cette opération est réservée à l'administrateur.";
        $type_message = "erreur";

    } else {
        $id_declarant = (int) ($_POST["id_declarant"] ?? 0);
        $id_bureau = (int) ($_POST["id_bureau"] ?? 0);

        if ($id_declarant > 0 && $id_bureau > 0) {
            try {
                $verification = $connexion->prepare(
                    "SELECT id_declarant
                     FROM recevoir
                     WHERE id_declarant = ? AND id_bureau = ?"
                );

                $verification->bind_param(
                    "ii",
                    $id_declarant,
                    $id_bureau
                );

                $verification->execute();
                $verification->store_result();

                if ($verification->num_rows > 0) {
                    $message = "Ce déclarant est déjà associé à ce bureau.";
                    $type_message = "erreur";

                } else {
                    $sql = "INSERT INTO recevoir
                            (id_bureau, id_declarant)
                            VALUES (?, ?)";

                    $requete = $connexion->prepare($sql);

                    $requete->bind_param(
                        "ii",
                        $id_bureau,
                        $id_declarant
                    );

                    $requete->execute();
                    $requete->close();

                    $message = "Association enregistrée avec succès !";
                    $type_message = "succes";
                }

                $verification->close();

            } catch (Throwable $e) {
                $message = "Erreur lors de l'association : " . $e->getMessage();
                $type_message = "erreur";
            }

        } else {
            $message = "Veuillez sélectionner un déclarant et un bureau.";
            $type_message = "erreur";
        }
    }
}

// ==================================================
// 4. LISTES POUR LES FORMULAIRES
// ==================================================

$declarants_assoc = $connexion->query(
    "SELECT id_declarant, nom_declarant, prenom_declarant
     FROM declarant
     ORDER BY nom_declarant, prenom_declarant"
);

$bureaux_assoc = $connexion->query(
    "SELECT id_bureau, num_commune, nom_ville
     FROM bureau_etat_civil
     ORDER BY id_bureau"
);

// ==================================================
// 5. RECUPERATION DES ANNEES DISPONIBLES
// ==================================================

if ($role === "administrateur") {

    $annees = $connexion->query(
        "SELECT DISTINCT annee
         FROM registre
         ORDER BY annee DESC"
    );

} else {

    $stmt_annees = $connexion->prepare(
        "SELECT DISTINCT annee
         FROM registre
         WHERE id_bureau = ?
         ORDER BY annee DESC"
    );

    $stmt_annees->bind_param("i", $id_bureau_agent);
    $stmt_annees->execute();

    $annees = $stmt_annees->get_result();
    $stmt_annees->close();
}

$annee_selectionnee = isset($_GET["annee"])
    ? (int) $_GET["annee"]
    : 0;

// ==================================================
// 6. LISTE DES DECLARANTS SELON L'ANNEE
// ==================================================

if ($annee_selectionnee > 0) {

    $sql = "
        SELECT
            d.id_declarant,
            d.nom_declarant,
            d.prenom_declarant,
            d.lien_parente,
            d.adresse,
            actes.bureaux AS bureau_affichage

        FROM declarant d

        INNER JOIN (

            SELECT
                actes_annee.id_declarant,

                GROUP_CONCAT(
                    DISTINCT CONCAT(b.num_commune, ' - ', b.nom_ville)
                    ORDER BY b.num_commune
                    SEPARATOR ', '
                ) AS bureaux

            FROM (

                SELECT
                    cn.id_declarant,
                    n.id_registre

                FROM certificat_naissance cn

                INNER JOIN enregistrement_nouveau_ne n
                    ON n.numero_certificat = cn.numero_certificat

                UNION

                SELECT
                    cd.id_declarant,
                    de.id_registre

                FROM certificat_deces cd

                INNER JOIN deces de
                    ON de.num_certificat = cd.num_certificat

            ) AS actes_annee

            INNER JOIN registre reg
                ON reg.id_registre = actes_annee.id_registre

            INNER JOIN bureau_etat_civil b
                ON b.id_bureau = reg.id_bureau

            WHERE reg.annee = ?
    ";

    if ($role !== "administrateur") {
        $sql .= " AND reg.id_bureau = ?";
    }

    $sql .= "
            GROUP BY actes_annee.id_declarant

        ) AS actes
            ON actes.id_declarant = d.id_declarant

        ORDER BY d.id_declarant DESC
    ";

    $stmt = $connexion->prepare($sql);

    if ($role === "administrateur") {
        $stmt->bind_param("i", $annee_selectionnee);
    } else {
        $stmt->bind_param(
            "ii",
            $annee_selectionnee,
            $id_bureau_agent
        );
    }

    $stmt->execute();
    $resultat = $stmt->get_result();

} else {

    // Aucune année sélectionnée : liste habituelle.

    if ($role === "administrateur") {

        $resultat = $connexion->query(
            "SELECT
                    d.id_declarant,
                    d.nom_declarant,
                    d.prenom_declarant,
                    d.lien_parente,
                    d.adresse,
                    b.num_commune,
                    b.nom_ville

             FROM declarant d

             LEFT JOIN recevoir r
                ON d.id_declarant = r.id_declarant

             LEFT JOIN bureau_etat_civil b
                ON r.id_bureau = b.id_bureau

             ORDER BY d.id_declarant DESC"
        );

    } else {

        $stmt = $connexion->prepare(
            "SELECT
                    d.id_declarant,
                    d.nom_declarant,
                    d.prenom_declarant,
                    d.lien_parente,
                    d.adresse,
                    b.num_commune,
                    b.nom_ville

             FROM declarant d

             INNER JOIN recevoir r
                ON d.id_declarant = r.id_declarant

             INNER JOIN bureau_etat_civil b
                ON r.id_bureau = b.id_bureau

             WHERE r.id_bureau = ?

             ORDER BY d.id_declarant DESC"
        );

        $stmt->bind_param("i", $id_bureau_agent);
        $stmt->execute();

        $resultat = $stmt->get_result();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestion des déclarants</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            background: #f3f6fa;
            color: #243447;
            font-family: Arial, sans-serif;
        }

        .conteneur {
            max-width: 1250px;
            margin: auto;
        }

        .entete {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .entete h1 {
            margin: 0 0 8px;
            color: #164b75;
            font-size: 28px;
        }

        .entete p {
            margin: 0;
            color: #68798b;
        }

        .retour {
            display: inline-block;
            padding: 11px 17px;
            background: #164b75;
            color: white;
            text-decoration: none;
            border-radius: 7px;
            font-weight: bold;
        }

        .retour:hover {
            background: #103752;
        }

        .message {
            padding: 14px 17px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .succes {
            background: #e4f6eb;
            color: #176b3a;
            border: 1px solid #b8e4c8;
        }

        .erreur {
            background: #fdeaea;
            color: #a52a2a;
            border: 1px solid #f3c1c1;
        }

        .grille-formulaires {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px;
            margin-bottom: 25px;
        }

        .bloc {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 3px 14px rgba(25, 55, 85, 0.07);
        }

        .bloc h2 {
            margin: 0 0 20px;
            color: #164b75;
            font-size: 19px;
        }

        label {
            display: block;
            margin: 14px 0 7px;
            font-weight: bold;
            font-size: 14px;
        }

        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #d5dee8;
            border-radius: 7px;
            background: #fff;
            font-size: 14px;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #2675ad;
            box-shadow: 0 0 0 3px rgba(38, 117, 173, 0.12);
        }

        button {
            margin-top: 20px;
            padding: 12px 18px;
            border: none;
            border-radius: 7px;
            background: #164b75;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #103752;
        }

        .liste {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 3px 14px rgba(25, 55, 85, 0.07);
        }

        .liste-entete {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }

        .liste h2 {
            margin: 0;
            color: #164b75;
            font-size: 20px;
        }

        .recherche {
            max-width: 330px;
        }

        .filtre-annee {
            max-width: 350px;
            margin-bottom: 20px;
        }

        .table-conteneur {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th {
            padding: 14px 12px;
            background: #164b75;
            color: white;
            text-align: left;
            font-size: 13px;
        }

        td {
            padding: 13px 12px;
            border-bottom: 1px solid #e8edf2;
            font-size: 14px;
        }

        tbody tr:nth-child(even) {
            background: #f7f9fc;
        }

        tbody tr:hover {
            background: #edf4fa;
        }

        .identifiant {
            color: #164b75;
            font-weight: bold;
        }

        .aucun {
            text-align: center;
            color: #718096;
            padding: 25px;
        }

        @media (max-width: 850px) {
            body {
                padding: 15px;
            }

            .grille-formulaires {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="conteneur">

    <header class="entete">

        <div>
            <h1>Gestion des déclarants</h1>
            <p>Enregistrement et suivi des déclarants des bureaux d'état civil.</p>
        </div>

        <a class="retour" href="tableau_bord.php">
            ← Retour au tableau de bord
        </a>

    </header>

    <?php if ($message !== "") : ?>

        <div class="message <?php echo htmlspecialchars($type_message); ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>

    <div class="grille-formulaires">

        <!-- ENREGISTRER UN declarant -->

        <section class="bloc">

            <h2>＋ Enregistrer un nouveau déclarant</h2>

            <form method="POST" action="">

                <input type="hidden" name="action" value="nouveau">

                <label>Nom</label>
                <input type="text" name="nom_declarant" required>

                <label>Prénom</label>
                <input type="text" name="prenom_declarant" required>

                <label>Lien de parenté</label>

                <select name="lien_parente" required>
                    <option value="">-- Sélectionner --</option>
                    <option value="Père">Père</option>
                    <option value="Mère">Mère</option>
                    <option value="Tuteur">Tuteur</option>
                    <option value="Tutrice">Tutrice</option>
                </select>

                <label>Adresse</label>
                <input type="text" name="adresse" required>

                <?php if ($role === "administrateur") : ?>

                    <label>Bureau d'état civil</label>

                    <select name="id_bureau" required>

                        <option value="">-- Sélectionner un bureau --</option>

                        <?php while ($bureau = $bureaux->fetch_assoc()) : ?>

                            <option value="<?php echo (int)$bureau["id_bureau"]; ?>">

                                <?php echo htmlspecialchars(
                                    $bureau["num_commune"] . " - " . $bureau["nom_ville"]
                                ); ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                <?php else : ?>

                    <label>Bureau d'état civil</label>
                    <input type="text" value="Votre bureau" disabled>

                <?php endif; ?>

                <button type="submit">
                    Enregistrer le déclarant
                </button>

            </form>

        </section>

        <!-- ASSOCIATION A UN AUTRE BUREAU -->

        <?php if ($role === "administrateur") : ?>

            <section class="bloc">

                <h2>＋ Associer à un autre bureau</h2>

                <form method="POST" action="">

                    <input type="hidden" name="action" value="associer">

                    <label>Choisir le déclarant</label>

                    <select name="id_declarant" required>

                        <option value="">-- Sélectionner un déclarant --</option>

                        <?php while ($d = $declarants_assoc->fetch_assoc()) : ?>

                            <option value="<?php echo (int)$d["id_declarant"]; ?>">

                                <?php echo htmlspecialchars(
                                    $d["nom_declarant"] . " " . $d["prenom_declarant"]
                                    . " (ID : " . $d["id_declarant"] . ")"
                                ); ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                    <label>Choisir le nouveau bureau</label>

                    <select name="id_bureau" required>

                        <option value="">-- Sélectionner un bureau --</option>

                        <?php while ($b = $bureaux_assoc->fetch_assoc()) : ?>

                            <option value="<?php echo (int)$b["id_bureau"]; ?>">

                                <?php echo htmlspecialchars(
                                    $b["num_commune"] . " - " . $b["nom_ville"]
                                ); ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                    <button type="submit">
                        Enregistrer l'association
                    </button>

                </form>

            </section>

        <?php endif; ?>

    </div>

    <!-- LISTE DES DECLARANTS -->

    <section class="liste">

        <div class="liste-entete">

            <div>
                <h2>Liste des déclarants enregistrés</h2>

                <p style="color:#68798b; margin-top:8px;">
                    Consultez les déclarants selon l'année d'enregistrement.
                </p>
            </div>

            <input
                type="search"
                id="recherche"
                class="recherche"
                placeholder="Rechercher par ID, nom ou prénom..."
            >

        </div>

        <!-- FILTRE PAR ANNEE -->

        <form method="GET" action="" class="filtre-annee">

            <label for="annee">
                Afficher les déclarants pour l'année :
            </label>

            <select
                name="annee"
                id="annee"
                onchange="this.form.submit()"
            >

                <option value="0">
                    Toutes les années
                </option>

                <?php while ($a = $annees->fetch_assoc()) : ?>

                    <option
                        value="<?php echo (int)$a["annee"]; ?>"
                        <?php echo ($annee_selectionnee == $a["annee"]) ? "selected" : ""; ?>
                    >

                        <?php echo htmlspecialchars($a["annee"]); ?>

                    </option>

                <?php endwhile; ?>

            </select>

        </form>

        <div class="table-conteneur">

            <table id="tableDeclarants">

                <thead>

                    <tr>
                        <th>Identifiant</th>
                        <th>Nom</th>
                        <th>Prénom</th>
                        <th>Lien de parenté</th>
                        <th>Adresse</th>
                        <th>Bureau d'état civil</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($resultat && $resultat->num_rows > 0) : ?>

                        <?php while ($d = $resultat->fetch_assoc()) : ?>

                            <tr>

                                <td class="identifiant">
                                    <?php echo htmlspecialchars($d["id_declarant"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($d["nom_declarant"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($d["prenom_declarant"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($d["lien_parente"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($d["adresse"]); ?>
                                </td>

                                <td>

                                    <?php if ($annee_selectionnee > 0) : ?>

                                        <?php echo htmlspecialchars($d["bureau_affichage"]); ?>

                                    <?php elseif ($d["num_commune"] !== null) : ?>

                                        <?php echo htmlspecialchars(
                                            $d["num_commune"] . " - " . $d["nom_ville"]
                                        ); ?>

                                    <?php else : ?>

                                        Aucun bureau associé

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else : ?>

                        <tr>
                            <td colspan="6" class="aucun">

                                <?php if ($annee_selectionnee > 0) : ?>

                                    Aucun déclarant trouvé pour cette année.

                                <?php else : ?>

                                    Aucun déclarant enregistré.

                                <?php endif; ?>

                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

<script>

    const recherche = document.getElementById("recherche");

    const lignes = document.querySelectorAll(
        "#tableDeclarants tbody tr"
    );

    recherche.addEventListener("input", function () {

        const mot = this.value.toLowerCase().trim();

        lignes.forEach(function (ligne) {

            ligne.style.display = ligne.textContent.toLowerCase().includes(mot)
                ? ""
                : "none";

        });

    });

</script>

</body>
</html>