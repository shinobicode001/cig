
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ==========================================
// 1. INITIALISATION ET SECURITE
// ==========================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "droits.php";
require_once "connexion.php";

// Vérifier la connexion définitive après la 2FA
if (
        !isset($_SESSION["id_utilisateur"]) ||
        !isset($_SESSION["role"])
) {
    header("Location: login.php");
    exit;
}

// Récupération sécurisée des informations
$role = $_SESSION["role"] ?? "";
$prenom = $_SESSION["prenom"] ?? "";
$nom_famille = $_SESSION["nom"] ?? "";

$nom = trim($prenom . " " . $nom_famille);

if ($nom === "") {
    $nom = $_SESSION["nom_utilisateur"] ?? "Utilisateur";
}

$id_bureau = obtenir_id_bureau();

// Vérification du rôle
if (!in_array($role, ["administrateur", "agent"], true)) {
    header("Location: deconnexion.php");
    exit;
}


// ==========================================
// 2. FONCTION DE COMPTAGE
// ==========================================

function compter($connexion, $sql, $id_bureau = null) {

    $requete = $connexion->prepare($sql);

    if (!$requete) {
        die("Erreur SQL : " . $connexion->error);
    }

    if ($id_bureau !== null) {
        $requete->bind_param("i", $id_bureau);
    }

    $requete->execute();

    $resultat = $requete->get_result();
    $ligne = $resultat->fetch_row();

    $requete->close();

    return (int) $ligne[0];
}


// ==========================================
// 3. STATISTIQUES ADMINISTRATEUR
// ==========================================

if ($role === "administrateur") {

    $total_bureaux = compter(
            $connexion,
            "SELECT COUNT(*) FROM bureau_etat_civil"
    );

    $total_agents = compter(
            $connexion,
            "SELECT COUNT(*) FROM utilisateur
         WHERE role = 'agent' AND statut = 'actif'"
    );

    $total_naissances = compter(
            $connexion,
            "SELECT COUNT(*) FROM enregistrement_nouveau_ne"
    );

    $total_deces = compter(
            $connexion,
            "SELECT COUNT(*) FROM deces"
    );

    $total_declarants = compter(
            $connexion,
            "SELECT COUNT(*) FROM declarant"
    );

    $total_officiers = compter(
            $connexion,
            "SELECT COUNT(*) FROM officier_etat_civil"
    );

    $total_registres = compter(
            $connexion,
            "SELECT COUNT(*) FROM registre"
    );

    $total_etablissements = compter(
            $connexion,
            "SELECT COUNT(*) FROM etablissement_sante"
    );

}


// ==========================================
// 4. STATISTIQUES AGENT
// ==========================================

elseif ($role === "agent") {

    $total_declarants = compter(
            $connexion,
            "SELECT COUNT(DISTINCT id_declarant)
         FROM recevoir WHERE id_bureau = ?",
            $id_bureau
    );

    $total_naissances = compter(
            $connexion,
            "SELECT COUNT(*)
         FROM enregistrement_nouveau_ne e
         INNER JOIN registre r
         ON e.id_registre = r.id_registre
         WHERE r.id_bureau = ?",
            $id_bureau
    );

    $total_deces = compter(
            $connexion,
            "SELECT COUNT(*)
         FROM deces d
         INNER JOIN registre r
         ON d.id_registre = r.id_registre
         WHERE r.id_bureau = ?",
            $id_bureau
    );

    $total_documents = compter(
                    $connexion,
                    "SELECT COUNT(*) FROM extrait_naissance
         WHERE id_bureau = ?",
                    $id_bureau
            ) + compter(
                    $connexion,
                    "SELECT COUNT(*) FROM attestation_deces
         WHERE id_bureau = ?",
                    $id_bureau
            );

}

else {
    header("Location: deconnexion.php");
    exit;
}

?>


<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tableau de bord - Gestion des états civils</title>

    <style>

        /* =================================
           REGLAGES GENERAUX
        ================================= */

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f3f6fb;
            color: #243247;
        }

        /* =================================
           EN-TETE
        ================================= */

        .entete {
            background: #123b68;
            color: white;
            padding: 25px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .entete h1 {
            font-size: 25px;
            margin-bottom: 8px;
        }

        .entete p {
            color: #d8e7f7;
        }

        .profil {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 7px;
        }

        .role {
            color: #c9ddf4;
            font-size: 13px;
        }

        .bouton-deconnexion {
            background: #e74c3c;
            color: white;
            text-decoration: none;
            padding: 10px 16px;
            border-radius: 6px;
            margin-top: 5px;
        }

        .bouton-deconnexion:hover {
            background: #c0392b;
        }

        /* =================================
           CONTENU GENERAL
        ================================= */

        .conteneur {
            width: 90%;
            max-width: 1250px;
            margin: 35px auto;
        }

        .titre-principal {
            color: #123b68;
            margin-bottom: 10px;
            font-size: 25px;
        }

        .description {
            color: #68788d;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        /* =================================
           STATISTIQUES
        ================================= */

        .statistiques {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 18px;
            margin-bottom: 40px;
        }

        .carte {
            background: white;
            padding: 23px;
            border-radius: 10px;
            border-left: 5px solid #2471b8;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }

        .carte h3 {
            font-size: 14px;
            color: #68788d;
            margin-bottom: 12px;
        }

        .carte p {
            font-size: 30px;
            font-weight: bold;
            color: #123b68;
        }

        /* =================================
           TITRES DES RUBRIQUES
        ================================= */

        .titre-section {
            color: #123b68;
            font-size: 22px;
            margin: 42px 0 18px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .titre-section::before {
            content: "";
            width: 5px;
            height: 27px;
            background: #2471b8;
            border-radius: 5px;
        }

        /* =================================
           BLOCS DE GESTION
        ================================= */

        .groupe-gestion {
            background: white;
            padding: 25px;
            border-radius: 14px;
            margin-bottom: 23px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.045);
            border: 1px solid #e8edf4;
        }

        .groupe-gestion h3 {
            color: #34445a;
            margin-bottom: 20px;
            font-size: 17px;
        }

        /* =================================
           CARTES CLIQUABLES
        ================================= */

        .raccourcis {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
        }

        .raccourcis a {
            display: flex;
            align-items: center;
            gap: 14px;
            min-height: 92px;
            padding: 17px;
            border-radius: 11px;
            text-decoration: none;
            color: #263b55;
            background: #f7f9fc;
            border: 1px solid #e5ebf3;
            transition: all 0.25s ease;
        }

        .raccourcis a:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.09);
        }

        .icone {
            width: 47px;
            height: 47px;
            min-width: 47px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            font-size: 23px;
        }

        .contenu-carte {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .contenu-carte strong {
            font-size: 14px;
        }

        .contenu-carte small {
            color: #7a8798;
            font-size: 12px;
            line-height: 1.4;
        }

        /* =================================
           COULEURS PAR CATEGORIE
        ================================= */

        .administratif .icone {
            background: #e2efff;
        }

        .administratif a:hover {
            background: #edf5ff;
            border-color: #82b5f1;
        }

        .personnes .icone {
            background: #dcf8f3;
        }

        .personnes a:hover {
            background: #effcf9;
            border-color: #70d8c5;
        }

        .naissances .icone {
            background: #f0e7ff;
        }

        .naissances a:hover {
            background: #f7f2ff;
            border-color: #b99aef;
        }

        .deces .icone {
            background: #fff0df;
        }

        .deces a:hover {
            background: #fff8ef;
            border-color: #f1bb7c;
        }

        .generale .icone {
            background: #e4eaf5;
        }

        /* =================================
           INFORMATIONS
        ================================= */

        .information {
            background: #edf4fc;
            color: #174f83;
            padding: 20px;
            border-radius: 10px;
            margin-top: 18px;
            line-height: 1.7;
            border-left: 4px solid #2471b8;
        }

        .carte-information {
            background: #f7f9fc;
            padding: 20px;
            border-radius: 11px;
            border: 1px solid #e5ebf3;
            line-height: 1.7;
            color: #66758a;
        }

        .carte-information strong {
            color: #174f83;
        }

        .lien-information {
            display: block !important;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.25s ease;
        }

        .lien-information:hover {
            background: #edf5ff;
            border-color: #82b5f1;
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
        }

        .lien-information small {
            display: block;
            margin-top: 12px;
            color: #2471b8;
            font-weight: bold;
        }

        /* =================================
           PIED DE PAGE
        ================================= */

        footer {
            text-align: center;
            padding: 25px;
            color: #78879a;
            margin-top: 40px;
        }

        /* =================================
           VERSION TELEPHONE
        ================================= */

        @media (max-width: 600px) {

            .entete {
                flex-direction: column;
                align-items: flex-start;
            }

            .profil {
                align-items: flex-start;
            }

            .conteneur {
                width: 94%;
            }

            .raccourcis {
                grid-template-columns: 1fr;
            }

            .groupe-gestion {
                padding: 18px;
            }

        }

    </style>

</head>

<body>

<!-- =================================
     EN-TETE
================================= -->

<header class="entete">

    <div>
        <h1>GESTION DES ÉTATS CIVILS</h1>
        <p>Plateforme de gestion des actes d'état civil</p>
    </div>

    <div class="profil">

        <span>
            <?= htmlspecialchars($nom, ENT_QUOTES, 'UTF-8'); ?>
        </span>

        <span class="role">

            <?= $role === "administrateur"
                    ? "Administrateur général"
                    : "Agent d'état civil"; ?>

        </span>

        <a href="deconnexion.php" class="bouton-deconnexion">
            Déconnexion
        </a>

    </div>

</header>


<main class="conteneur">


    <?php if ($role === "administrateur"): ?>


        <h2 class="titre-principal">
            Tableau de bord de l'administrateur
        </h2>

        <p class="description">
            Bienvenue dans votre espace de supervision générale.
            Vous avez accès à l'ensemble des bureaux et des activités
            de gestion des états civils.
        </p>


        <!-- STATISTIQUES -->

        <h2 class="titre-section">Vue d'ensemble</h2>

        <section class="statistiques">

            <div class="carte">
                <h3>Bureaux d'état civil</h3>
                <p><?= $total_bureaux; ?></p>
            </div>

            <div class="carte">
                <h3>Agents actifs</h3>
                <p><?= $total_agents; ?></p>
            </div>

            <div class="carte">
                <h3>Naissances enregistrées</h3>
                <p><?= $total_naissances; ?></p>
            </div>

            <div class="carte">
                <h3>Décès enregistrés</h3>
                <p><?= $total_deces; ?></p>
            </div>

            <div class="carte">
                <h3>Déclarants</h3>
                <p><?= $total_declarants; ?></p>
            </div>

            <div class="carte">
                <h3>Officiers</h3>
                <p><?= $total_officiers; ?></p>
            </div>

            <div class="carte">
                <h3>Registres</h3>
                <p><?= $total_registres; ?></p>
            </div>

            <div class="carte">
                <h3>Établissements de santé</h3>
                <p><?= $total_etablissements; ?></p>
            </div>

        </section>


        <!-- GESTION ADMINISTRATIVE -->

        <h2 class="titre-section">Gestion administrative</h2>

        <section class="groupe-gestion administratif">

            <h3>🏛️ Organisation territoriale et bureaux</h3>

            <div class="raccourcis">

                <a href="regions.php">
                    <span class="icone">🌍</span>
                    <span class="contenu-carte">
                    <strong>Régions</strong>
                    <small>Gérer les régions</small>
                </span>
                </a>

                <a href="departements.php">
                    <span class="icone">📍</span>
                    <span class="contenu-carte">
                    <strong>Départements</strong>
                    <small>Gérer les départements</small>
                </span>
                </a>

                <a href="communes.php">
                    <span class="icone">🏘️</span>
                    <span class="contenu-carte">
                    <strong>Communes</strong>
                    <small>Gérer les communes</small>
                </span>
                </a>

                <a href="bureaux.php">
                    <span class="icone">🏢</span>
                    <span class="contenu-carte">
                    <strong>Bureaux d'état civil</strong>
                    <small>Gérer les bureaux</small>
                </span>
                </a>

                <a href="officiers.php">
                    <span class="icone">👨‍💼</span>
                    <span class="contenu-carte">
                    <strong>Officiers</strong>
                    <small>Gérer les officiers d'état civil</small>
                </span>
                </a>

                <a href="registres.php">
                    <span class="icone">📚</span>
                    <span class="contenu-carte">
                    <strong>Registres</strong>
                    <small>Consulter et gérer les registres</small>
                </span>
                </a>

            </div>

        </section>


        <!-- GESTION DES PERSONNES -->

        <h2 class="titre-section">Gestion des personnes</h2>

        <section class="groupe-gestion personnes">

            <h3>👥 Personnes et établissements</h3>

            <div class="raccourcis">

                <a href="declarants.php">
                    <span class="icone">👤</span>
                    <span class="contenu-carte">
                    <strong>Déclarants</strong>
                    <small>Gérer les personnes déclarantes</small>
                </span>
                </a>

                <a href="etablissements.php">
                    <span class="icone">🏥</span>
                    <span class="contenu-carte">
                    <strong>Établissements de santé</strong>
                    <small>Gérer les hôpitaux et dispensaires</small>
                </span>
                </a>

            </div>

        </section>


        <!-- GESTION DES ACTES -->

        <h2 class="titre-section">
            Gestion des actes et documents
        </h2>


        <!-- NAISSANCES -->

        <section class="groupe-gestion naissances">

            <h3>👶 Gestion des naissances</h3>

            <div class="raccourcis">

                <a href="certificats_naissance.php">
                    <span class="icone">📄</span>
                    <span class="contenu-carte">
                    <strong>Certificats de naissance</strong>
                    <small>Gérer les certificats de naissance</small>
                </span>
                </a>

                <a href="enregistrement_nouveau_ne.php">
                    <span class="icone">📝</span>
                    <span class="contenu-carte">
                    <strong>Enregistrement des naissances</strong>
                    <small>Enregistrer les nouveaux-nés</small>
                </span>
                </a>

                <a href="extrait_naissance.php">
                    <span class="icone">📃</span>
                    <span class="contenu-carte">
                    <strong>Extraits de naissance</strong>
                    <small>Gérer les extraits délivrés</small>
                </span>
                </a>

            </div>

        </section>


        <!-- deces -->

        <section class="groupe-gestion deces">

            <h3>🕊️ Gestion des décès</h3>

            <div class="raccourcis">

                <a href="certificats_deces.php">
                    <span class="icone">📄</span>
                    <span class="contenu-carte">
                    <strong>Certificats de décès</strong>
                    <small>Gérer les certificats de décès</small>
                </span>
                </a>

                <a href="deces.php">
                    <span class="icone">📝</span>
                    <span class="contenu-carte">
                    <strong>Enregistrement des décès</strong>
                    <small>Enregistrer les actes de décès</small>
                </span>
                </a>

                <a href="attestation_deces.php">
                    <span class="icone">📃</span>
                    <span class="contenu-carte">
                    <strong>Attestations de décès</strong>
                    <small>Gérer les attestations délivrées</small>
                </span>
                </a>

            </div>

        </section>


        <!-- GESTION GENERALE -->

        <h2 class="titre-section">Gestion générale</h2>

        <section class="groupe-gestion generale">

            <h3>⚙️ Administration et supervision</h3>

            <div class="raccourcis">

                <!-- VUE D'ENSEMBLE -->

                <div class="carte-information">

                    <span class="icone">📊</span>

                    <strong>Vue d'ensemble</strong>

                    <p>
                        Vous consultez actuellement le tableau de bord
                        général de tous les bureaux.
                    </p>

                </div>


                <!-- COMPTES DES AGENTS -->

                <a href="comptes_officiers.php"
                   class="carte-information lien-information">

                    <span class="icone">👥</span>

                    <strong>Comptes des agents</strong>

                    <p>
                        Créer les comptes, consulter les accès
                        et gérer les utilisateurs des bureaux.
                    </p>

                    <small>
                        Accéder à la gestion des comptes →
                    </small>

                </a>


                <!-- ALERTES DE SECURITE -->

                <a href="alertes.php"
                   class="carte-information lien-information">

                    <span class="icone">🔔</span>

                    <strong>Alertes de sécurité</strong>

                    <p>
                        Consulter les connexions des utilisateurs,
                        les tentatives échouées et les accès bloqués.
                    </p>

                    <small>
                        Consulter les alertes de sécurité →
                    </small>

                </a>


                <!-- RAPPORTS -->

                <div class="carte-information">

                    <span class="icone">📈</span>

                    <strong>Rapports et supervision</strong>

                    <p>
                        Les rapports et le suivi des activités
                        seront ajoutés dans cette rubrique.
                    </p>

                </div>

            </div>

        </section>


    <?php else: ?>


        <!-- =================================
             TABLEAU DE BORD AGENT
        ================================= -->

        <h2 class="titre-principal">
            Tableau de bord de l'agent
        </h2>

        <p class="description">
            Bienvenue dans votre espace de travail.
            Les statistiques et les opérations présentées concernent
            votre bureau d'état civil.
        </p>


        <h2 class="titre-section">
            Activités de votre bureau
        </h2>

        <section class="statistiques">

            <div class="carte">
                <h3>Déclarants associés</h3>
                <p><?= $total_declarants; ?></p>
            </div>

            <div class="carte">
                <h3>Naissances</h3>
                <p><?= $total_naissances; ?></p>
            </div>

            <div class="carte">
                <h3>Décès</h3>
                <p><?= $total_deces; ?></p>
            </div>

            <div class="carte">
                <h3>Documents délivrés</h3>
                <p><?= $total_documents; ?></p>
            </div>

        </section>


        <h2 class="titre-section">
            Opérations de votre bureau
        </h2>


        <!-- GESTION DES PERSONNES -->

        <section class="groupe-gestion personnes">

            <h3>👥 Gestion des personnes</h3>

            <div class="raccourcis">

                <a href="declarants.php">
                    <span class="icone">👤</span>
                    <span class="contenu-carte">
                    <strong>Déclarants</strong>
                    <small>Gérer les déclarants de votre bureau</small>
                </span>
                </a>

                <a href="etablissements.php">
                    <span class="icone">🏥</span>
                    <span class="contenu-carte">
                    <strong>Établissements de santé</strong>
                    <small>
                        Enregistrer et consulter les hôpitaux,
                        cliniques et dispensaires
                    </small>
                </span>
                </a>

            </div>

        </section>


        <!-- NAISSANCES -->

        <section class="groupe-gestion naissances">

            <h3>👶 Gestion des naissances</h3>

            <div class="raccourcis">

                <a href="certificats_naissance.php">
                    <span class="icone">📄</span>
                    <span class="contenu-carte">
                    <strong>Certificats de naissance</strong>
                    <small>Gérer les certificats</small>
                </span>
                </a>

                <a href="enregistrement_nouveau_ne.php">
                    <span class="icone">📝</span>
                    <span class="contenu-carte">
                    <strong>Enregistrer une naissance</strong>
                    <small>Enregistrer un nouveau-né</small>
                </span>
                </a>

                <a href="extrait_naissance.php">
                    <span class="icone">📃</span>
                    <span class="contenu-carte">
                    <strong>Extraits de naissance</strong>
                    <small>Gérer les extraits délivrés</small>
                </span>
                </a>

            </div>

        </section>


        <!-- deces -->

        <section class="groupe-gestion deces">

            <h3>🕊️ Gestion des décès</h3>

            <div class="raccourcis">

                <a href="certificats_deces.php">
                    <span class="icone">📄</span>
                    <span class="contenu-carte">
                    <strong>Certificats de décès</strong>
                    <small>Gérer les certificats</small>
                </span>
                </a>

                <a href="deces.php">
                    <span class="icone">📝</span>
                    <span class="contenu-carte">
                    <strong>Enregistrer un décès</strong>
                    <small>Enregistrer un acte de décès</small>
                </span>
                </a>

                <a href="attestation_deces.php">
                    <span class="icone">📃</span>
                    <span class="contenu-carte">
                    <strong>Attestations de décès</strong>
                    <small>Gérer les attestations de décès</small>
                </span>
                </a>

            </div>

        </section>


        <!-- ORGANISATION DU BUREAU -->

        <section class="groupe-gestion administratif">

            <h3>📚 Organisation du bureau</h3>

            <div class="raccourcis">

                <a href="registres.php">
                    <span class="icone">📚</span>
                    <span class="contenu-carte">
                    <strong>Registres</strong>
                    <small>
                        Consulter les registres de votre bureau
                    </small>
                </span>
                </a>

            </div>

        </section>


    <?php endif; ?>


</main>


<footer>

    <p>
        Gestion des états civils - Tous droits réservés
    </p>

</footer>

</body>
</html>
