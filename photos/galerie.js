(() => {
  const grille = document.getElementById('grille');
  const boite = document.getElementById('visionneuse');
  const grande = document.getElementById('grande');
  const film = document.getElementById('film');
  const choixType = document.getElementById('types');
  const onglets = [...document.querySelectorAll('.onglets button')];
  let album, type, position = 0;

  const url = (n, taille) => `photo.php?a=${album}&n=${n}&t=${taille}`;
  const nom = () => type === 'videos' ? 'vidéo' : 'photo';

  function afficher(cle, voulu = 'photos') {
    album = cle;
    const a = ALBUMS[cle];
    type = a[voulu].length ? voulu : (voulu === 'photos' ? 'videos' : 'photos');
    onglets.forEach(b => b.setAttribute('aria-pressed', b.dataset.album === cle));
    document.getElementById('dateAlbum').textContent = a.date;

    // Choix Photos / Vidéos, seulement quand l'album contient les deux
    const boutons = a.photos.length && a.videos.length ? ['photos', 'videos'] : [];
    choixType.replaceChildren(...boutons.map(t => {
      const b = document.createElement('button');
      b.type = 'button';
      b.textContent = `${t === 'videos' ? 'Vidéos' : 'Photos'} (${a[t].length})`;
      b.setAttribute('aria-pressed', t === type);
      b.onclick = () => afficher(cle, t);
      return b;
    }));

    grille.replaceChildren(...a[type].map((n, i) => {
      const bouton = document.createElement('button');
      bouton.type = 'button';
      const img = document.createElement('img');
      img.loading = 'lazy';
      img.draggable = false;
      img.src = url(n, type === 'videos' ? 'affiche' : 'mini');
      img.alt = `${a.titre}, ${nom()} ${i + 1}`;
      bouton.append(img);
      if (type === 'videos') bouton.classList.add('est-video');
      bouton.onclick = () => ouvrir(i);
      return bouton;
    }));
  }

  function arreterFilm() {
    film.pause();
    film.removeAttribute('src');
    film.removeAttribute('poster');
    film.load();
  }

  function ouvrir(i) {
    const liste = ALBUMS[album][type];
    position = (i + liste.length) % liste.length;
    const n = liste[position];
    const video = type === 'videos';
    arreterFilm();
    grande.hidden = video;
    film.hidden = !video;
    if (video) {
      grande.removeAttribute('src');
      film.poster = url(n, 'affiche');
      film.src = url(n, 'video');
      film.play().catch(() => {});  // certains téléphones demandent un toucher
    } else {
      grande.src = url(n, 'grand');
      grande.alt = `${ALBUMS[album].titre}, photo ${position + 1}`;
    }
    document.getElementById('compteur').textContent = `${position + 1} / ${liste.length}`;
    const lien = document.getElementById('telecharger');
    if (lien) { lien.hidden = video; lien.href = url(n, 'grand') + '&telecharger=1'; }
    boite.hidden = false;
    document.body.classList.add('fige');
  }

  function fermer() {
    boite.hidden = true;
    arreterFilm();
    grande.removeAttribute('src');
    document.body.classList.remove('fige');
  }

  onglets.forEach(b => b.onclick = () => afficher(b.dataset.album, type));
  boite.querySelector('.fermer').onclick = fermer;
  boite.querySelector('.prec').onclick = () => ouvrir(position - 1);
  boite.querySelector('.suiv').onclick = () => ouvrir(position + 1);
  boite.onclick = e => { if (e.target === boite) fermer(); };
  document.addEventListener('keydown', e => {
    if (boite.hidden) return;
    if (e.key === 'Escape') fermer();
    if (e.target === film) return;  // les flèches avancent alors dans la vidéo
    if (e.key === 'ArrowLeft') ouvrir(position - 1);
    if (e.key === 'ArrowRight') ouvrir(position + 1);
  });
  let depart = null;
  boite.addEventListener('touchstart', e => depart = e.touches.length === 1 && e.target !== film ? e.touches[0].clientX : null, { passive: true });
  boite.addEventListener('touchend', e => {
    if (depart === null) return;
    const ecart = e.changedTouches[0].clientX - depart;
    if (Math.abs(ecart) > 50) ouvrir(position + (ecart < 0 ? 1 : -1));
    depart = null;
  });

  // Freine la copie : pas de clic droit, d'appui long, de glisser ni d'enregistrement de la page.
  // Une capture d'écran, elle, ne peut pas être empêchée par un site web.
  if (!document.getElementById('telecharger')) {
    grande.draggable = false;
    document.body.classList.add('protege');
    ['contextmenu', 'dragstart'].forEach(t => document.addEventListener(t, e => e.preventDefault()));
    document.addEventListener('keydown', e => {
      if ((e.metaKey || e.ctrlKey) && ['s', 'p'].includes(e.key.toLowerCase())) e.preventDefault();
    });
  }

  afficher(Object.keys(ALBUMS)[0]);
})();
