<?php
// Réglages partagés entre la page et l'envoi des photos.
const TELECHARGEMENT = false; // passer à true pour proposer « Télécharger »
const ALBUMS = [
    'coutumier' => ['Coutumier', '20 novembre 2026'],
    'ceremonie' => ['Cérémonie', '21 novembre 2026'],
    'soiree'    => ['Soirée', '21 novembre 2026'],
    'couple'    => ['Préparatifs & couple', '21 novembre 2026'],
];
const ALBUM_RESERVE = 'couple'; // visible uniquement avec le second mot de passe

// Numéros des photos réservées : refusées dans les autres albums,
// même si d'anciennes copies sont restées sur le serveur.
const NUMEROS_RESERVES = [[214, 252], [432, 437], [457, 498], [504, 504]];

function est_reservee(string $numero): bool {
    foreach (NUMEROS_RESERVES as [$debut, $fin]) {
        if ((int)$numero >= $debut && (int)$numero <= $fin) return true;
    }
    return false;
}

// Toujours en https, pour que le mot de passe ne circule jamais en clair (sauf en essai local).
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
if (!$https && preg_match('/(^|\.)maison-ee\.be$/i', $_SERVER['HTTP_HOST'] ?? '')) {
    header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], true, 301);
    exit;
}

session_name('ee_photos');
session_set_cookie_params([
    'path'     => '/',
    'secure'   => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
header('X-Robots-Tag: noindex, nofollow, noimageindex');

// config.php : premier mot de passe. config-complet.php : second mot de passe (accès à tout).
function mot_de_passe(string $fichier): ?string {
    $f = __DIR__ . '/' . $fichier;
    $mdp = is_file($f) ? require $f : null;
    return (is_string($mdp) && $mdp !== '' && $mdp !== 'A-CHANGER') ? $mdp : null;
}

// 0 = pas connecté, 1 = premier mot de passe, 2 = accès à tout.
// La session est liée au mot de passe : le changer déconnecte ceux qui l'utilisaient.
function niveau(): int {
    static $connus = null;
    $connus = $connus ?? [mot_de_passe('config.php'), mot_de_passe('config-complet.php')];
    [$premier, $second] = $connus;
    $acces = $_SESSION['acces'] ?? '';
    // Deux mots de passe identiques n'ouvrent jamais l'album réservé.
    if ($second !== null && $second !== $premier && hash_equals(hash('sha256', $second), $acces)) return 2;
    if ($premier !== null && hash_equals(hash('sha256', $premier), $acces)) return 1;
    return 0;
}

function album_autorise(string $album, int $niveau): bool {
    return isset(ALBUMS[$album]) && $niveau >= ($album === ALBUM_RESERVE ? 2 : 1);
}
