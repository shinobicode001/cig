<?php
// totp.php - Gestion de l'authentification TOTP (RFC 6238)

function genererSecret2FA($longueur = 16) {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; // Jeu de caractères Base32
    $secret = '';
    for ($i = 0; $i < $longueur; $i++) {
        $secret .= $alphabet[random_int(0, 31)];
    }
    return $secret;
}

function decoderBase32($secret) {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $secret = strtoupper(str_replace('=', '', $secret));
    $binaire = '';
    foreach (str_split($secret) as $caractere) {
        $index = strpos($alphabet, $caractere);
        if ($index !== false) {
            $binaire .= str_pad(decbin($index), 5, '0', STR_PAD_LEFT);
        }
    }
    $resultat = '';
    foreach (str_split($binaire, 8) as $octet) {
        if (strlen($octet) === 8) {
            $resultat .= chr(bindec($octet));
        }
    }
    return $resultat;
}

function verifierCode2FA($secret, $codeSaisi) {
    $cle = decoderBase32($secret);
    $tempsActuel = floor(time() / 30);

    // Tolérance de +/- 30 secondes en cas de léger décalage d'horloge
    for ($decalage = -1; $decalage <= 1; $decalage++) {
        $compteur = pack('N*', 0) . pack('N*', $tempsActuel + $decalage);
        $hash = hash_hmac('sha1', $compteur, $cle, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $valeur = (
                ((ord($hash[$offset]) & 0x7F) << 24) |
                ((ord($hash[$offset + 1]) & 0xFF) << 16) |
                ((ord($hash[$offset + 2]) & 0xFF) << 8) |
                (ord($hash[$offset + 3]) & 0xFF)
            ) % 1000000;

        $codeValide = str_pad((string)$valeur, 6, '0', STR_PAD_LEFT);
        if (hash_equals($codeValide, trim($codeSaisi))) {
            return true;
        }
    }
    return false;
}
?>

