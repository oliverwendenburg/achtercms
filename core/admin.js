'use strict';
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
const suche = document.querySelector('form.suche');
if (suche) filtern(suche);

const form = document.getElementById('editor');
if (form) editor();

// Alles rund um den Editor eines Eintrags
function editor() {
    const item = JSON.parse(form.dataset.item);
    const holder = document.getElementById('bloecke'), source = document.getElementById('quelle');
    const list = document.getElementById('bilder'), msg = document.getElementById('meldung');
    const toolbar = form.querySelector('.werkzeuge'), box = form.querySelector('.textfeld');
    const tableTools = document.getElementById('tabellenleiste'), imageTools = document.getElementById('bildleiste');
    let aenderungen = 0, speichert = false;   // Zähler, damit Eingaben während des Speicherns nicht als gespeichert gelten
    let text = null, dirty = false, range = null, picked = null, timer;   // text = das Textfeld, in dem gerade geschrieben wird
    const loeschen = [];
    window.editorDirty = () => dirty; window.editorClean = () => { dirty = false; };
    const src = f => `${BASE}media/${item.id}/_400/${encodeURIComponent(f)}`;

    // Eigener Verlauf je Textfeld, weil auch Tabellen- und Klassenänderungen zurücknehmbar sein sollen
    const verlaeufe = new WeakMap();
    const remember = () => {
        clearTimeout(timer);
        const v = verlaeufe.get(text);
        if (!v || text.innerHTML === v.stand[v.at]) return;
        v.stand.splice(v.at + 1, Infinity, text.innerHTML);
        if (v.stand.length > 100) v.stand.shift();
        v.at = v.stand.length - 1;
    };
    const step = d => {
        remember();
        const v = verlaeufe.get(text);
        if (!v || v.stand[v.at + d] === undefined) return;
        v.at += d; text.innerHTML = v.stand[v.at]; range = null; pick(null); tabelleWeg(); changed();
    };
    const reset = document.getElementById('zurueck');
    const changed = () => { dirty = true; aenderungen++; reset.disabled = false; msg.textContent = 'Nicht gespeichert'; msg.classList.remove('fehler'); };
    // Zurück zum Stand auf dem Server
    reset.addEventListener('click', () => {
        if (!confirm('Alle Änderungen seit dem letzten Speichern verwerfen?')) return;
        dirty = false; location.reload();
    });
    const edited = () => { changed(); remember(); };

    form.addEventListener('input', changed);
    form.addEventListener('submit', e => e.preventDefault());
    addEventListener('beforeunload', e => { if (dirty) e.preventDefault(); });
    document.execCommand('defaultParagraphSeparator', false, 'p');
    document.execCommand('styleWithCSS', false, false);
    document.addEventListener('selectionchange', () => {
        const s = getSelection();
        const n = s.rangeCount && (s.anchorNode.nodeType === 3 ? s.anchorNode.parentElement : s.anchorNode).closest?.('.textblock');
        if (!n || !holder.contains(n)) return;
        activate(n);
        range = s.getRangeAt(0).cloneRange();
        state();
    });
    // Aktive Formate markieren und die Kontextleisten zeigen
    function state() {
        const block = closest('h2,h3,blockquote,p'), cell = closest('td,th'), format = document.getElementById('absatz');
        format.value = block ? block.tagName.toLowerCase() : 'p'; format.sync();
        const line = closest('p,h2,h3,li,blockquote,td,th');
        const align = ['mitte', 'ende', 'block'].find(c => line?.classList.contains(c)) || '';
        toolbar.querySelectorAll('[data-cmd]').forEach(b => {
            const [name, value] = b.dataset.cmd.split(':');
            let on = null;
            if (['bold', 'italic', 'underline', 'strikeThrough', 'superscript', 'subscript', 'insertUnorderedList', 'insertOrderedList'].includes(name)) on = document.queryCommandState(name);
            if (name === 'align') on = value === align;
            if (name === 'span') on = !!closest('span.' + value);
            if (on !== null) b.setAttribute('aria-pressed', on);
        });
        toolbar.querySelector('[data-cmd=link]').setAttribute('aria-pressed', !!closest('a'));
        if (!text.tabelle) place(tableTools, cell?.closest('table'));
    }
    // Kontextleiste an Tabelle oder Bild setzen
    function place(bar, target) {
        bar.hidden = !target || !source.hidden;
        if (bar.hidden) return;
        const t = target.getBoundingClientRect(), b = box.getBoundingClientRect();
        bar.style.top = `${Math.max(0, t.top - b.top - bar.offsetHeight - 4)}px`;
        bar.style.left = `${Math.max(4, Math.min(t.left - b.left, b.width - bar.offsetWidth - 4))}px`;
    }
    // Aufklappmenüs schließen, sobald man woanders klickt
    document.addEventListener('pointerdown', e => form.querySelectorAll('details.klapp[open]').forEach(d => { if (!d.contains(e.target)) d.open = false; }));
    form.querySelectorAll('.klapp summary').forEach(s => s.addEventListener('mousedown', e => e.preventDefault()));
    form.querySelectorAll('.klapp').forEach(d => d.addEventListener('toggle', () => {   // nicht über den Rand hinaus
        const n = d.lastElementChild; n.style.left = '0';
        if (d.open) n.style.left = `${Math.min(0, innerWidth - 12 - n.getBoundingClientRect().right)}px`;
    }));
    // Tabellenleiste ausblenden, außer im Tabellenblock: dort gehört sie zum Kopf
    const tabelleWeg = () => { tableTools.hidden = !text?.tabelle; };
    let aktuell = null;
    const leiste = el('div', { className: 'blockleiste', hidden: true }); box.append(leiste); leiste.append(toolbar); toolbar.hidden = false;
    // Den Block hervorheben und ihm die Werkzeuge in den Kopf setzen; n ist das Textfeld, in dem geschrieben wird
    function aktiv(k, n = k?.text) {
        if (n && n !== text) {
            if (!source.hidden) toggleSource();
            remember(); pick(null); text = n; range = null;
        }
        if (k === aktuell) return;
        const vorher = k?.getBoundingClientRect().top;
        parken();
        aktuell = k;
        if (!k) return;
        k.classList.add('aktiv');
        if (!n) return;
        leiste.hidden = false; toolbar.classList.toggle('zelle', !!n.tabelle);
        if (n.tabelle) { leiste.append(tableTools); tableTools.classList.add('fest'); tableTools.style.cssText = ''; tableTools.hidden = false; }
        k.kopf.children[1].after(leiste);
        // In schmalen Blöcken schwebt die Leiste darüber und darf nicht aus der Spalte ragen
        leiste.style.left = '0';
        leiste.style.left = `${Math.min(0, box.getBoundingClientRect().right - leiste.getBoundingClientRect().right)}px`;
        k.style.setProperty('--leiste', `${leiste.offsetHeight + 8}px`);
        // Über der ersten Reihe Platz schaffen, sonst läge die Leiste auf dem Titel. Der Text bleibt dabei unter dem Finger.
        holder.style.paddingTop = `${Math.max(0, holder.getBoundingClientRect().top - leiste.getBoundingClientRect().top)}px`;
        if (k.contains(document.activeElement)) scrollBy(0, k.getBoundingClientRect().top - vorher);
    }
    // Werkzeuge aus dem Block nehmen, etwa bevor er verschwindet
    function parken() {
        aktuell?.classList.remove('aktiv'); aktuell?.style.removeProperty('--leiste'); aktuell = null;
        holder.style.paddingTop = ''; leiste.hidden = true; box.append(leiste); tableTools.classList.remove('fest'); tableTools.hidden = true; box.append(tableTools);
    }
    const activate = n => aktiv(n.closest('.blockkarte'), n);
    const LEERE_TABELLE = '<table><tbody><tr>' + '<th><br></th>'.repeat(3) + '</tr>' + ('<tr>' + '<td><br></td>'.repeat(3) + '</tr>').repeat(2) + '</tbody></table>';
    // Ein neues Textfeld mit allem, was zum Schreiben gehört. Im Tabellenblock steht darin genau eine Tabelle.
    function textfeld(html, ablegen, tabelle = false) {
        const n = el('div', { className: 'textblock', contentEditable: 'true', tabelle, innerHTML: html.trim() || (tabelle ? LEERE_TABELLE : '<p><br></p>') });
        n.setAttribute('aria-label', tabelle ? 'Tabelle' : 'Text');
        verlaeufe.set(n, { stand: [n.innerHTML], at: 0 });
        n.lesen = () => {
            const copy = n.cloneNode(true);
            copy.querySelectorAll('img.gewaehlt').forEach(x => x.classList.remove('gewaehlt'));
            copy.querySelectorAll('[class=""]').forEach(x => x.removeAttribute('class'));
            ablegen(copy.textContent.trim() || copy.querySelector('img,hr,table') ? copy.innerHTML : '');
        };
        n.addEventListener('focus', () => activate(n));
        n.addEventListener('input', () => {
            activate(n);
            if (tabelle && !n.querySelector('td,th')) { const v = verlaeufe.get(n); n.innerHTML = v.stand[v.at]; range = null; }
            clearTimeout(timer); timer = setTimeout(remember, 500);
        });
        n.addEventListener('keydown', e => {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'z') { e.preventDefault(); step(e.shiftKey ? 1 : -1); }
            const z = (e.key === 'Tab' || e.key === 'Enter') && closest('td,th');
            if (!z) return;
            if (e.key === 'Enter') { if (!closest('li')) { e.preventDefault(); document.execCommand('insertLineBreak'); } return; }
            // Tab springt zur nächsten Zelle und legt am Ende eine Zeile an
            const zellen = () => [...z.closest('table').querySelectorAll('td,th')];
            const i = zellen().indexOf(z) + (e.shiftKey ? -1 : 1);
            if (i < 0) return;
            e.preventDefault();
            if (!zellen()[i]) { remember(); table('row+'); edited(); }
            range = document.createRange(); range.selectNodeContents(zellen()[i]); restore();
        });
        // Einfügen nur als reiner Text: keine Word-Formatierungen
        n.addEventListener('paste', e => {
            e.preventDefault();
            const t = e.clipboardData.getData('text/plain'), z = closest('td,th');
            if (z && (t.includes('\t') || (tabelle && t.trim().includes('\n')))) { remember(); fuellen(z, t); edited(); }
            else document.execCommand('insertText', false, t);
        });
        n.addEventListener('click', e => { activate(n); pick(e.target.tagName === 'IMG' ? e.target : null); if (e.target.closest('a')) e.preventDefault(); });
        n.addEventListener('contextmenu', e => rechtsklick(n, e));
        return n;
    }

    // Gemerkte Textmarkierung wiederherstellen
    function restore() {
        if (!text?.isConnected) { text = holder.querySelector('.textblock'); range = null; }
        if (!text) return false;
        text.focus({ preventScroll: true });
        if (!range) { range = document.createRange(); range.selectNodeContents(text.lastElementChild || text); range.collapse(false); }
        const s = getSelection(); s.removeAllRanges(); s.addRange(range);
        return true;
    }
    // Nächstes passendes Element um die Schreibmarke
    function closest(selector) {
        let n = range?.startContainer;
        if (n?.nodeType === 3) n = n.parentElement;
        const hit = n?.closest(selector);
        return hit && hit !== text && text.contains(hit) ? hit : null;
    }
    // Von der Markierung berührte Absätze
    function blocks() {
        return [...text.querySelectorAll('p,h2,h3,li,blockquote,td,th')].filter(b => range.intersectsNode(b));
    }
    // Klasse auf den markierten Text legen oder wieder wegnehmen
    function span(cls) {
        if (range.collapsed) return;
        const walker = document.createTreeWalker(text, NodeFilter.SHOW_TEXT), nodes = [];
        for (let n; (n = walker.nextNode());) if (range.intersectsNode(n)) nodes.push(n);
        const parts = nodes.map(n => {
            if (n === range.endContainer) n.splitText(range.endOffset);
            return n === range.startContainer ? n.splitText(range.startOffset) : n;
        }).filter(n => n.length);
        const off = parts.every(n => n.parentElement.closest('span.' + cls));
        for (const n of parts) {
            const old = n.parentElement.closest('span.' + cls);
            if (off && old) old.replaceWith(...old.childNodes);
            else if (!off && !old) { const s = el('span', { className: cls }); n.replaceWith(s); s.append(n); }
        }
    }
    // Zellen aus Excel, Numbers oder einer Website: Spalten durch Tabulator, Zeilen durch Umbruch, Sonderfälle in "…"
    function zerlegen(t) {
        const zeilen = [['']]; let zitat = false;
        for (const [m] of t.replace(/\r\n?/g, '\n').replace(/\n+$/, '').matchAll(/""|"|\t|\n|[^"\t\n]+/g)) {
            const z = zeilen.at(-1), leer = z.at(-1) === '';
            if (zitat) { if (m === '"') zitat = false; else z[z.length - 1] += m === '""' ? '"' : m; }
            else if (m === '"' && leer) zitat = true;
            else if (m === '\t') z.push('');
            else if (m === '\n') zeilen.push(['']);
            else if (m !== '""' || !leer) z[z.length - 1] += m;
        }
        return zeilen;
    }
    // Eingefügte Zellen ab der Zelle z eintragen, die Tabelle wächst bei Bedarf
    function fuellen(z, t) {
        const werte = zerlegen(t), tab = z.closest('table'), y = z.parentElement.rowIndex, x = z.cellIndex;
        while (tab.rows.length < y + werte.length) tab.rows[tab.rows.length - 1].after(el('tr', {}, el('td', {}, el('br'))));
        const breit = Math.max(x + Math.max(...werte.map(w => w.length)), ...[...tab.rows].map(r => r.cells.length));
        for (const r of tab.rows) while (r.cells.length < breit) r.append(el(r.cells[r.cells.length - 1].localName, {}, el('br')));
        werte.forEach((w, i) => w.forEach((s, k) => tab.rows[y + i].cells[x + k].replaceChildren(s.trim().replace(/\s*\n\s*/g, ' ') || el('br'))));
    }
    // Tabelle aus dem Text lösen: Der Text danach bekommt einen eigenen Block
    function herausloesen(tab) {
        const feld = text, k = feld.closest('.blockkarte');
        if (k.daten.breite && darfHinein(k, 1)) packen(k);
        let oben = tab; while (oben.parentElement !== feld) oben = oben.parentElement;
        const rest = el('div'); while (oben.nextSibling) rest.append(oben.nextSibling);
        const inhalt = n => n.textContent.trim() || n.querySelector('img,hr,table');
        const html = tab.outerHTML; tab.remove(); if (oben !== tab && !inhalt(oben)) oben.remove();
        const neu = [karte({ typ: 'tabelle', html }), ...(inhalt(rest) ? [karte({ typ: 'text', html: rest.innerHTML })] : [])];
        k.after(...neu);
        if (k.daten.typ === 'text' && !inhalt(feld)) { parken(); k.remove(); }
        schreibeIn(neu[0].text);
    }
    // Schreibmarke in ein Textfeld setzen, bei einer Tabelle in die erste Zelle
    function schreibeIn(n) {
        activate(n);
        range = document.createRange(); range.selectNodeContents(n.querySelector('td,th') || n.lastElementChild || n); range.collapse(true);
        restore();
    }
    // Tabellenbefehle: Zeilen, Spalten, Kopfzeile
    function table(cmd) {
        const cell = closest('td,th'); if (!cell) return;
        const tr = cell.parentElement, tab = cell.closest('table'), i = cell.cellIndex;
        const empty = (tag = 'td') => el(tag, {}, el('br'));
        if (cmd === 'table-block') return herausloesen(tab);
        // Im Tabellenblock bleibt immer eine Zelle übrig
        if (text.tabelle && ((cmd === 'row-' && tab.rows.length < 2) || (cmd === 'col-' && tr.cells.length < 2))) return;
        if (cmd === 'row+') tr.after(el('tr', {}, ...[...tr.cells].map(() => empty())));
        if (cmd === 'row-above') tr.before(el('tr', {}, ...[...tr.cells].map(() => empty())));
        if (cmd === 'row-') tr.remove();
        if (cmd === 'col+') [...tab.rows].forEach(r => r.cells[i] ? r.cells[i].after(empty(r.cells[i].localName)) : r.append(empty()));
        if (cmd === 'col-left') [...tab.rows].forEach(r => r.cells[i] ? r.cells[i].before(empty(r.cells[i].localName)) : r.append(empty()));
        if (cmd === 'col-') [...tab.rows].forEach(r => r.cells[i]?.remove());
        if (cmd === 'head') {
            const tag = tab.rows[0].cells[0].localName === 'th' ? 'td' : 'th';
            [...tab.rows[0].cells].forEach(c => {
                const n = el(tag, {}, ...c.childNodes);
                for (const a of c.attributes) n.setAttribute(a.name, a.value);
                c.replaceWith(n);
            });
            // Schreibmarke bleibt in der Kopfzeile, damit die Tabellenleiste offen bleibt
            range = document.createRange(); range.selectNodeContents(tab.rows[0].cells[0]); range.collapse(false); restore();
        }
        if (cmd === 'table-del' || !tab.querySelector('td,th')) tab.remove();
    }
    // Auswahl übernehmen (Auswahlfeld bzw. angeklicktes Bild)
    function pick(img) {
        picked?.classList.remove('gewaehlt');
        picked = img; img?.classList.add('gewaehlt');
        place(imageTools, img);
    }

    // Befehl der Werkzeugleiste ausführen
    function command(cmd) {
        const [name, value] = cmd.split(':');
        form.querySelectorAll('details.klapp[open]').forEach(d => { d.open = false; });
        if (!text?.isConnected && !restore()) return;
        if (name === 'source') return toggleSource();
        if (!source.hidden) return;
        if (name === 'undo' || name === 'redo') return step(name === 'undo' ? -1 : 1);
        remember();
        if (name === 'img') {
            if (!picked) return;
            picked.classList.remove('gewaehlt');
            if (value === 'weg') { picked.remove(); pick(null); }
            else { picked.className = value; picked.classList.add('gewaehlt'); place(imageTools, picked); }
            return edited();
        }
        restore();
        // Überschriften sind schon fett; „Fett“ würde dort nur ein Inline-Style erzeugen, das die CSP ablehnt
        if (name === 'bold' && closest('h2,h3')) return;
        if (name === 'block') document.execCommand('formatBlock', false, value);
        else if (name === 'align') blocks().forEach(b => { b.classList.remove('mitte', 'ende', 'block'); if (value) b.classList.add(value); });
        else if (name === 'span') span(value);
        else if (name === 'head' || /^(row|col|table)[+-]/.test(name)) table(name);
        else if (name === 'link') {
            const a = closest('a'), url = prompt(a ? 'Adresse ändern (leer: Link entfernen)' : 'Adresse (https://…)', a?.getAttribute('href') || 'https://');
            if (url === null) return;
            restore();
            if (a && !url.trim()) a.replaceWith(...a.childNodes);
            else if (a) a.setAttribute('href', url.trim());
            else if (url.trim() && url !== 'https://') document.execCommand('createLink', false, url.trim());
        }
        else document.execCommand(name);
        edited(); state();
    }
    box.querySelectorAll('[data-cmd]').forEach(b => {
        b.addEventListener('mousedown', e => e.preventDefault());
        b.addEventListener('click', () => command(b.dataset.cmd));
    });
    document.getElementById('absatz').addEventListener('change', e => {
        e.stopPropagation(); remember(); if (!restore()) return;
        document.execCommand('formatBlock', false, e.target.value); edited();
    });
    // Zwischen Text und HTML-Quelltext wechseln
    function toggleSource() {
        const open = source.hidden;
        if (open) { pick(null); source.value = text.innerHTML; text.after(source); } else { text.innerHTML = source.value; edited(); }
        source.hidden = !open; text.hidden = open; imageTools.hidden = true; tabelleWeg();
    }

    // Rechtsklick im Text: Bild einfügen und formatieren. Mit ⇧ kommt das Menü des Browsers (Rechtschreibung, Einfügen).
    const menu = el('div', { className: 'rechtsklick', hidden: true });
    menu.setAttribute('role', 'menu'); document.body.append(menu);
    const closeMenu = () => { menu.hidden = true; };
    let uploadTarget = null;
    // Eintrag im Rechtsklick-Menü
    function entry(label, fn, extra = '') {
        const b = el('button', { type: 'button', textContent: label, onclick: () => { closeMenu(); fn(); } });
        if (extra) b.append(el('small', { textContent: extra }));
        b.setAttribute('role', 'menuitem'); return b;
    }
    const cmd = (label, c, extra) => entry(label, () => command(c), extra);
    const group = (title, ...kids) => el('section', {}, el('h3', { textContent: title }), ...kids);
    // Rechtsklick-Menü füllen
    function fill(img) {
        const parts = [];
        if (img) parts.push(group('Bild', entry('Unterschrift und Fokuspunkt …', () => detail(item.images.find(b => b.file === img.dataset.bild))), cmd('Links, Text fließt herum', 'img:links'), cmd('Zentriert', 'img:mitte'),
            cmd('Rechts, Text fließt herum', 'img:rechts'), cmd('Ohne Ausrichtung', 'img:'), cmd('Aus dem Text entfernen', 'img:weg')));
        else {
            const pics = el('div', { className: 'auswahlbilder' }, ...item.images.map(b => {
                const n = el('button', { type: 'button', title: b.caption || b.file, onclick: () => { closeMenu(); restore(); toText(b.file, range.cloneRange()); } },
                    el('img', { src: src(b.file), alt: b.caption || b.file }));
                n.setAttribute('role', 'menuitem'); return n;
            }));
            parts.push(group('Bild einfügen', ...(item.images.length ? [pics] : []),
                entry('Neues Bild hochladen …', () => { uploadTarget = range.cloneRange(); document.getElementById('files').click(); })));
            if (!range.collapsed) parts.push(group('Markierung', cmd('Fett', 'bold', '⌘B'), cmd('Kursiv', 'italic', '⌘I'), cmd('Unterstrichen', 'underline', '⌘U'),
                cmd('Rot hervorheben', 'span:rot'), cmd('Link einfügen …', 'link'), cmd('Formatierung entfernen', 'removeFormat'),
                entry('Kopieren', () => { restore(); document.execCommand('copy'); }, '⌘C')));
            else if (closest('a')) parts.push(group('Link', cmd('Link entfernen', 'unlink')));
            parts.push(group('Absatz', cmd('Text', 'block:p'), cmd('Überschrift', 'block:h2'), cmd('Zwischenüberschrift', 'block:h3'), cmd('Zitat', 'block:blockquote'),
                cmd('Aufzählung', 'insertUnorderedList'), cmd('Nummerierung', 'insertOrderedList')));
            parts.push(closest('td,th')
                ? group('Tabelle', cmd('Zeile darüber', 'row-above'), cmd('Zeile darunter', 'row+'), cmd('Spalte links', 'col-left'), cmd('Spalte rechts', 'col+'),
                    cmd('Zeile löschen', 'row-'), cmd('Spalte löschen', 'col-'), ...(text.tabelle ? [] : [cmd('Als eigenen Block herauslösen', 'table-block'), cmd('Tabelle löschen', 'table-del')]))
                : group('Einfügen', entry('Tabelle als Block darunter', () => { const k = text.closest('.blockkarte'), n = karte({ typ: 'tabelle' }); k.after(n); changed(); schreibeIn(n.text); }), cmd('Trennlinie', 'insertHorizontalRule')));
        }
        menu.replaceChildren(...parts);
    }
    // Rechtsklick in einem Textfeld
    function rechtsklick(n, e) {
        activate(n);
        if (e.shiftKey) return;
        e.preventDefault();
        const img = e.target.tagName === 'IMG' ? e.target : null;
        // Außerhalb der Markierung geklickt: Schreibmarke dorthin setzen
        const s = getSelection();
        const inside = s.rangeCount && !s.isCollapsed && [...s.getRangeAt(0).getClientRects()].some(r => e.clientX >= r.left && e.clientX <= r.right && e.clientY >= r.top && e.clientY <= r.bottom);
        if (!inside) {
            const p = document.caretPositionFromPoint?.(e.clientX, e.clientY);
            let r = document.caretRangeFromPoint?.(e.clientX, e.clientY);
            if (p) { r = document.createRange(); r.setStart(p.offsetNode, p.offset); }
            if (r && text.contains(r.startContainer)) { r.collapse(true); range = r; }
        }
        restore(); range = s.getRangeAt(0).cloneRange(); pick(img); state();
        fill(img); menu.hidden = false;
        menu.style.left = `${Math.max(4, Math.min(e.clientX, innerWidth - menu.offsetWidth - 8))}px`;
        menu.style.top = `${Math.max(4, Math.min(e.clientY, innerHeight - menu.offsetHeight - 8))}px`;
    }
    menu.addEventListener('mousedown', e => e.preventDefault());
    menu.addEventListener('contextmenu', e => e.preventDefault());
    document.addEventListener('pointerdown', e => { if (!menu.contains(e.target)) closeMenu(); });
    addEventListener('keydown', e => { if (e.key === 'Escape') closeMenu(); });
    addEventListener('resize', closeMenu);
    addEventListener('scroll', closeMenu);

    // Schaltfläche erzeugen
    function button(label, title, fn) { return el('button', { type: 'button', textContent: label, title, onclick: fn }); }
    // Galeriebild verschieben
    function reorder(from, to) {
        if (to < 0 || to >= item.images.length || from === to) return;
        item.images.splice(to, 0, ...item.images.splice(from, 1));
        changed(); draw();
    }
    // Galeriebild in den Text setzen
    function toText(file, r) {
        if (!source.hidden) toggleSource();
        if (!text?.isConnected && !restore()) return;
        remember();
        const img = el('img', { src: src(file), alt: '' });
        img.dataset.bild = file;
        r ||= range || (() => { const x = document.createRange(); x.selectNodeContents(text.lastElementChild || text); return x; })();
        r.collapse(false);
        r.insertNode(img);
        edited();
        img.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }
    // Dateiauswahlen in Blöcken und Feldern, egal wie sie heißen
    const enthaelt = (daten, file) => Object.entries(daten).some(([k, w]) => k !== 'typ' && k !== 'html' && (w === file || (w && typeof w === 'object' && enthaelt(w, file))));
    // Nimmt eine entfernte Datei aus allen Auswahlen
    function ohne(daten, file) {
        for (const [k, w] of Object.entries(daten)) {
            if (k === 'typ' || k === 'html') continue;
            if (w === file) daten[k] = '';
            else if (Array.isArray(w) && w.includes(file)) daten[k] = w.filter(x => x !== file);
            else if (w && typeof w === 'object') ohne(w, file);
        }
    }
    // Alle Blöcke, die eine Datei verwenden, sowie Bilder im Text
    function verwendet(file) {
        const orte = new Set();
        karten().forEach((k, i) => {
            if (enthaelt(k.daten, file)) orte.add(i + 1);
            [k.text].filter(Boolean).forEach(n => {
                if ([...n.querySelectorAll('img[data-bild]')].some(x => x.dataset.bild === file) ||
                    [...n.querySelectorAll('a[href]')].some(a => a.getAttribute('href').endsWith('/' + encodeURIComponent(file)))) orte.add(i + 1);
            });
        });
        return [...orte];
    }
    // Datei aus allen Blöcken und Texten nehmen
    function austragen(file) {
        karten().forEach(k => ohne(k.daten, file));
        ohne(item.felder, file);
        holder.querySelectorAll('.textblock img[data-bild]').forEach(n => { if (n.dataset.bild === file) n.remove(); });
        holder.querySelectorAll('.textblock a[href]').forEach(a => { if (a.getAttribute('href').endsWith('/' + encodeURIComponent(file))) a.replaceWith(...a.childNodes); });
    }
    // Bild aus der Liste, den Blöcken und dem Text entfernen
    function removeImage(b) {
        const orte = verwendet(b.file);
        if (orte.length && !confirm(`Das Bild wird in Block ${orte.join(', ')} verwendet. Trotzdem entfernen?`)) return;
        item.images.splice(item.images.indexOf(b), 1);
        austragen(b.file);
        edited(); draw();
    }
    // Andere Datei löschen (sie wandert beim Speichern in den Papierkorb)
    function removeDatei(d) {
        const orte = verwendet(d.file);
        if (!confirm(orte.length ? `„${d.title}“ wird in Block ${orte.join(', ')} verwendet. Trotzdem löschen?` : `„${d.title}“ löschen?`)) return;
        item.dateien.splice(item.dateien.indexOf(d), 1);
        loeschen.push(d.file);
        austragen(d.file);
        edited(); draw();
    }
    const groesse = b => b >= 1048576 ? (b / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB';
    // Dateiliste neu zeichnen, samt den Auswahlen in den Blöcken
    function draw() {
        list.replaceChildren(...item.images.map(b => el('figure', {},
            el('img', { src: src(b.file), alt: '', loading: 'lazy', draggable: false, title: 'Ziehen: sortieren · Klicken: bearbeiten' }),
            el('button', { type: 'button', className: 'unterschrift' + (b.caption ? '' : ' leer'), textContent: b.caption || 'Bildunterschrift hinzufügen', onclick: () => detail(b) }),
            el('div', {},
                button('Bearbeiten', 'Unterschrift und Fokuspunkt', () => detail(b)),
                button('Einfügen', 'an der Schreibmarke in den Text einfügen', () => toText(b.file)),
                button('✕', 'Bild entfernen', () => removeImage(b))))));
        list.querySelectorAll('figure').forEach((f, i) => {
            const [x, y] = focus(item.images[i]);
            f.firstChild.style.objectPosition = `${x}% ${y}%`;
            f.firstChild.addEventListener('click', () => detail(item.images[i]));
        });
        document.getElementById('dateiliste').replaceChildren(...item.dateien.map(d => {
            const name = el('input', { type: 'text', value: d.title, oninput: e => { d.title = e.target.value; } });
            name.setAttribute('aria-label', 'Name der Datei');
            return el('li', {}, name, el('small', { textContent: `${d.art}, ${groesse(d.size)}` }),
                button('Link', 'an der Schreibmarke als Link in den Text setzen', () => { if (restore()) { linkFile(d.file, d.title, range.cloneRange()); edited(); } }),
                button('✕', 'Datei löschen', () => removeDatei(d)));
        }));
        holder.querySelectorAll('.dateiwahl').forEach(n => n.zeichnen());
    }
    const focus = b => (b.focus || '50 50').split(' ').map(Number);

    // Einzelbild: große Ansicht, Unterschrift und Fokuspunkt als Ausgangspunkt für Zuschnitte
    const dialog = el('dialog', { className: 'bilddialog' });
    document.body.append(dialog);
    // Bilddialog mit Fokuspunkt und Unterschrift
    function detail(b) {
        const i = item.images.indexOf(b);
        if (i < 0) return;
        const big = el('img', { src: `${BASE}media/${item.id}/_1600/${encodeURIComponent(b.file)}`, alt: '', draggable: false });
        const mark = el('span', { className: 'marke-fokus' });
        const stage = el('div', { className: 'buehne' }, big, mark);
        const crops = [['Breit', 32 / 15], ['Vorschau', 4 / 3], ['Quadrat', 1]].map(([name, ratio]) => {
            const img = el('img', { src: big.src, alt: '' });
            img.style.aspectRatio = ratio;
            return { img, ratio, node: el('figure', {}, img, el('figcaption', { textContent: name })) };
        });
        // Genau wie der Zuschnitt auf dem Server: Fokus in die Mitte, soweit das Bild reicht
        const show = () => {
            const [x, y] = focus(b);
            mark.style.left = `${x}%`; mark.style.top = `${y}%`;
            const r = big.naturalWidth / big.naturalHeight || 1;
            const at = (p, seen) => seen >= 1 ? 50 : Math.max(0, Math.min(1 - seen, p / 100 - seen / 2)) / (1 - seen) * 100;
            crops.forEach(c => { c.img.style.objectPosition = `${at(x, c.ratio / r)}% ${at(y, r / c.ratio)}%`; });
        };
        const setFocus = (x, y) => {
            const clamp = v => Math.round(Math.max(0, Math.min(100, v)));
            b.focus = `${clamp(x)} ${clamp(y)}`; changed(); show();
        };
        big.addEventListener('load', show);
        big.addEventListener('click', e => {
            const r = big.getBoundingClientRect();
            setFocus((e.clientX - r.left) / r.width * 100, (e.clientY - r.top) / r.height * 100);
        });
        const caption = el('textarea', { rows: 6, value: b.caption, placeholder: 'Was ist zu sehen? Wer? Wann?', oninput: e => { b.caption = e.target.value; changed(); } });
        const go = d => detail(item.images[(i + d + item.images.length) % item.images.length]);
        const close = () => dialog.close();
        dialog.replaceChildren(
            el('header', {}, el('b', { textContent: b.file }), el('small', { textContent: `Bild ${i + 1} von ${item.images.length}` }),
                button('‹ Vorheriges', 'Voriges Bild', () => go(-1)), button('Nächstes ›', 'Nächstes Bild', () => go(1))),
            el('div', { className: 'inhalt' },
                el('div', {}, stage, el('p', { textContent: 'Ins Bild klicken setzt den Fokuspunkt. Er bleibt bei Zuschnitten im Ausschnitt.' })),
                el('div', {}, el('label', {}, 'Bildunterschrift', caption),
                    el('div', { className: 'zuschnitte' }, ...crops.map(c => c.node)),
                    button('Fokus zurück zur Mitte', '', () => setFocus(50, 50)))),
            el('footer', {},
                button('Bild entfernen', '', () => { close(); removeImage(b); }),
                button('In den Text einfügen', '', () => { close(); toText(b.file); }),
                el('button', { type: 'button', className: 'haupt', textContent: 'Fertig', onclick: close })));
        show();
        if (!dialog.open) dialog.showModal();
    }
    dialog.addEventListener('close', draw);
    sortable(list, {
        item: 'figure', handle: 'figure > img',
        where: (f, x, y) => {
            const r = f.getBoundingClientRect(), single = r.width > list.clientWidth * .7;
            return (single ? y < r.top + r.height / 2 : x < r.left + r.width / 2) ? 'before' : 'after';
        },
        drop: (fig, target, pos, ev) => {
            const from = [...list.children].indexOf(fig);
            if (target) {
                let to = [...list.children].indexOf(target) + (pos === 'after' ? 1 : 0);
                return reorder(from, to > from ? to - 1 : to);
            }
            const ziel = document.elementFromPoint(ev.clientX, ev.clientY)?.closest('.textblock');
            if (!ziel) return;
            activate(ziel);
            const p = document.caretPositionFromPoint?.(ev.clientX, ev.clientY);
            let r = document.caretRangeFromPoint?.(ev.clientX, ev.clientY);
            if (p) { r = document.createRange(); r.setStart(p.offsetNode, p.offset); }
            toText(item.images[from].file, r);
        },
    });

    // Nur sehr große Fotos im Browser verkleinern (Qualität geht vor); alles andere geht unverändert an den Server
    async function shrink(file) {
        try {
            const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
            const f = Math.min(1, 4096 / Math.max(bmp.width, bmp.height));
            const limit = item.limit * 0.95;
            if (f === 1 && file.size < limit) return file;
            const c = el('canvas', { width: Math.round(bmp.width * f), height: Math.round(bmp.height * f) });
            c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
            const type = file.type === 'image/png' ? 'image/png' : 'image/jpeg';
            for (let q = 0.92;; q -= 0.04) {
                const blob = await new Promise(ok => c.toBlob(ok, type, q));
                if (blob.size < limit || q < 0.8) return blob;
            }
        } catch { return file; }
    }
    // PDF als Link in den Text setzen: an der gemerkten Stelle, sonst als neuen Absatz am Ende
    function linkFile(file, label, at) {
        const a = el('a', { textContent: label });
        a.setAttribute('href', `${BASE}media/${item.id}/${encodeURIComponent(file)}`);
        at.insertNode(a);
    }
    // Eine Datei senden. Was nicht in eine Anfrage passt, geht in Stücken; bei Störungen wird dort weitergemacht.
    async function senden(blob, name, fortschritt) {
        const stueck = Math.min(Math.floor(item.limit * .9), 4 * 1048576);
        if (blob.size <= stueck) {
            const body = new FormData();
            body.append('file', blob, name);
            return send(`admin/upload/${item.id}`, { body, headers: {} });
        }
        if (blob.size > item.maximal) throw new Error(`Die Datei ist größer als ${Math.round(item.maximal / 1048576)} MB.`);
        const token = [...crypto.getRandomValues(new Uint8Array(16))].map(x => x.toString(16).padStart(2, '0')).join('');
        let offset = 0, fehler = 0;
        for (;;) {
            const body = new FormData();
            body.append('file', blob.slice(offset, offset + stueck), 'teil');
            for (const [k, v] of Object.entries({ upload: token, offset, total: blob.size, name })) body.append(k, v);
            try {
                const r = await send(`admin/teil/${item.id}`, { body, headers: {} });
                if (r.file) return r;
                if (r.offset > offset) fehler = 0; else if (++fehler > 3) throw new Error('Die Übertragung kommt nicht voran.');
                offset = r.offset;
            } catch (err) {
                // nur Netzstörungen wiederholen, Ablehnungen des Servers nicht
                if (!(err instanceof TypeError) || ++fehler > 3) throw err;
                await new Promise(ok => setTimeout(ok, 1500 * fehler));
            }
            fortschritt(Math.round(offset / blob.size * 100));
        }
    }
    // Dateien nacheinander hochladen
    async function upload(files, at = null) {
        const neu = [];
        for (const [i, file] of files.entries()) {
            msg.classList.remove('fehler'); msg.textContent = `Lade Datei ${i + 1} von ${files.length} …`;
            try {
                const bild = /\.(jpe?g|png|gif|webp|heic)$/i.test(file.name) || file.type.startsWith('image/');
                const stand = msg.textContent;
                const { file: name, art } = await senden(bild ? await shrink(file) : file, file.name, p => { msg.textContent = `${stand} ${p} %`; });
                if (bild) item.images.push({ file: name, caption: '' });
                else {
                    const title = file.name.replace(/\.[^.]+$/, '');
                    item.dateien.push({ file: name, title, art, size: file.size });
                    if (at) linkFile(name, title, at);
                }
                neu.push(name); changed(); draw();
            } catch (err) { msg.classList.add('fehler'); msg.textContent = `${file.name}: ${err.message}`; break; }
        }
        return neu;
    }
    document.getElementById('files').addEventListener('change', async e => {
        const before = item.images.length, at = uploadTarget; uploadTarget = null;
        await upload([...e.target.files], at); e.target.value = '';
        // Aus dem Rechtsklick-Menü heraus hochgeladen: gleich an der Stelle einfügen (rückwärts, damit die Reihenfolge stimmt)
        if (at) item.images.slice(before).reverse().forEach(b => toText(b.file, at.cloneRange()));
    });
    document.getElementById('files').addEventListener('cancel', () => { uploadTarget = null; });
    const zone = document.getElementById('ablage');
    zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('ueber'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('ueber'));
    zone.addEventListener('drop', e => { e.preventDefault(); zone.classList.remove('ueber'); upload([...e.dataTransfer.files]); });

    // Eintrag als Entwurf oder online speichern
    async function save(status) {
        if (speichert) return;   // Doppelklick
        if (!source.hidden) toggleSource();
        if (!form.reportValidity()) return;
        msg.classList.remove('fehler'); msg.textContent = 'Speichere …';
        holder.querySelectorAll('.textblock').forEach(n => n.lesen());
        const stand = aenderungen, weg = loeschen.length;
        speichert = true;
        try {
            const r = await send(`admin/save/${item.id}`, {
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ version: item.version, status, title: form.elements.title.value, date: form.elements.date?.value,
                    parent: form.elements.parent?.value, area: form.elements.area?.value,
                    template: form.elements.template?.value, felder: item.felder,
                    bloecke: sammeln(holder), images: item.images, dateien: item.dateien, loeschen }),
            });
            item.version = r.version; loeschen.splice(0, weg);
            const allesGespeichert = stand === aenderungen;
            if (allesGespeichert) { dirty = false; reset.disabled = true; }
            if (form.elements.parent && allesGespeichert) return location.reload();   // Seitenbaum neu aufbauen
            msg.textContent = !allesGespeichert ? 'Gespeichert, seitdem weiter geändert' : r.status === 'online' ? 'Gespeichert' : 'Als Entwurf gespeichert';
            const on = r.status === 'online', badge = form.querySelector('.aktionen .status');
            badge.textContent = on ? 'Online' : 'Entwurf'; badge.className = 'status ' + (on ? 'online' : 'entwurf');
            const [draft, online] = form.querySelectorAll('[data-save]');
            if (!online) return;
            draft.textContent = on ? 'Offline nehmen' : 'Als Entwurf speichern';
            online.textContent = on ? 'Speichern' : 'Veröffentlichen';
        } catch (err) { msg.textContent = err.message; msg.classList.add('fehler'); }
        finally { speichert = false; }
    }
    form.querySelectorAll('[data-save]').forEach(b => b.addEventListener('click', () => save(b.dataset.save)));
    // Blöcke stehen als Karten in Ebenen (.ebene): der Seite selbst und jedem Abschnitt. Reihenfolge und Verschachtelung
    // ergeben sich allein aus dem Dokument; an jeder Karte hängen .daten, .text (Textfeld) und .innen (Ebene eines Abschnitts).
    const BRUCH = { '': 'voll', '1/4': '¼', '1/3': '⅓', '1/2': '½', '2/3': '⅔', '3/4': '¾' };
    const REST = { '1/4': '3/4', '1/3': '2/3', '1/2': '1/2', '2/3': '1/3', '3/4': '1/4' };
    const karten = () => [...holder.querySelectorAll('.blockkarte')];
    const kinder = ebene => [...ebene.children].filter(n => n.matches('.blockkarte'));
    const sammeln = ebene => kinder(ebene).map(k => k.innen ? { ...k.daten, bloecke: sammeln(k.innen) } : k.daten);
    // Wie viele Abschnitte stecken ineinander, von innen und von außen gezählt?
    const hoehe = k => k.innen ? 1 + Math.max(0, ...kinder(k.innen).map(hoehe)) : 0;
    const tiefe = ebene => { let t = 0; for (let k = ebene.closest('.blockkarte'); k; k = k.parentElement.closest('.blockkarte')) t++; return t; };
    const darfHinein = (k, mehr = 0, ebene = k.parentElement) => tiefe(ebene) + hoehe(k) + mehr <= item.tiefe && (k.daten.typ !== 'seitengalerie' || (!mehr && ebene === holder));

    // Karte eines Blocks mit Kopfzeile und den Feldern ihrer Art
    function karte({ bloecke: innen, ...daten }) {
        const art = item.arten[daten.typ], fest = !art || daten.typ === 'seitengalerie';
        const k = el('section', { className: `blockkarte karte-${daten.typ}`, daten });
        if (innen && !art?.innen) daten.bloecke = innen;
        const titel = art?.titel || `${daten.typ}: hier nicht verfügbar, bleibt erhalten`;
        k.setAttribute('aria-label', titel);
        const breite = el('button', { type: 'button', className: 'breite', title: 'Breite des Blocks', hidden: fest,
            onclick: e => aufklappen(e, group('Breite', ...['', ...item.breiten].map(w => wahl(BRUCH[w] + (w ? '' : 'e Breite'), (daten.breite || '') === w, () => { k.setzeBreite(w); changed(); })))) });
        k.setzeBreite = w => {
            if (w && !fest) daten.breite = w; else delete daten.breite;
            k.dataset.breite = (daten.breite || '').replace('/', '-'); breite.textContent = BRUCH[daten.breite || ''];
        };
        k.setzeBreite(daten.breite);
        k.kopf = el('header', {}, el('span', { className: 'griff', title: 'Ziehen zum Verschieben', innerHTML: item.symbole.griff }),
            el('span', { className: 'blockname', title: titel, innerHTML: art?.symbol || '' }, el('b', { textContent: titel })), breite,
            el('button', { type: 'button', className: 'mehr', title: 'Block verschieben oder entfernen', innerHTML: item.symbole.mehr, onclick: e => aufklappen(e, ...blockmenue(k)) }));
        const inhalt = Object.entries(art?.felder || {}).map(([name, d]) =>
            d.typ === 'html' ? k.text = textfeld(daten[name] || '', h => { daten[name] = h; }, !!d.tabelle) : feldOderListe(name, d, daten, changed, item));
        if (art?.innen) { k.innen = el('div', { className: 'ebene' }, ...(innen || []).map(b => karte(b))); inhalt.push(k.innen, dazu(k.innen)); }
        k.append(k.kopf, el('div', { className: 'blockinhalt' }, ...inhalt));
        if (daten.typ !== 'seitengalerie') k.append(el('button', { type: 'button', className: 'plus', textContent: '＋', title: 'Block danach einfügen',
            onclick: e => einfuegen(e, k.parentElement, neu => k.after(...neu), REST[daten.breite]) }));
        return k;
    }
    // Menü an einem Knopf öffnen
    function aufklappen(e, ...teile) {
        const r = e.currentTarget.getBoundingClientRect();
        menu.replaceChildren(...teile); menu.hidden = false;
        menu.style.left = `${Math.max(4, Math.min(r.left, innerWidth - menu.offsetWidth - 8))}px`;
        menu.style.top = `${Math.max(4, r.bottom + 4 + menu.offsetHeight > innerHeight ? r.top - menu.offsetHeight - 4 : r.bottom + 4)}px`;
        if (!e.detail) menu.querySelector('button')?.focus({ preventScroll: true });   // mit der Tastatur geöffnet
    }
    // Menüeintrag, der die geltende Wahl mit einem Haken zeigt
    function wahl(label, an, fn) { const b = entry(label, fn, an ? '✓' : ''); b.setAttribute('aria-current', an); return b; }
    // Menüeintrag mit vorangestelltem Symbol
    function mitSymbol(symbol, label, fn) { const b = entry(label, fn); b.classList.add('symbol'); b.prepend(el('span', { innerHTML: symbol })); return b; }
    // Auswahl neuer Blöcke. setzen(karten) fügt sie ein, breite gilt neben einem schmaleren Block.
    function einfuegen(e, ebene, setzen, breite = '') {
        const neu = (...daten) => {
            const k = daten.map(d => karte(d));
            setzen(k); changed(); draw(); aktiv(k[0]);
            k[0].scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            const t = k[0].text || k[0].querySelector('.textblock');
            if (t) schreibeIn(t);
        };
        const spalten = (...b) => () => neu(...b.map(w => ({ typ: 'text', breite: w })));
        const arten = Object.entries(item.arten).filter(([typ, a]) => a.innen ? tiefe(ebene) < item.tiefe : typ !== 'seitengalerie' || (ebene === holder && !karten().some(k => k.daten.typ === typ)));
        const zeile = ([typ, a]) => mitSymbol(a.symbol, a.titel, () => neu({ typ, breite: typ === 'seitengalerie' ? '' : breite }));
        aufklappen(e, group('Inhalt', ...arten.filter(([, a]) => !a.innen).map(zeile)),
            group('Layout', ...(breite ? [] : [entry('Zwei Spalten', spalten('1/2', '1/2'), '½ ½'), entry('Drei Spalten', spalten('1/3', '1/3', '1/3'), '⅓ ⅓ ⅓'), entry('Breit und schmal', spalten('2/3', '1/3'), '⅔ ⅓')]),
                ...arten.filter(([, a]) => a.innen).map(zeile)));
    }
    // Knopf am Ende einer Ebene; auf der Seite kommt Neues vor die Seitengalerie
    function dazu(ebene) {
        return el('button', { type: 'button', className: 'dazu', textContent: '＋ Block', onclick: e => einfuegen(e, ebene, neu => {
            const letzte = kinder(ebene).at(-1);
            if (letzte?.daten.typ === 'seitengalerie') letzte.before(...neu); else ebene.append(...neu);
        }) });
    }
    // Block in einen neuen Abschnitt setzen, der seine Breite übernimmt
    function packen(k) {
        const a = karte({ typ: 'abschnitt', breite: k.daten.breite });
        k.before(a); k.setzeBreite(''); a.innen.append(k); return a;
    }
    // Menü eines Blocks
    function blockmenue(k) {
        const geschwister = kinder(k.parentElement), i = geschwister.indexOf(k), aussen = k.parentElement.closest('.blockkarte');
        const tun = (label, fn) => entry(label, () => { if (!source.hidden) toggleSource(); pick(null); fn(); changed(); });
        const teile = [group('Verschieben', ...(i > 0 ? [tun('Nach vorn', () => geschwister[i - 1].before(k))] : []),
            ...(i < geschwister.length - 1 ? [tun('Nach hinten', () => geschwister[i + 1].after(k))] : []),
            ...(aussen ? [tun('Aus dem Abschnitt heben', () => { k.setzeBreite(''); aussen.after(k); })] : []))];
        const abschnitt = [...(item.arten.abschnitt && darfHinein(k, 1) ? [tun('In einen Abschnitt setzen', () => packen(k))] : []),
            ...(k.innen ? [tun('Abschnitt auflösen, Inhalt behalten', () => { const inhalt = kinder(k.innen); parken(); k.before(...inhalt); k.remove(); })] : [])];
        if (abschnitt.length) teile.push(group('Abschnitt', ...abschnitt));
        teile.push(group('Block', entry('Entfernen', () => {
            const frage = k.innen && kinder(k.innen).length ? 'Abschnitt mit allen Blöcken darin entfernen?' : 'Block entfernen?';
            if (k.daten.typ !== 'seitengalerie' && !confirm(frage + ' Die Dateien bleiben in der Liste.')) return;
            if (!source.hidden) toggleSource();
            parken(); pick(null); k.remove(); changed();
        })));
        return teile.filter(n => n.children.length > 1);
    }
    holder.addEventListener('focusin', e => { if (!e.target.closest('.kontext')) aktiv(e.target.closest('.blockkarte')); });
    holder.addEventListener('click', e => { const k = e.target.closest('.blockkarte'); if (k && !e.target.closest('.plus, .dazu')) aktiv(k); });
    // Ziehen: oben und unten einreihen, am linken und rechten Rand nebeneinander stellen, über einem Abschnitt hineinlegen
    sortable(holder, {
        item: '.blockkarte', handle: '.griff',
        where: (k, x, y) => {
            const r = k.getBoundingClientRect(), fx = (x - r.left) / r.width, fy = (y - r.top) / r.height;
            if (k.innen && y > r.top + 40 && y < r.bottom - 16 && fx > .05 && fx < .95) return 'inside';
            if (k.daten.breite && r.width < k.parentElement.clientWidth * .9) return fx < .5 ? 'links' : 'rechts';
            if (k.daten.typ !== 'seitengalerie' && (fx < .15 || fx > .85)) return fx < .5 ? 'links' : 'rechts';
            return fy < .5 ? 'before' : 'after';
        },
        drop: (k, ziel, lage) => {
            if (!ziel) return;
            const ebene = lage === 'inside' ? ziel.innen : ziel.parentElement;
            if (!darfHinein(k, 0, ebene)) { msg.textContent = 'Dieser Block passt dort nicht hinein.'; msg.classList.add('fehler'); return; }
            if (!source.hidden) toggleSource();
            pick(null);
            const neben = lage === 'links' || lage === 'rechts';
            if (neben && k.daten.typ !== 'seitengalerie') {
                if (!ziel.daten.breite) { ziel.setzeBreite('1/2'); k.setzeBreite('1/2'); }
                else if (!k.daten.breite || k.parentElement !== ebene) k.setzeBreite(REST[ziel.daten.breite]);
            } else k.setzeBreite('');
            if (lage === 'inside') ebene.append(k); else if (lage === 'before' || lage === 'links') ziel.before(k); else ziel.after(k);
            changed();
        },
    });
    document.getElementById('neuerblock').append(dazu(holder));
    item.hochladen = upload;
    holder.append(...item.bloecke.map(b => karte(b)));
    draw(); aktiv(karten().find(k => k.text));
    felderZeichnen(item, changed);
}

// Felder eines Seitentyps (core/felder.php). Die Werte stehen in item.felder und gehen beim Speichern mit.
function feld(name, d, werte, geaendert, item) {
    if (['bild', 'bilder', 'datei', 'dateien'].includes(d.typ)) return dateiwahl(name, d, werte, geaendert, item);
    const art = { zahl: 'text', datum: 'date', zeit: 'time', link: 'text', email: 'email', haken: 'checkbox', text: 'text' };
    let n;
    if (d.typ === 'mehrzeilig') n = el('textarea', { rows: 3 });
    else if (d.typ === 'auswahl') {
        n = el('select', {}, ...(d.vorgabe ? d.optionen : ['', ...d.optionen]).map(o => el('option', { value: o, textContent: o || '–' })));
        werte[name] ||= d.vorgabe || '';
    }
    else n = el('input', { type: art[d.typ] || 'text' });
    if (d.typ === 'zahl') n.inputMode = 'decimal';
    if (d.typ === 'haken') n.checked = werte[name] === '1'; else n.value = werte[name] ?? '';
    n.addEventListener('input', () => { werte[name] = d.typ === 'haken' ? (n.checked ? '1' : '') : n.value; geaendert(); });
    const text = d.label + (d.pflicht ? ' *' : '');
    const label = d.typ === 'haken' ? el('label', { className: 'haken' }, n, ' ' + text) : el('label', {}, text, n);
    if (n.tagName === 'SELECT') auswahl(n);
    return label;
}
// Vorhandene Dateien der Seite wählen oder direkt hier hochladen; sie stehen dann auch in der Dateiliste
function dateiwahl(name, d, werte, geaendert, item) {
    const bilder = d.typ === 'bild' || d.typ === 'bilder', mehrere = d.typ === 'bilder' || d.typ === 'dateien';
    if (mehrere) werte[name] ||= [];
    const passt = f => !d.endungen || d.endungen.includes(f.split('.').pop().toLowerCase());
    const gewaehlt = f => mehrere ? werte[name].includes(f) : werte[name] === f;
    const waehlen = f => {
        if (!mehrere) werte[name] = gewaehlt(f) ? '' : f;
        else werte[name] = gewaehlt(f) ? werte[name].filter(x => x !== f) : [...werte[name], f];
        geaendert(); n.zeichnen();
    };
    const eingabe = el('input', { type: 'file', multiple: mehrere, hidden: true,
        accept: bilder ? 'image/*' : d.endungen ? d.endungen.map(e => '.' + e).join(',') : '' });
    eingabe.addEventListener('input', e => e.stopPropagation());
    eingabe.addEventListener('change', async () => {
        const neu = (await item.hochladen([...eingabe.files])).filter(f => !gewaehlt(f));
        if (neu.length) { werte[name] = mehrere ? [...werte[name], ...neu] : neu[0]; geaendert(); n.zeichnen(); }
        eingabe.value = '';
    });
    const n = el('div', { className: 'dateiwahl' });
    n.zeichnen = () => {
        const da = bilder ? item.images : item.dateien.filter(x => passt(x.file));
        const knoepfe = da.map(x => {
            const k = el('button', { type: 'button', className: bilder ? 'kachel' : 'zeile', title: x.caption || x.title || x.file, onclick: () => waehlen(x.file) },
                bilder ? el('img', { src: `${BASE}media/${item.id}/_400/${encodeURIComponent(x.file)}`, alt: x.caption || x.file }) : (gewaehlt(x.file) ? '✓ ' : '') + x.title);
            k.setAttribute('aria-pressed', gewaehlt(x.file));
            // Reihenfolge der Auswahl ist die Reihenfolge auf der Seite
            if (bilder && d.typ === 'bilder' && gewaehlt(x.file)) k.append(el('span', { textContent: werte[name].indexOf(x.file) + 1 }));
            return k;
        });
        n.replaceChildren(el('span', { className: 'wahltitel', textContent: d.label }), el('div', { className: bilder ? 'kacheln' : 'zeilen' }, ...knoepfe),
            el('button', { type: 'button', textContent: '＋ Hochladen', onclick: () => eingabe.click() }), eingabe);
    };
    n.zeichnen();
    return n;
}
// Alle Felder des Seitentyps unter dem Editor aufbauen
function felderZeichnen(item, geaendert) {
    document.getElementById('felder').replaceChildren(...Object.entries(item.schema).map(([name, d]) => feldOderListe(name, d, item.felder, geaendert, item)));
}
// Ein Einzelfeld oder eine Liste von Einträgen
function feldOderListe(name, d, ziel, geaendert, item) {
    if (d.typ !== 'liste') return feld(name, d, ziel, geaendert, item);
    const liste = ziel[name] ||= [];
    const zeichnen = (offen = null) => {
        const eintraege = liste.map((werte, i) => {
            const titel = el('summary');
            const benennen = () => { titel.textContent = Object.keys(d.felder).map(k => d.felder[k].typ === 'datum' ? (werte[k] || '').split('-').reverse().join('.') : werte[k]).filter(Boolean).slice(0, 3).join(' · ') || 'Neuer Eintrag'; };
            benennen();
            const knopf = (zeichen, hinweis, tun, aus = false) => el('button', { type: 'button', textContent: zeichen, title: hinweis, disabled: aus,
                onclick: () => { tun(); geaendert(); } });
            const tausche = k => { [liste[i], liste[k]] = [liste[k], liste[i]]; zeichnen(); };
            const kasten = el('details', { className: 'eintrag-felder', open: werte === offen }, titel,
                el('div', { className: 'feldraster' }, ...Object.entries(d.felder).map(([k, f]) => feld(k, f, werte, geaendert, item))),
                el('div', { className: 'knoepfe' }, knopf('↑', 'Nach oben', () => tausche(i - 1), i === 0),
                    knopf('↓', 'Nach unten', () => tausche(i + 1), i === liste.length - 1),
                    knopf('Entfernen', 'Eintrag entfernen', () => { liste.splice(i, 1); zeichnen(); })));
            kasten.addEventListener('input', benennen);
            return kasten;
        });
        const dazu = lage => el('button', { type: 'button', textContent: liste.length > 5 ? '＋ Eintrag ' + lage : '＋ Eintrag', onclick: () => {
            const neu = {}; if (lage === 'oben') liste.unshift(neu); else liste.push(neu);
            geaendert(); zeichnen(neu);
        } });
        block.replaceChildren(el('h2', { textContent: `${d.label} (${liste.length})` }),
            ...(liste.length > 5 ? [dazu('oben')] : []), ...eintraege, dazu('unten'));
    };
    const block = el('section', { className: 'feldliste' });
    zeichnen();
    return block;
}

