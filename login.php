

<?php
session_start();
require_once "connexion.php";
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$message = "";
$identifiant = "";
$ip = $_SERVER["REMOTE_ADDR"] ?? "inconnue";

// Fonction d'enregistrement des événements
function enregistrerEvenement($connexion, $id, $username, $evenement, $ip) {

    $sql = $connexion->prepare(
            "INSERT INTO journal_connexions
        (id_utilisateur, nom_utilisateur, evenement, adresse_ip)
        VALUES (?, ?, ?, ?)"
    );

    $id = ($id !== null) ? (int)$id : null;

    $sql->bind_param("isss", $id, $username, $evenement, $ip);
    $sql->execute();
    $sql->close();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $identifiant = trim($_POST["nom_utilisateur"] ?? "");
    $mot_de_passe = $_POST["mot_de_passe"] ?? "";

    // Vérifier les tentatives précédentes
    $sql = $connexion->prepare(
            "SELECT nombre_echecs, blocage_jusqua
         FROM tentatives_connexion
         WHERE nom_utilisateur = ? AND adresse_ip = ?"
    );

    $sql->bind_param("ss", $identifiant, $ip);
    $sql->execute();

    $tentative = $sql->get_result()->fetch_assoc();
    $sql->close();

    // Vérifier le blocage
    if (
            $tentative &&
            !empty($tentative["blocage_jusqua"]) &&
            strtotime($tentative["blocage_jusqua"]) > time()
    ) {

        $message = "Trop de tentatives échouées. Réessayez dans 3 minutes.";

        enregistrerEvenement(
                $connexion,
                null,
                $identifiant,
                "connexion_bloquee",
                $ip
        );

    } else {

                // Recherche de l'utilisateur
        $requete = $connexion->prepare(
            "SELECT id_utilisateur, nom, prenom, nom_utilisateur,
                    mot_de_passe, role, id_bureau, statut
            FROM utilisateur
            WHERE nom_utilisateur = ?
            LIMIT 1"
        );

        $requete->bind_param("s", $identifiant);
        $requete->execute();

        $utilisateur = $requete->get_result()->fetch_assoc();
        $requete->close();

        $connexionValide = (
                $utilisateur &&
                password_verify(
                        $mot_de_passe,
                        $utilisateur["mot_de_passe"]
                ) &&
                $utilisateur["statut"] === "actif" &&
                in_array(
                        $utilisateur["role"],
                        ["administrateur", "agent"],
                        true
                )
        );

        if ($connexionValide) {

            // Le mot de passe est correct.
            // La connexion n'est PAS encore considérée comme réussie.

            $_SESSION["2fa_user_id"] = $utilisateur["id_utilisateur"];

            // Nettoyer les anciennes tentatives après authentification primaire
            $supprimer = $connexion->prepare(
                    "DELETE FROM tentatives_connexion
                 WHERE nom_utilisateur = ? AND adresse_ip = ?"
            );

            $supprimer->bind_param("ss", $identifiant, $ip);
            $supprimer->execute();
            $supprimer->close();

            // Redirection vers la double authentification
            header("Location: verification_2fa.php");
            exit();

        } else {

            // Calcul des échecs
            $nombre = 1;

            if ($tentative) {

                if (
                        !empty($tentative["blocage_jusqua"]) &&
                        strtotime($tentative["blocage_jusqua"]) <= time()
                ) {
                    $nombre = 1;
                } else {
                    $nombre = (int)$tentative["nombre_echecs"] + 1;
                }
            }

            // Blocage de 3 minutes à partir de la cinquième tentative
            $blocage = null;

            if ($nombre >= 5) {
                $blocage = date("Y-m-d H:i:s", time() + 180);
            }

            if ($tentative) {

                $sql = $connexion->prepare(
                        "UPDATE tentatives_connexion
                     SET nombre_echecs = ?,
                         blocage_jusqua = ?,
                         derniere_tentative = NOW()
                     WHERE nom_utilisateur = ? AND adresse_ip = ?"
                );

                $sql->bind_param(
                        "isss",
                        $nombre,
                        $blocage,
                        $identifiant,
                        $ip
                );

            } else {

                $sql = $connexion->prepare(
                        "INSERT INTO tentatives_connexion
                    (nom_utilisateur, adresse_ip, nombre_echecs,
                     blocage_jusqua, derniere_tentative)
                    VALUES (?, ?, ?, ?, NOW())"
                );

                $sql->bind_param(
                        "ssis",
                        $identifiant,
                        $ip,
                        $nombre,
                        $blocage
                );
            }

            $sql->execute();
            $sql->close();

            // Enregistrer l'échec
            enregistrerEvenement(
                    $connexion,
                    $utilisateur["id_utilisateur"] ?? null,
                    $identifiant,
                    "connexion_echouee",
                    $ip
            );

            if ($nombre >= 5) {
                $message = "Compte temporairement bloqué. Réessayez dans 3 minutes.";
            } else {
                $reste = 5 - $nombre;

                $message = "Identifiant ou mot de passe incorrect. Il vous reste "
                        . $reste . " tentative(s).";
            }
        }
    }
}
?>


<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Connexion - Gestion des états civils</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #102f46, #164b75, #087e8b);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .conteneur {
            width: 100%;
            max-width: 950px;
            min-height: 540px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: white;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 15px 45px rgba(0,0,0,0.25);
        }

        .presentation {
            background: linear-gradient(150deg, #164b75, #103752);
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 45px 35px;
        }

        .logo {
            width: 95px;
            height: 95px;
            border: 2px solid rgba(255,255,255,0.7);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 43px;
            margin-bottom: 25px;
        }

        .presentation h1 {
            font-size: 27px;
            margin-bottom: 18px;
            line-height: 1.4;
        }

        .presentation p {
            font-size: 15px;
            line-height: 1.8;
            color: #e1edf5;
        }

        .separateur {
            width: 65px;
            height: 4px;
            background: #55c6c1;
            border-radius: 5px;
            margin: 22px auto;
        }

        .connexion {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 55px 45px;
        }

        .connexion h2 {
            color: #164b75;
            font-size: 27px;
            margin-bottom: 12px;
        }

        .description {
            color: #777;
            font-size: 14px;
            margin-bottom: 32px;
            line-height: 1.6;
        }

        .champ {
            margin-bottom: 22px;
        }

        .champ label {
            display: block;
            color: #263b50;
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 9px;
        }

        .champ input {
            width: 100%;
            padding: 14px 15px;
            border: 1px solid #d8e0e8;
            border-radius: 8px;
            outline: none;
            font-size: 15px;
            background: #f8fafc;
        }

        .champ input:focus {
            border-color: #087e8b;
            background: white;
            box-shadow: 0 0 0 3px rgba(8,126,139,0.12);
        }

        .password-container {
            position: relative;
            width: 100%;
        }

        .password-container input {
            padding-right: 50px;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            width: auto;
            padding: 5px;
            margin: 0;
            background: transparent;
            color: #164b75;
            border: none;
            box-shadow: none;
            font-size: 19px;
            cursor: pointer;
        }

        .toggle-password:hover {
            background: transparent;
            color: #087e8b;
            transform: translateY(-50%);
            box-shadow: none;
        }

        .bouton-connexion {
            width: 100%;
            padding: 15px;
            margin-top: 8px;
            border: none;
            border-radius: 8px;
            background: linear-gradient(135deg, #164b75, #087e8b);
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .bouton-connexion:hover {
            background: linear-gradient(135deg, #103752, #06636d);
        }

        .erreur {
            background: #fff0f0;
            color: #c62828;
            border-left: 4px solid #c62828;
            padding: 12px;
            margin-bottom: 22px;
            border-radius: 5px;
            font-size: 13px;
            line-height: 1.5;
        }

        .pied {
            text-align: center;
            color: #999;
            font-size: 12px;
            margin-top: 30px;
            line-height: 1.6;
        }

        @media(max-width:700px) {

            .conteneur {
                grid-template-columns: 1fr;
                max-width: 450px;
            }

            .presentation {
                padding: 30px 20px;
            }

            .logo {
                width: 70px;
                height: 70px;
                font-size: 32px;
                margin-bottom: 15px;
            }

            .presentation h1 {
                font-size: 22px;
            }

            .presentation p {
                font-size: 13px;
            }

            .separateur {
                margin: 15px auto;
            }

            .connexion {
                padding: 35px 25px;
            }

            .connexion h2 {
                font-size: 23px;
            }
        }

    </style>
</head>

<body>

<div class="conteneur">

    <section class="presentation">

        <div class="logo">⚖</div>

        <h1>Gestion des États Civils</h1>

        <div class="separateur"></div>

        <p>
            Bienvenue sur la plateforme de gestion
            des actes d'état civil de la commune.
        </p>

        <p style="margin-top:18px;">
            Une solution pour faciliter l'enregistrement
            et le suivi des actes de naissance et de décès.
        </p>

    </section>

    <main class="connexion">

        <h2>Bienvenue !</h2>

        <p class="description">
            Connectez-vous à votre espace de travail
            en renseignant vos identifiants.
        </p>

        <?php if ($message !== ""): ?>
            <div class="erreur">
                <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <div class="champ">

                <label for="nom_utilisateur">
                    Nom d'utilisateur
                </label>

                <input
                        type="text"
                        id="nom_utilisateur"
                        name="nom_utilisateur"
                        placeholder="Entrez votre identifiant"
                        value="<?php echo htmlspecialchars($identifiant, ENT_QUOTES, "UTF-8"); ?>"
                        autocomplete="username"
                        required
                >

            </div>

            <div class="champ">

                <label for="mot_de_passe">
                    Mot de passe
                </label>

                <div class="password-container">

                    <input
                            type="password"
                            id="mot_de_passe"
                            name="mot_de_passe"
                            placeholder="Entrez votre mot de passe"
                            autocomplete="current-password"
                            required
                    >

                    <button
                            type="button"
                            class="toggle-password"
                            onclick="togglePassword()"
                            id="toggleIcon"
                            aria-label="Afficher le mot de passe"
                            title="Afficher le mot de passe"
                    >
                        <i class="fa-regular fa-eye-slash"></i>
                    </button>

                </div>

            </div>

            <button type="submit" class="bouton-connexion">
                Se connecter →
            </button>

        </form>

        <div class="pied">
            Gestion des États Civils<br>
            Plateforme d'administration et de suivi
        </div>

    </main>

</div>

<script>

    function togglePassword() {

        const password = document.getElementById("mot_de_passe");
        const icon = document.getElementById("toggleIcon");

        if (password.type === "password") {

            password.type = "text";
            icon.innerHTML = '<i class="fa-regular fa-eye"></i>';
            icon.setAttribute("aria-label", "Masquer le mot de passe");
            icon.title = "Masquer le mot de passe";

        } else {

            password.type = "password";
            icon.innerHTML = '<i class="fa-regular fa-eye-slash"></i>';
            icon.setAttribute("aria-label", "Afficher le mot de passe");
            icon.title = "Afficher le mot de passe";
        }
    }

</script>

</body>
</html>
