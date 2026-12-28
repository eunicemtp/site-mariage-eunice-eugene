<?php
require __DIR__ . '/commun.php';

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['quitter'])) {
        $_SESSION = [];
        session_destroy();
        header('Location: ./');
        exit;
    }
    $saisi = trim((string)($_POST['mdp'] ?? ''));
    foreach (['config-complet.php', 'config.php'] as $fichier) {
        $mdp = mot_de_passe($fichier);
        if ($mdp !== null && hash_equals($mdp, $saisi)) {
            session_regenerate_id(true);
            $_SESSION['acces'] = hash('sha256', $mdp);
            header('Location: ./');
            exit;
        }
    }
    sleep(2); // ralentit les essais répétés
    $erreur = 'Mot de passe incorrect.';
}

if (mot_de_passe('config.php') === null && mot_de_passe('config-complet.php') === null) $erreur = 'La galerie n’est pas encore ouverte.';
if (!is_file(__DIR__ . '/prive/.htaccess')) $erreur = 'Galerie fermée : le fichier prive/.htaccess manque sur le serveur.';
$niveau = niveau();
$ouvert = $niveau > 0 && is_file(__DIR__ . '/prive/.htaccess');

$albums = [];
if ($ouvert) {
    foreach (ALBUMS as $cle => [$titre, $date]) {
        if (!album_autorise($cle, $niveau)) continue;
        $photos = array_map(fn($f) => basename($f, '.jpg'), glob(__DIR__ . "/prive/$cle/mini/*.jpg") ?: []);
        if ($cle !== ALBUM_RESERVE) $photos = array_values(array_filter($photos, fn($n) => !est_reservee($n)));
        $photos = array_values(preg_grep('/^\d{5}$/', $photos)); // ignore les fichiers non numérotés
        sort($photos);
        $videos = array_map(fn($f) => basename($f, '.mp4'), glob(__DIR__ . "/prive/$cle/video/*.mp4") ?: []);
        $videos = array_values(preg_grep('/^\d{5}$/', $videos));
        sort($videos);
        $albums[$cle] = ['titre' => $titre, 'date' => $date, 'photos' => $photos, 'videos' => $videos];
    }
}
header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Nos photos et vidéos — Eunice &amp; Eugène</title>
<link rel="icon" type="image/svg+xml" href="../images/logo.svg">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Jost:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="galerie.css?v=5">
</head>
<body>
<header class="entete">
  <img src="../images/logo.svg" alt="Eunice &amp; Eugène">
  <h1>Nos photos et vidéos</h1>
  <p>Eunice &amp; Eugène · 20 et 21 novembre 2026</p>
</header>

<?php if (!$ouvert): ?>
<main class="porte">
  <form method="post">
    <label for="mdp">Cet espace est privé. Entrez le mot de passe.</label>
    <input type="password" id="mdp" name="mdp" required autofocus autocomplete="current-password">
    <button type="submit">Entrer</button>
    <?php if ($erreur): ?><p class="erreur" role="alert"><?= htmlspecialchars($erreur) ?></p><?php endif; ?>
  </form>
</main>
<?php else: ?>
<nav class="onglets">
  <?php foreach ($albums as $cle => $a): ?>
  <button type="button" data-album="<?= $cle ?>"><?= $a['titre'] ?> <small><?= count($a['photos']) ?></small></button>
  <?php endforeach; ?>
</nav>
<p class="date-album" id="dateAlbum"></p>
<div class="types" id="types"></div>
<main class="grille" id="grille"></main>

<div class="visionneuse" id="visionneuse" hidden role="dialog" aria-modal="true" aria-label="Affichage en grand">
  <button type="button" class="fermer" aria-label="Fermer">✕</button>
  <button type="button" class="prec" aria-label="Précédent">‹</button>
  <img id="grande" alt="">
  <video id="film" controls playsinline controlslist="nodownload noremoteplayback" disablepictureinpicture disableremoteplayback hidden></video>
  <button type="button" class="suiv" aria-label="Suivant">›</button>
  <div class="barre"><span id="compteur"></span><?php if (TELECHARGEMENT): ?><a id="telecharger">Télécharger</a><?php endif; ?></div>
</div>

<form method="post" class="quitter"><button name="quitter" value="1">Se déconnecter</button></form>
<script>const ALBUMS = <?= json_encode($albums, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
<script src="galerie.js?v=3"></script>
<?php endif; ?>
</body>
</html>
