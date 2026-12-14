
<?php
session_start();

require_once "connexion.php";

// ==========================================
// PROTECTION : ADMINISTRATEUR UNIQUEMENT
// ==========================================

if (
        !isset($_SESSION['id_utilisateur']) ||
        !isset($_SESSION['role']) ||
        $_SESSION['role'] !== 'administrateur'
) {
    http_response_code(403);
    exit("Accès refusé : cette page est réservée à l'administrateur.");
}

// ==========================================
// FONCTION DE SÉCURISATION
// ==========================================

function securiser($valeur) {
    return htmlspecialchars(
            (string)$valeur,
            ENT_QUOTES,
            "UTF-8"
    );
}

// ==========================================
// RÉCUPÉRATION DES ÉVÉNEMENTS
// ==========================================

$sql = $connexion->prepare(
        "SELECT
        j.id_utilisateur,
        j.nom_utilisateur,
        u.nom,
        u.prenom,
        j.evenement,
        j.adresse_ip,
        j.date_heure

     FROM journal_connexions j

     LEFT JOIN utilisateur u
        ON j.id_utilisateur = u.id_utilisateur

     ORDER BY j.date_heure DESC

     LIMIT 200"
);

$sql->execute();

$resultat = $sql->get_result();

// ==========================================
// COMPTER LES ÉVÉNEMENTS
// ==========================================

$statistiques = [
        'connexion_reussie' => 0,
        'connexion_echouee' => 0,
        'connexion_bloquee' => 0,
        'code_2fa_incorrect' => 0
];

$compte = $connexion->query(
        "SELECT evenement, COUNT(*) AS total
     FROM journal_connexions
     GROUP BY evenement"
);

while ($ligneStat = $compte->fetch_assoc()) {

    if (isset($statistiques[$ligneStat['evenement']])) {
        $statistiques[$ligneStat['evenement']] =
                (int)$ligneStat['total'];
    }
}

// ==========================================
// LIBELLÉS DES ÉVÉNEMENTS
// ==========================================

$evenements = [

        'connexion_reussie' => [
                'label' => 'Connexion réussie',
                'classe' => 'succes'
        ],

        'connexion_echouee' => [
                'label' => 'Échec de connexion',
                'classe' => 'echec'
        ],

        'connexion_bloquee' => [
                'label' => 'Connexion bloquée',
                'classe' => 'bloque'
        ],

        'code_2fa_incorrect' => [
                'label' => 'Échec de double authentification',
                'classe' => 'bloque'
        ]

];

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Alertes de sécurité</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            margin: 0;
            padding: 25px;
            color: #263b50;
        }

        .conteneur {
            max-width: 1400px;
            margin: auto;
        }

        .retour {
            display: inline-block;
            margin-bottom: 20px;
            padding: 12px 20px;
            background: #164b75;
            color: white;
            text-decoration: none;
            border-radius: 7px;
        }

        .retour:hover {
            background: #087e8b;
        }

        .entete {
            background: linear-gradient(135deg, #164b75, #087e8b);
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .entete h1 {
            margin: 0 0 12px;
            font-size: 30px;
        }

        .entete p {
            line-height: 1.6;
        }

        .statistiques {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .stat {
            background: white;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
            border-left: 5px solid #164b75;
        }

        .stat h3 {
            font-size: 14px;
            color: #687789;
            margin: 0 0 12px;
        }

        .stat strong {
            font-size: 30px;
            color: #164b75;
        }

        .carte {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
            overflow-x: auto;
        }

        .carte h2 {
            margin-top: 0;
            color: #164b75;
        }

        .description {
            color: #777;
            margin-bottom: 25px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e8edf2;
            font-size: 14px;
        }

        th {
            background: #edf3f7;
            color: #164b75;
        }

        tbody tr:hover {
            background: #f8fafc;
        }

        .badge {
            padding: 7px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }

        .succes {
            background: #e2f5e9;
            color: #16743b;
        }

        .echec {
            background: #fff0e0;
            color: #b45a00;
        }

        .bloque {
            background: #ffe5e5;
            color: #c62828;
        }

        .vide {
            text-align: center;
            padding: 35px;
            color: #777;
        }

        .utilisateur {
            font-weight: bold;
            color: #263b50;
        }

        @media(max-width: 900px) {

            .statistiques {
                grid-template-columns: repeat(2, 1fr);
            }

        }

        @media(max-width: 500px) {

            body {
                padding: 12px;
            }

            .statistiques {
                grid-template-columns: 1fr;
            }

            .entete h1 {
                font-size: 23px;
            }

        }

    </style>

</head>

<body>

<div class="conteneur">

    <!-- RETOUR AU TABLEAU DE BORD -->

    <a href="tableau_bord.php" class="retour">
        ← Retour au tableau de bord
    </a>

    <!-- EN-TÊTE -->

    <div class="entete">

        <h1>🔔 Alertes de sécurité</h1>

        <p>
            Surveillance des connexions et des tentatives
            d'accès à la plateforme.
        </p>

    </div>

    <!-- STATISTIQUES -->

    <div class="statistiques">

        <div class="stat">

            <h3>Connexions réussies</h3>

            <strong>
                <?= $statistiques['connexion_reussie'] ?>
            </strong>

        </div>

        <div class="stat">

            <h3>Échecs de connexion</h3>

            <strong>
                <?= $statistiques['connexion_echouee'] ?>
            </strong>

        </div>

        <div class="stat">

            <h3>Connexions bloquées</h3>

            <strong>
                <?= $statistiques['connexion_bloquee'] ?>
            </strong>

        </div>

        <div class="stat">

            <h3>Échecs 2FA</h3>

            <strong>
                <?= $statistiques['code_2fa_incorrect'] ?>
            </strong>

        </div>

    </div>

    <!-- HISTORIQUE -->

    <div class="carte">

        <h2>Historique des connexions</h2>

        <p class="description">
            Les 200 derniers événements enregistrés sur la plateforme.
        </p>

        <table>

            <thead>

            <tr>

                <th>Utilisateur</th>

                <th>Identifiant</th>

                <th>Événement</th>

                <th>Date</th>

                <th>Heure</th>

                <th>Adresse IP</th>

            </tr>

            </thead>

            <tbody>

            <?php if ($resultat->num_rows > 0): ?>

                <?php while ($ligne = $resultat->fetch_assoc()): ?>

                    <?php

                    // Nom complet de l'utilisateur
                    if ($ligne['nom'] !== null) {

                        $nomComplet = $ligne['prenom']
                                . " "
                                . $ligne['nom'];

                    } else {

                        $nomComplet = "Utilisateur non identifié";

                    }

                    // Identifier le type d'événement
                    $type = $evenements[$ligne['evenement']]
                            ?? [
                                    'label' => 'Événement inconnu',
                                    'classe' => 'echec'
                            ];

                    $timestamp = strtotime($ligne['date_heure']);

                    ?>

                    <tr>

                        <td class="utilisateur">
                            <?= securiser($nomComplet) ?>
                        </td>

                        <td>
                            <?= securiser($ligne['nom_utilisateur']) ?>
                        </td>

                        <td>

                            <span class="badge <?= securiser($type['classe']) ?>">

                                <?= securiser($type['label']) ?>

                            </span>

                        </td>

                        <td>
                            <?= $timestamp ? date("d/m/Y", $timestamp) : "-" ?>
                        </td>

                        <td>
                            <?= $timestamp ? date("H:i:s", $timestamp) : "-" ?>
                        </td>

                        <td>
                            <?= securiser($ligne['adresse_ip']) ?>
                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>

                    <td colspan="6" class="vide">

                        Aucun événement enregistré pour le moment.

                    </td>

                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>

</html>

<?php

$sql->close();
$connexion->close();

?>
