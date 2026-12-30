'use strict';
// Schreiben im Editor: Textfelder, Verlauf, Formate, Tabellen, Quelltext und Rechtsklick.
// Kennt ed.item, ed.form, ed.holder, ed.geaendert, ed.src und ruft für Blöcke ed.herausloesen und ed.tabelleNach.
function schreiben(ed) {
    const { item, form, holder } = ed;
    const source = document.getElementById('quelle'), toolbar = form.querySelector('.werkzeuge'), box = form.querySelector('.textfeld');
    const tableTools = document.getElementById('tabellenleiste'), imageTools = document.getElementById('bildleiste');
    let text = null, range = null, picked = null, timer;   // text = das Textfeld, in dem gerade geschrieben wird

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
        v.at += d; text.innerHTML = v.stand[v.at]; range = null; pick(null); tabelleWeg(); ed.geaendert();
    };
    const edited = () => { ed.geaendert(); remember(); };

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
        n.addEventListener('input', e => {
            activate(n);
            const k = e.inputType === 'insertText' && e.data?.endsWith('[') && klammern();
            if (k) verlinke(k);
            if (tabelle && !n.querySelector('td,th')) { const v = verlaeufe.get(n); n.innerHTML = v.stand[v.at]; range = null; }
            clearTimeout(timer); timer = setTimeout(remember, 500);
        });
        n.addEventListener('keydown', e => {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'z') { e.preventDefault(); step(e.shiftKey ? 1 : -1); }
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); const s = getSelection(); if (s.rangeCount) range = s.getRangeAt(0).cloneRange(); command('link'); }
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
        if (cmd === 'table-block') return ed.herausloesen(tab);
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
        else if (name === 'link') return verlinke();
        else document.execCommand(name);
        edited(); state();
    }
    // Link setzen, ändern oder entfernen. klammern: die getippten „[[“, die der Link ersetzt.
    async function verlinke(klammern = null) {
        const feld = text, a = closest('a'), stelle = range.cloneRange();
        const antwort = await linkDialog(a ? a.getAttribute('href') : null);
        if (!feld.isConnected) return;
        text = feld; range = stelle; restore();
        if (!antwort) return;
        if (antwort.entfernen) a?.replaceWith(...a.childNodes);
        else if (a) a.setAttribute('href', antwort.href);
        else {
            if (klammern) { klammern.deleteContents(); range = klammern; restore(); }
            if (!range.collapsed) document.execCommand('createLink', false, antwort.href);
            else {   // ohne Markierung steht der Titel des Ziels als Linktext da, dahinter geht es ohne Link weiter
                const neu = el('a', { textContent: antwort.titel }), danach = document.createTextNode('\u00a0');
                neu.setAttribute('href', antwort.href);
                range.insertNode(danach); range.insertNode(neu);
                range.setStart(danach, 1); range.collapse(true); restore();
            }
        }
        edited(); state();
    }
    // „[[“ direkt vor der Schreibmarke: Bereich der beiden Klammern, sonst null
    function klammern() {
        const s = getSelection(), n = s.anchorNode;
        if (!s.isCollapsed || n?.nodeType !== 3 || s.anchorOffset < 2 || n.data.slice(s.anchorOffset - 2, s.anchorOffset) !== '[[') return null;
        const r = document.createRange(); r.setStart(n, s.anchorOffset - 2); r.setEnd(n, s.anchorOffset);
        range = s.getRangeAt(0).cloneRange();
        return closest('a') ? null : r;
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
    const cmd = (label, c, extra) => entry(label, () => command(c), extra);
    // Rechtsklick-Menü füllen
    function fill(img) {
        const parts = [];
        if (img) parts.push(group('Bild', entry('Unterschrift und Fokuspunkt …', () => ed.dateien.detail(item.images.find(b => b.file === img.dataset.bild))), cmd('Links, Text fließt herum', 'img:links'), cmd('Zentriert', 'img:mitte'),
            cmd('Rechts, Text fließt herum', 'img:rechts'), cmd('Ohne Ausrichtung', 'img:'), cmd('Aus dem Text entfernen', 'img:weg')));
        else {
            const pics = el('div', { className: 'auswahlbilder' }, ...item.images.map(b => {
                const n = el('button', { type: 'button', title: b.caption || b.file, onclick: () => { closeMenu(); restore(); toText(b.file, range.cloneRange()); } },
                    el('img', { src: ed.src(b.file), alt: b.caption || b.file }));
                n.setAttribute('role', 'menuitem'); return n;
            }));
            parts.push(group('Bild einfügen', ...(item.images.length ? [pics] : []),
                entry('Neues Bild hochladen …', () => ed.dateien.waehlen(range.cloneRange()))));
            if (!range.collapsed) parts.push(group('Markierung', cmd('Fett', 'bold', '⌘B'), cmd('Kursiv', 'italic', '⌘I'), cmd('Unterstrichen', 'underline', '⌘U'),
                cmd('Rot hervorheben', 'span:rot'), cmd('Link einfügen …', 'link', '⌘K'), cmd('Formatierung entfernen', 'removeFormat'),
                entry('Kopieren', () => { restore(); document.execCommand('copy'); }, '⌘C')));
            else parts.push(group('Link', ...(closest('a') ? [cmd('Link ändern …', 'link', '⌘K'), cmd('Link entfernen', 'unlink')] : [cmd('Link zu einer Seite …', 'link', '⌘K')])));
            parts.push(group('Absatz', cmd('Text', 'block:p'), cmd('Überschrift', 'block:h2'), cmd('Zwischenüberschrift', 'block:h3'), cmd('Zitat', 'block:blockquote'),
                cmd('Aufzählung', 'insertUnorderedList'), cmd('Nummerierung', 'insertOrderedList')));
            parts.push(closest('td,th')
                ? group('Tabelle', cmd('Zeile darüber', 'row-above'), cmd('Zeile darunter', 'row+'), cmd('Spalte links', 'col-left'), cmd('Spalte rechts', 'col+'),
                    cmd('Zeile löschen', 'row-'), cmd('Spalte löschen', 'col-'), ...(text.tabelle ? [] : [cmd('Als eigenen Block herauslösen', 'table-block'), cmd('Tabelle löschen', 'table-del')]))
                : group('Einfügen', entry('Tabelle als Block darunter', () => ed.tabelleNach(text.closest('.blockkarte'))), cmd('Trennlinie', 'insertHorizontalRule')));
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
            const r = stelle(e.clientX, e.clientY);
            if (r && text.contains(r.startContainer)) { r.collapse(true); range = r; }
        }
        restore(); range = s.getRangeAt(0).cloneRange(); pick(img); state();
        fill(img); menu.hidden = false;
        menu.style.left = `${Math.max(4, Math.min(e.clientX, innerWidth - menu.offsetWidth - 8))}px`;
        menu.style.top = `${Math.max(4, Math.min(e.clientY, innerHeight - menu.offsetHeight - 8))}px`;
    }
    // Galeriebild in den Text setzen
    function toText(file, r) {
        if (!source.hidden) toggleSource();
        if (!text?.isConnected && !restore()) return;
        remember();
        const img = el('img', { src: ed.src(file), alt: '' });
        img.dataset.bild = file;
        r ||= range || (() => { const x = document.createRange(); x.selectNodeContents(text.lastElementChild || text); return x; })();
        r.collapse(false);
        r.insertNode(img);
        edited();
        img.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }
    // Datei als Link an eine Stelle im Text setzen
    function linkFile(file, label, at) {
        const a = el('a', { textContent: label });
        a.setAttribute('href', `${BASE}media/${item.id}/${encodeURIComponent(file)}`);
        at.insertNode(a);
    }

    return { textfeld, aktiv, activate, parken, schreibeIn, pick, edited, toText, linkFile,
        // Quelltextansicht verlassen, bevor sich Blöcke bewegen oder gespeichert wird
        quelleZu: () => { if (!source.hidden) toggleSource(); },
        // Die gemerkte Stelle im Text, null ohne Textfeld
        marke: () => restore() ? range.cloneRange() : null };
}
// Stelle im Text unter einem Punkt des Fensters
function stelle(x, y) {
    const p = document.caretPositionFromPoint?.(x, y);
    if (!p) return document.caretRangeFromPoint?.(x, y);
    const r = document.createRange(); r.setStart(p.offsetNode, p.offset); return r;
}
