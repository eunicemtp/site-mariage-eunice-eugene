(() => {
  const grille = document.getElementById('grille');
  const boite = document.getElementById('visionneuse');
  const grande = document.getElementById('grande');
  const onglets = [...document.querySelectorAll('.onglets button')];
  let album, position = 0;

  const url = (n, taille) => `photo.php?a=${album}&n=${n}&t=${taille}`;

  function afficher(cle) {
    album = cle;
    onglets.forEach(b => b.setAttribute('aria-pressed', b.dataset.album === cle));
    document.getElementById('dateAlbum').textContent = ALBUMS[cle].date;
    grille.replaceChildren(...ALBUMS[cle].photos.map((n, i) => {
      const bouton = document.createElement('button');
      bouton.type = 'button';
      const img = document.createElement('img');
      img.loading = 'lazy';
      img.draggable = false;
      img.src = url(n, 'mini');
      img.alt = `${ALBUMS[cle].titre}, photo ${i + 1}`;
      bouton.append(img);
      bouton.onclick = () => ouvrir(i);
      return bouton;
    }));
  }

  function ouvrir(i) {
    const photos = ALBUMS[album].photos;
    position = (i + photos.length) % photos.length;
    const n = photos[position];
    grande.src = url(n, 'grand');
    grande.alt = `${ALBUMS[album].titre}, photo ${position + 1}`;
    document.getElementById('compteur').textContent = `${position + 1} / ${photos.length}`;
    const lien = document.getElementById('telecharger');
    if (lien) lien.href = url(n, 'grand') + '&telecharger=1';
    boite.hidden = false;
    document.body.classList.add('fige');
  }

  function fermer() {
    boite.hidden = true;
    grande.removeAttribute('src');
    document.body.classList.remove('fige');
  }

  onglets.forEach(b => b.onclick = () => afficher(b.dataset.album));
  boite.querySelector('.fermer').onclick = fermer;
  boite.querySelector('.prec').onclick = () => ouvrir(position - 1);
  boite.querySelector('.suiv').onclick = () => ouvrir(position + 1);
  boite.onclick = e => { if (e.target === boite) fermer(); };
  document.addEventListener('keydown', e => {
    if (boite.hidden) return;
    if (e.key === 'Escape') fermer();
    if (e.key === 'ArrowLeft') ouvrir(position - 1);
    if (e.key === 'ArrowRight') ouvrir(position + 1);
  });
  let depart = null;
  boite.addEventListener('touchstart', e => depart = e.touches.length === 1 ? e.touches[0].clientX : null, { passive: true });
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
    ['contextmenu', 'dragstart'].forEach(type => document.addEventListener(type, e => e.preventDefault()));
    document.addEventListener('keydown', e => {
      if ((e.metaKey || e.ctrlKey) && ['s', 'p'].includes(e.key.toLowerCase())) e.preventDefault();
    });
  }

  afficher(Object.keys(ALBUMS)[0]);
})();
