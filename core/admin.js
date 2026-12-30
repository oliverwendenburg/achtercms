'use strict';
// Grundlage jeder Backend-Seite: Senden, Menüs, Auswahllisten, Ziehen, Seitenbaum, Artikelliste.
// Den Editor bilden felder.js, dateien.js, schreiben.js und editor.js; geladen wird in der Reihenfolge aus app.php.
const BASE = document.querySelector('meta[name=base]').content;
let CSRF = document.querySelector('meta[name=csrf]').content;
document.querySelectorAll('form[data-confirm]').forEach(f =>
    f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
document.getElementById('menue')?.addEventListener('click', () => document.body.classList.toggle('offen'));

// POST an das Backend mit CSRF-Kopf
async function send(url, options) {
    const los = () => fetch(BASE + url, { method: 'POST', ...options, headers: { 'X-CSRF': CSRF, ...options.headers } });
    let res = await los();
    if (res.status === 403) {   // Sitzung abgelaufen? Nach neuer Anmeldung gilt ein neuer Schlüssel
        if (!await wach()) throw new Error('Du bist abgemeldet. Melde dich in einem neuen Tab an und speichere dann hier noch einmal.');
        res = await los();
    }
    const out = await res.text();
    let json; try { json = JSON.parse(out); } catch { throw new Error(out.slice(0, 120) || res.status); }
    if (!res.ok) throw new Error(json.error);
    return json;
}
// Fragt nach, ob die Anmeldung noch gilt, und holt den aktuellen Schlüssel
async function wach() {
    const res = await fetch(BASE + 'admin/wach', { cache: 'no-store' });
    if (res.ok) CSRF = (await res.json()).csrf;
    return res.ok;
}
// Solange ein Editor offen ist, bleibt die Sitzung bestehen
if (document.getElementById('editor')) setInterval(() => wach().catch(() => {}), 4 * 60000);
// DOM-Element erzeugen
function el(tag, props = {}, ...kids) {
    const n = Object.assign(document.createElement(tag), props);
    n.append(...kids);
    return n;
}
// Schaltfläche erzeugen
function button(label, title, fn) { return el('button', { type: 'button', textContent: label, title, onclick: fn }); }

// Ziehen mit Maus und Finger. where(ziel, x, y) liefert 'before' | 'after' | 'inside'.
function sortable(root, { item, handle, where, drop }) {
    root.addEventListener('pointerdown', e => {
        const grip = e.target.closest(handle);
        if (!grip || e.button) return;
        const source = grip.closest(item), x0 = e.clientX, y0 = e.clientY;
        let moving = false, target = null, pos = '';
        const clear = () => target?.removeAttribute('data-drop');
        const move = ev => {
            if (!moving && Math.hypot(ev.clientX - x0, ev.clientY - y0) < 6) return;
            moving = true; source.classList.add('zieht'); clear();
            const under = document.elementFromPoint(ev.clientX, ev.clientY);
            target = under?.closest(item);
            if (!target || !root.contains(target) || source.contains(target)) target = null;
            else { pos = where(target, ev.clientX, ev.clientY); target.dataset.drop = pos; }
            if (ev.clientY < 90) scrollBy(0, -14); else if (ev.clientY > innerHeight - 40) scrollBy(0, 14);
        };
        const up = ev => {
            removeEventListener('pointermove', move); removeEventListener('pointerup', up); removeEventListener('pointercancel', up);
            source.classList.remove('zieht'); clear();
            if (moving && ev.type === 'pointerup') drop(source, target, pos, ev);
        };
        addEventListener('pointermove', move); addEventListener('pointerup', up); addEventListener('pointercancel', up);
        e.preventDefault();
    });
}

// Bereiche der Seitenleiste auf- und zuklappen. Was man selbst umstellt, gilt bis zum Schließen des Fensters,
// getrennt danach, ob gerade eine Seite bearbeitet wird.
const merkplatz = 'klappen:' + (/\/admin\/(edit|fassungen)\//.test(location.pathname) ? 'bearbeiten' : 'sonst');
const gemerkt = JSON.parse(sessionStorage.getItem(merkplatz) || '{}');
function klappe(knopf, offen) {
    knopf.closest('#baum ul, .klappgruppe').classList.toggle('zu', !offen);
    knopf.setAttribute('aria-expanded', offen);
}
document.querySelectorAll('.klappe').forEach((knopf) => {
    if (knopf.dataset.klappe in gemerkt) klappe(knopf, gemerkt[knopf.dataset.klappe]);
    knopf.addEventListener('click', () => {
        const offen = knopf.getAttribute('aria-expanded') !== 'true';
        klappe(knopf, offen);
        gemerkt[knopf.dataset.klappe] = offen;
        sessionStorage.setItem(merkplatz, JSON.stringify(gemerkt));
    });
});

const tree = document.getElementById('baum');
if (tree) sortable(tree, {
    item: 'li', handle: '.griff',
    where: (li, x, y) => {
        if (li.dataset.area) return 'inside';
        const r = li.querySelector('.zeile').getBoundingClientRect(), f = (y - r.top) / r.height;
        return f < .3 ? 'before' : f > .7 ? 'after' : 'inside';
    },
    drop: async (source, target, pos) => {
        if (!target) return;
        if (window.editorDirty?.() && !confirm('Ungespeicherte Änderungen gehen beim Verschieben verloren. Trotzdem?')) return;
        try {
            await send('admin/tree', { headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: source.dataset.id, target: target.dataset.id, pos, area: target.dataset.area }) });
            window.editorClean?.(); location.reload();
        } catch (err) { alert(err.message); }
    },
});

// Eigene Auswahllisten statt der Listen des Betriebssystems. Das <select> bleibt für Wert und Formular erhalten.
function auswahl(select) {
    const label = select.getAttribute('aria-label') || select.closest('label')?.firstChild.textContent.trim() || select.name;
    const button = el('button', { type: 'button', className: 'wahl' }), list = el('div', { className: 'liste', hidden: true });
    button.setAttribute('aria-haspopup', 'listbox'); list.setAttribute('role', 'listbox');
    const wrap = el('span', { className: 'auswahl' });
    select.before(wrap); wrap.append(select, button, list); select.hidden = true;
    const items = [...select.options].map(o => {
        const b = el('button', { type: 'button', textContent: o.textContent, onclick: e => { e.preventDefault(); pick(o.value); } });
        b.setAttribute('role', 'option'); b.dataset.value = o.value; list.append(b); return b;
    });
    const sync = () => {
        const text = select.selectedOptions[0]?.textContent.trim() ?? '';
        button.textContent = text; button.setAttribute('aria-label', `${label}: ${text}`);
        items.forEach(b => b.setAttribute('aria-selected', b.dataset.value === select.value));
    };
    const show = open => {
        list.hidden = !open; button.setAttribute('aria-expanded', open);
        if (open) list.classList.toggle('oben', innerHeight - button.getBoundingClientRect().bottom < Math.min(list.offsetHeight, 300));
    };
    // Auswahl übernehmen (Auswahlfeld bzw. angeklicktes Bild)
    function pick(value) {
        show(false); button.focus({ preventScroll: true });
        if (select.value === value) return;
        select.value = value; sync();
        select.dispatchEvent(new Event('input', { bubbles: true })); select.dispatchEvent(new Event('change', { bubbles: true }));
    }
    button.addEventListener('click', e => { e.preventDefault(); show(list.hidden); });
    wrap.addEventListener('keydown', e => {
        if (e.key === 'Escape') { show(false); button.focus(); return; }
        if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
        e.preventDefault(); show(true);
        const at = items.indexOf(document.activeElement), step = e.key === 'ArrowDown' ? 1 : -1;
        (items[at < 0 ? Math.max(0, select.selectedIndex) : (at + step + items.length) % items.length]).focus();
    });
    // In der Werkzeugleiste darf die Textmarkierung nicht verloren gehen
    if (select.closest('.werkzeuge')) wrap.addEventListener('mousedown', e => e.preventDefault());
    wrap.zu = () => show(false);
    wrap.addEventListener('focusout', e => { if (e.relatedTarget && !wrap.contains(e.relatedTarget)) show(false); });
    select.sync = sync; sync();
}
document.querySelectorAll('select').forEach(auswahl);
// Klick daneben schließt offene Listen
document.addEventListener('pointerdown', e => document.querySelectorAll('.auswahl').forEach(n => { if (!n.lastChild.hidden && !n.contains(e.target)) n.zu(); }));

// Artikelliste: filtert beim Tippen und Auswählen, ohne die Seite neu zu laden
function filtern(suche) {
    const ergebnis = document.getElementById('ergebnis'), zahl = document.querySelector('.titelzeile h1 small');
    let warten, laufend;
    // Trefferliste nachladen, ohne die Seite zu wechseln
    async function laden(query) {
        laufend?.abort(); laufend = new AbortController();
        const url = location.pathname + query;
        ergebnis.classList.add('laedt');
        try {
            const res = await fetch(url, { signal: laufend.signal });
            const neu = new DOMParser().parseFromString(await res.text(), 'text/html');
            const liste = neu.getElementById('ergebnis');
            if (!liste) return location.assign(url);   // z. B. abgemeldet
            ergebnis.innerHTML = liste.innerHTML; zahl.textContent = neu.querySelector('.titelzeile h1 small').textContent;
            history.replaceState(null, '', url); ergebnis.classList.remove('laedt');
        } catch (err) { if (err.name !== 'AbortError') location.assign(url); }
    }
    const jetzt = () => { clearTimeout(warten); laden('?' + new URLSearchParams(new FormData(suche))); };
    suche.addEventListener('input', e => {
        clearTimeout(warten);
        if (e.target.tagName === 'SELECT') jetzt(); else warten = setTimeout(jetzt, 250);
    });
    suche.addEventListener('submit', e => { e.preventDefault(); jetzt(); });
    ergebnis.addEventListener('click', e => {
        const a = e.target.closest('.blaettern a');
        if (!a || e.metaKey || e.ctrlKey) return;
        e.preventDefault(); clearTimeout(warten); laden(a.getAttribute('href')); scrollTo(0, 0);
    });
}
// Übersicht aller Seiten: beim Tippen filtern. Treffer zeigen ihren Weg und alles darunter, Enter öffnet den ersten.
const strukturfilter = document.getElementById('strukturfilter');
if (strukturfilter) {
    const knoten = [...document.querySelectorAll('.struktur li')];
    const passt = (li, q) => li.dataset.titel.includes(q);
    const filtere = () => {
        const q = strukturfilter.value.trim().toLowerCase();
        // von unten nach oben, damit Eltern wissen, ob darunter etwas bleibt
        for (const li of [...knoten].reverse()) {
            let oben = li.parentElement.closest('li');
            while (oben && !passt(oben, q)) oben = oben.parentElement.closest('li');
            li.hidden = !(passt(li, q) || oben || li.querySelector('li:not([hidden])'));
        }
        document.querySelectorAll('.struktur ul.karte').forEach(k => { k.hidden = !k.querySelector(':scope > li:not([hidden])'); });
        document.querySelectorAll('.struktur section').forEach(s => { s.hidden = !s.querySelector('ul.karte:not([hidden])'); });
        document.getElementById('struktur-leer').hidden = !q || knoten.some(li => !li.hidden);
    };
    strukturfilter.addEventListener('input', filtere);
    strukturfilter.addEventListener('keydown', e => {
        const q = strukturfilter.value.trim().toLowerCase();
        if (e.key === 'Enter' && q) knoten.find(li => !li.hidden && passt(li, q))?.querySelector('a:not(.ansehen)')?.click();
    });
    filtere();
}
const suche = document.querySelector('form.suche');
if (suche) filtern(suche);

// Ein Menü für alles: Rechtsklick im Text und die Knöpfe der Blöcke
const menu = el('div', { className: 'rechtsklick', hidden: true });
menu.setAttribute('role', 'menu'); document.body.append(menu);
const closeMenu = () => { menu.hidden = true; };
menu.addEventListener('mousedown', e => e.preventDefault());
menu.addEventListener('contextmenu', e => e.preventDefault());
document.addEventListener('pointerdown', e => { if (!menu.contains(e.target)) closeMenu(); });
addEventListener('keydown', e => { if (e.key === 'Escape') closeMenu(); });
addEventListener('resize', closeMenu);
addEventListener('scroll', closeMenu);
// Menüeintrag
function entry(label, fn, extra = '') {
    const b = el('button', { type: 'button', textContent: label, onclick: () => { closeMenu(); fn(); } });
    if (extra) b.append(el('small', { textContent: extra }));
    b.setAttribute('role', 'menuitem'); return b;
}
// Gruppe von Menüeinträgen mit Überschrift
const group = (title, ...kids) => el('section', {}, el('h3', { textContent: title }), ...kids);
// Menüeintrag, der die geltende Wahl mit einem Haken zeigt
function wahl(label, an, fn) { const b = entry(label, fn, an ? '✓' : ''); b.setAttribute('aria-current', an); return b; }
// Menüeintrag mit vorangestelltem Symbol
function mitSymbol(symbol, label, fn) { const b = entry(label, fn); b.classList.add('symbol'); b.prepend(el('span', { innerHTML: symbol })); return b; }
// Menü an einem Knopf öffnen
function aufklappen(e, ...teile) {
    const r = e.currentTarget.getBoundingClientRect();
    menu.replaceChildren(...teile); menu.hidden = false;
    menu.style.left = `${Math.max(4, Math.min(r.left, innerWidth - menu.offsetWidth - 8))}px`;
    menu.style.top = `${Math.max(4, r.bottom + 4 + menu.offsetHeight > innerHeight ? r.top - menu.offsetHeight - 4 : r.bottom + 4)}px`;
    if (!e.detail) menu.querySelector('button')?.focus({ preventScroll: true });   // mit der Tastatur geöffnet
}
