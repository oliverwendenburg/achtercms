'use strict';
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

