<?php
// Réglages partagés entre la page et l'envoi des photos.
const ALBUMS = [
    'coutumier' => ['Coutumier', '20 novembre 2026'],
    'ceremonie' => ['Cérémonie', '21 novembre 2026'],
    'soiree'    => ['Soirée', '21 novembre 2026'],
];

session_name('ee_photos');
session_set_cookie_params([
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
header('X-Robots-Tag: noindex, nofollow, noimageindex');

function mot_de_passe(): ?string {
    $f = __DIR__ . '/config.php';
    $mdp = is_file($f) ? require $f : null;
    return (is_string($mdp) && $mdp !== '' && $mdp !== 'A-CHANGER') ? $mdp : null;
}

// La session est liée au mot de passe : le changer déconnecte tout le monde.
function connecte(): bool {
    $mdp = mot_de_passe();
    return $mdp !== null && hash_equals(hash('sha256', $mdp), $_SESSION['acces'] ?? '');
}
