<?php
require __DIR__ . '/commun.php';

$ok = connecte();
session_write_close(); // pour charger plusieurs vignettes en même temps
if (!$ok) { http_response_code(403); exit; }

// Sans téléchargement : la photo ne s'affiche que dans la galerie, pas ouverte seule dans un onglet.
if (!TELECHARGEMENT && ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? 'image') !== 'image') { http_response_code(403); exit; }

$album  = (string)($_GET['a'] ?? '');
$numero = (string)($_GET['n'] ?? '');
$taille = ($_GET['t'] ?? '') === 'mini' ? 'mini' : 'grand';
if (!isset(ALBUMS[$album]) || !preg_match('/^\d{5}$/', $numero)) { http_response_code(404); exit; }

$fichier = __DIR__ . "/prive/$album/$taille/$numero.jpg";
if (!is_file($fichier)) { http_response_code(404); exit; }

header('Content-Type: image/jpeg');
header('Content-Length: ' . filesize($fichier));
header('Cache-Control: private, max-age=604800');
header_remove('Pragma');
header_remove('Expires');
if (TELECHARGEMENT && isset($_GET['telecharger'])) {
    header("Content-Disposition: attachment; filename=\"Eunice-Eugene-$album-$numero.jpg\"");
}
readfile($fichier);
