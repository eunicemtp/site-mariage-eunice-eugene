<?php
require __DIR__ . '/commun.php';

$niveau = niveau();
session_write_close(); // pour charger plusieurs vignettes en même temps
if ($niveau === 0) { http_response_code(403); exit; }

// Sans téléchargement : un fichier ne s'affiche que dans la galerie, pas ouvert seul dans un onglet.
if (!TELECHARGEMENT && in_array($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '', ['document', 'iframe', 'frame', 'embed', 'object'], true)) {
    http_response_code(403); exit;
}

const TYPES = [
    'mini'    => ['jpg', 'image/jpeg'],   // vignette d'une photo
    'grand'   => ['jpg', 'image/jpeg'],   // photo en grand
    'affiche' => ['jpg', 'image/jpeg'],   // vignette d'une vidéo
    'video'   => ['mp4', 'video/mp4'],
];
$album  = (string)($_GET['a'] ?? '');
$numero = (string)($_GET['n'] ?? '');
$taille = (string)($_GET['t'] ?? 'grand');
if (!isset(ALBUMS[$album], TYPES[$taille]) || !preg_match('/^\d{5}$/', $numero)) { http_response_code(404); exit; }
if (!album_autorise($album, $niveau)) { http_response_code(403); exit; }
$photo = $taille === 'mini' || $taille === 'grand';
if ($photo && $album !== ALBUM_RESERVE && est_reservee($numero)) { http_response_code(404); exit; }

[$extension, $mime] = TYPES[$taille];
$fichier = __DIR__ . "/prive/$album/$taille/$numero.$extension";
if (!is_file($fichier)) { http_response_code(404); exit; }

$total = filesize($fichier);
$debut = 0;
$fin = $total - 1;

header("Content-Type: $mime");
header('Accept-Ranges: bytes');
header('Cache-Control: ' . ($album === ALBUM_RESERVE ? 'private, no-store' : 'private, max-age=604800'));
header_remove('Pragma');
header_remove('Expires');
if (TELECHARGEMENT && $taille === 'grand' && isset($_GET['telecharger'])) {
    header("Content-Disposition: attachment; filename=\"Eunice-Eugene-$album-$numero.jpg\"");
}

// Lecture par morceaux : indispensable pour les vidéos sur iPhone et pour avancer dans la lecture.
if (preg_match('/^bytes=(\d*)-(\d*)$/', $_SERVER['HTTP_RANGE'] ?? '', $m) && ($m[1] !== '' || $m[2] !== '')) {
    if ($m[1] === '') {
        $debut = max(0, $total - (int)$m[2]);
    } else {
        $debut = (int)$m[1];
        if ($m[2] !== '') $fin = min($fin, (int)$m[2]);
    }
    if ($debut > $fin) { http_response_code(416); header("Content-Range: bytes */$total"); exit; }
    http_response_code(206);
    header("Content-Range: bytes $debut-$fin/$total");
}
$reste = $fin - $debut + 1;
header("Content-Length: $reste");

set_time_limit(0);
while (ob_get_level()) ob_end_clean();
$f = fopen($fichier, 'rb');
fseek($f, $debut);
while ($reste > 0 && !feof($f) && !connection_aborted()) {
    $bloc = fread($f, min(262144, $reste));
    echo $bloc;
    flush();
    $reste -= strlen($bloc);
}
fclose($f);
