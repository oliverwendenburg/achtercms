// Bilder groß anzeigen mit dem eingebauten <dialog>: Pfeile und Pfeiltasten blättern, Klick oder Esc schließt
const box = document.getElementById('zoom');
let links = [], at = 0;
function show(n) {
    at = (n + links.length) % links.length;
    const a = links[at], text = a.querySelector('img').alt;
    box.querySelector('img').src = a.href;
    box.querySelector('img').alt = text;
    box.querySelector('figcaption').textContent = text;
}
document.addEventListener('click', e => {
    const a = e.target.closest('a[data-zoom]');
    if (!a) return;
    e.preventDefault();
    // jedes Bild nur einmal; steht es im Text und in der Galerie, zählt der Platz in der Galerie
    links = [...new Map([...document.querySelectorAll('a[data-zoom]')].reverse().map(x => [x.href, x])).values()].reverse();
    show(links.findIndex(x => x.href === a.href));
    box.classList.toggle('einzeln', links.length < 2);
    box.showModal();
});
box.addEventListener('click', e => {
    const step = e.target.closest('[data-weiter]');
    if (step) show(at + Number(step.dataset.weiter)); else box.close();
});
box.addEventListener('keydown', e => {
    if (e.key === 'ArrowLeft') show(at - 1);
    if (e.key === 'ArrowRight') show(at + 1);
});
