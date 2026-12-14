
<?php
session_start();

require_once "connexion.php";
require_once "totp.php";

// Vérifier que l'utilisateur a déjà validé son mot de passe
if (!isset($_SESSION['2fa_user_id'])) {
    header("Location: login.php");
    exit();
}

$id_user = (int) $_SESSION['2fa_user_id'];

$erreur = "";
$ip = $_SERVER['REMOTE_ADDR'] ?? 'inconnue';

// Fonction d'enregistrement des événements
function enregistrerEvenement2FA($connexion, $id, $username, $evenement, $ip) {

    $sql = $connexion->prepare(
            "INSERT INTO journal_connexions
        (id_utilisateur, nom_utilisateur, evenement, adresse_ip)
        VALUES (?, ?, ?, ?)"
    );

    $sql->bind_param(
            "isss",
            $id,
            $username,
            $evenement,
            $ip
    );

    $sql->execute();
    $sql->close();
}

// Récupérer les informations de l'utilisateur
$stmt = $connexion->prepare(
        "SELECT nom, prenom, nom_utilisateur, role,
            id_bureau, secret_2fa, statut
     FROM utilisateur
     WHERE id_utilisateur = ?
     LIMIT 1"
);

$stmt->bind_param("i", $id_user);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Vérifier que le compte existe et est actif
if (
        !$user ||
        $user['statut'] !== 'actif' ||
        !in_array($user['role'], ['administrateur', 'agent'], true)
) {
    unset($_SESSION['2fa_user_id']);
    header("Location: login.php");
    exit();
}

// Générer une clé secrète lors de la première configuration
if (empty($user['secret_2fa'])) {

    $secret = genererSecret2FA();

    $upd = $connexion->prepare(
            "UPDATE utilisateur
         SET secret_2fa = ?
         WHERE id_utilisateur = ?"
    );

    $upd->bind_param("si", $secret, $id_user);
    $upd->execute();
    $upd->close();

    $user['secret_2fa'] = $secret;

    // Garder l'affichage du QR Code pendant la configuration
    $_SESSION['2fa_setup_pending'] = true;
}

// Afficher le QR Code tant que la première validation n'a pas réussi
$premier_enregistrement = !empty($_SESSION['2fa_setup_pending']);

// Vérification du code Google Authenticator
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $code = trim($_POST['code_2fa'] ?? '');

    if (
            preg_match('/^[0-9]{6}$/', $code) &&
            verifierCode2FA($user['secret_2fa'], $code)
    ) {

        // Régénérer l'identifiant de session
        session_regenerate_id(true);

        // Créer la session définitive
        $_SESSION['id_utilisateur'] = $id_user;
        $_SESSION['nom'] = $user['nom'];
        $_SESSION['prenom'] = $user['prenom'];
        $_SESSION['nom_utilisateur'] = $user['nom_utilisateur'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['id_bureau'] = $user['id_bureau'];

        // Enregistrer la connexion réussie
        enregistrerEvenement2FA(
                $connexion,
                $id_user,
                $user['nom_utilisateur'],
                'connexion_reussie',
                $ip
        );

        // Supprimer les données temporaires
        unset($_SESSION['2fa_user_id']);
        unset($_SESSION['2fa_setup_pending']);

        // Accéder au tableau de bord
        header("Location: tableau_bord.php");
        exit();

    } else {

        // Enregistrer le code 2FA incorrect
        enregistrerEvenement2FA(
                $connexion,
                $id_user,
                $user['nom_utilisateur'],
                'code_2fa_incorrect',
                $ip
        );

        $erreur = "Code à 6 chiffres incorrect ou expiré. Veuillez réessayer.";
    }
}

// Génération du QR Code Google Authenticator
$otpauth = "otpauth://totp/EtatCivil:"
        . urlencode($user['nom_utilisateur'])
        . "?secret=" . urlencode($user['secret_2fa'])
        . "&issuer=" . urlencode("EtatCivil")
        . "&algorithm=SHA1&digits=6&period=30";

$qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=220x220&data="
        . urlencode($otpauth);

function securiser2FA($valeur) {
    return htmlspecialchars((string)$valeur, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Authentification à deux facteurs</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #102f46, #164b75, #087e8b);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0;
            padding: 20px;
        }

        .card {
            background: white;
            padding: 35px;
            border-radius: 14px;
            box-shadow: 0 10px 35px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 430px;
            text-align: center;
        }

        h2 {
            color: #164b75;
            margin-bottom: 12px;
        }

        .description {
            color: #666;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 22px;
        }

        .qr {
            margin: 15px auto;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            max-width: 240px;
        }

        .qr img {
            max-width: 100%;
            display: block;
            margin: auto;
        }

        .secret {
            background: #edf3f7;
            padding: 12px;
            border-radius: 6px;
            font-size: 13px;
            word-break: break-all;
            margin: 15px 0;
        }

        input {
            width: 100%;
            padding: 14px;
            font-size: 22px;
            text-align: center;
            letter-spacing: 7px;
            border: 1px solid #ccc;
            border-radius: 7px;
            margin: 15px 0;
        }

        input:focus {
            outline: none;
            border-color: #087e8b;
        }

        button {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #164b75, #087e8b);
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            opacity: 0.9;
        }

        .erreur {
            background: #fee2e2;
            color: #b91c1c;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 13px;
        }

        .info {
            background: #e8f4ff;
            color: #164b75;
            padding: 12px;
            border-radius: 6px;
            font-size: 13px;
            line-height: 1.5;
            margin-bottom: 15px;
        }
    </style>

</head>

<body>

<div class="card">

    <h2>Authentification 2FA</h2>

    <p class="description">
        Bienvenue
        <strong>
            <?= securiser2FA($user['prenom'] . ' ' . $user['nom']) ?>
        </strong>.
        Veuillez confirmer votre identité.
    </p>

    <?php if ($premier_enregistrement): ?>

        <div class="info">
            Première configuration : scannez ce QR Code
            avec Google Authenticator.
        </div>

        <div class="qr">
            <img
                    src="<?= securiser2FA($qrUrl) ?>"
                    alt="QR Code Google Authenticator"
            >
        </div>

        <div class="secret">
            <strong>Clé secrète :</strong><br>
            <?= securiser2FA($user['secret_2fa']) ?>
        </div>

        <p class="description">
            Après le scan, saisissez le code à 6 chiffres
            affiché dans votre application.
        </p>

    <?php else: ?>

        <p class="description">
            Ouvrez Google Authenticator et saisissez
            le code à 6 chiffres associé à votre compte.
        </p>

    <?php endif; ?>

    <?php if ($erreur !== ''): ?>

        <div class="erreur">
            <?= securiser2FA($erreur) ?>
        </div>

    <?php endif; ?>

    <form method="POST" action="verification_2fa.php">

        <input
                type="text"
                name="code_2fa"
                placeholder="000000"
                maxlength="6"
                pattern="[0-9]{6}"
                inputmode="numeric"
                autocomplete="one-time-code"
                required
                autofocus
        >

        <button type="submit">
            Valider et accéder au portail
        </button>

    </form>

</div>

</body>
</html>
