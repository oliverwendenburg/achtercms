// Menü auf schmalen Bildschirmen ein- und ausklappen. Ohne JavaScript bleibt es einfach sichtbar.
const knopf = document.querySelector('.menue-knopf');
if (knopf) {
    document.documentElement.classList.add('js');
    knopf.hidden = false;
    knopf.addEventListener('click', () => knopf.setAttribute('aria-expanded', knopf.getAttribute('aria-expanded') !== 'true'));
}
