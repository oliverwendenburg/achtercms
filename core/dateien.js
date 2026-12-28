'use strict';
// Bilder und Dateien eines Eintrags: Liste, Bilddialog mit Fokuspunkt, Verkleinern und Hochladen.
// Kennt ed.item, ed.holder, ed.msg, ed.geaendert, ed.src, ed.karten und setzt über ed.text in den Text ein.
function dateien(ed) {
    const { item, holder, msg } = ed;
    const list = document.getElementById('bilder'), eingabe = document.getElementById('files');
    const loeschen = [];       // beim nächsten Speichern in den Papierkorb
    let uploadTarget = null;   // Stelle im Text, an die das Hochgeladene kommt

    // Galeriebild verschieben
    function reorder(from, to) {
        if (to < 0 || to >= item.images.length || from === to) return;
        item.images.splice(to, 0, ...item.images.splice(from, 1));
        ed.geaendert(); draw();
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
        ed.karten().forEach((k, i) => {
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
        ed.karten().forEach(k => ohne(k.daten, file));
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
        ed.text.edited(); draw();
    }
    // Andere Datei löschen (sie wandert beim Speichern in den Papierkorb)
    function removeDatei(d) {
        const orte = verwendet(d.file);
        if (!confirm(orte.length ? `„${d.title}“ wird in Block ${orte.join(', ')} verwendet. Trotzdem löschen?` : `„${d.title}“ löschen?`)) return;
        item.dateien.splice(item.dateien.indexOf(d), 1);
        loeschen.push(d.file);
        austragen(d.file);
        ed.text.edited(); draw();
    }
    const groesse = b => b >= 1048576 ? (b / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB';
    // Dateiliste neu zeichnen, samt den Auswahlen in den Blöcken
    function draw() {
        list.replaceChildren(...item.images.map(b => el('figure', {},
            el('img', { src: ed.src(b.file), alt: '', loading: 'lazy', draggable: false, title: 'Ziehen: sortieren · Klicken: bearbeiten' }),
            el('button', { type: 'button', className: 'unterschrift' + (b.caption ? '' : ' leer'), textContent: b.caption || 'Bildunterschrift hinzufügen', onclick: () => detail(b) }),
            el('div', {},
                button('Bearbeiten', 'Unterschrift und Fokuspunkt', () => detail(b)),
                button('Einfügen', 'an der Schreibmarke in den Text einfügen', () => ed.text.toText(b.file)),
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
                button('Link', 'an der Schreibmarke als Link in den Text setzen', () => { const r = ed.text.marke(); if (r) { ed.text.linkFile(d.file, d.title, r); ed.text.edited(); } }),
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
            b.focus = `${clamp(x)} ${clamp(y)}`; ed.geaendert(); show();
        };
        big.addEventListener('load', show);
        big.addEventListener('click', e => {
            const r = big.getBoundingClientRect();
            setFocus((e.clientX - r.left) / r.width * 100, (e.clientY - r.top) / r.height * 100);
        });
        const caption = el('textarea', { rows: 6, value: b.caption, placeholder: 'Was ist zu sehen? Wer? Wann?', oninput: e => { b.caption = e.target.value; ed.geaendert(); } });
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
                button('In den Text einfügen', '', () => { close(); ed.text.toText(b.file); }),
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
            ed.text.activate(ziel);
            ed.text.toText(item.images[from].file, stelle(ev.clientX, ev.clientY));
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
                    if (at) ed.text.linkFile(name, title, at);
                }
                neu.push(name); ed.geaendert(); draw();
            } catch (err) { msg.classList.add('fehler'); msg.textContent = `${file.name}: ${err.message}`; break; }
        }
        return neu;
    }
    eingabe.addEventListener('change', async e => {
        const before = item.images.length, at = uploadTarget; uploadTarget = null;
        await upload([...e.target.files], at); e.target.value = '';
        // Aus dem Rechtsklick-Menü heraus hochgeladen: gleich an der Stelle einfügen (rückwärts, damit die Reihenfolge stimmt)
        if (at) item.images.slice(before).reverse().forEach(b => ed.text.toText(b.file, at.cloneRange()));
    });
    eingabe.addEventListener('cancel', () => { uploadTarget = null; });
    const zone = document.getElementById('ablage');
    zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('ueber'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('ueber'));
    zone.addEventListener('drop', e => { e.preventDefault(); zone.classList.remove('ueber'); upload([...e.dataTransfer.files]); });

    item.hochladen = upload;   // für die Auswahlen in felder.js
    return { zeichnen: draw, detail, loeschen,
        // Dateien wählen lassen und an der Stelle r einsetzen
        waehlen: r => { uploadTarget = r; eingabe.click(); } };
}
