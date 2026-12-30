'use strict';
// Der Editor eines Eintrags: Blöcke, Speichern und das Zusammenspiel mit schreiben.js und dateien.js
function editor() {
    const item = JSON.parse(form.dataset.item);
    const holder = document.getElementById('bloecke'), msg = document.getElementById('meldung');
    let dirty = false, aenderungen = 0, speichert = false;   // Zähler, damit Eingaben während des Speicherns nicht als gespeichert gelten
    window.editorDirty = () => dirty; window.editorClean = () => { dirty = false; };
    const src = f => `${BASE}media/${item.id}/_400/${encodeURIComponent(f)}`;

    // Angaben der Module: je Bereich alle benannten Felder, Namen mit [] als Liste
    const eigenschaften = () => Object.fromEntries([...form.querySelectorAll('[data-eigenschaften]')].map(bereich => {
        const werte = {};
        bereich.querySelectorAll('[name]').forEach(n => {
            if (n.disabled || ((n.type === 'checkbox' || n.type === 'radio') && !n.checked)) return;
            const liste = n.name.endsWith('[]'), name = liste ? n.name.slice(0, -2) : n.name;
            const w = n.multiple ? [...n.selectedOptions].map(o => o.value) : n.value;
            if (liste) (werte[name] ||= []).push(...[w].flat()); else werte[name] = w;
        });
        return [bereich.dataset.eigenschaften, werte];
    }));
    const reset = document.getElementById('zurueck');
    const changed = () => { dirty = true; aenderungen++; reset.disabled = false; msg.textContent = 'Nicht gespeichert'; msg.classList.remove('fehler'); };
    // Zurück zum Stand auf dem Server
    reset.addEventListener('click', () => {
        if (!confirm('Alle Änderungen seit dem letzten Speichern verwerfen?')) return;
        dirty = false; location.reload();
    });

    form.addEventListener('input', changed);
    form.addEventListener('submit', e => e.preventDefault());
    addEventListener('beforeunload', e => { if (dirty) e.preventDefault(); });
    // Gemeinsames Objekt der drei Teile. text und dateien kommen nacheinander dazu, gebraucht werden sie erst beim Bedienen.
    const ed = { item, form, holder, msg, geaendert: changed, src, karten: () => karten(), herausloesen, tabelleNach };
    const text = ed.text = schreiben(ed), ablage = ed.dateien = dateien(ed);
    form.editor = ed;   // für Skripte von Modulen: item, geaendert, holder und item.hochladen

    // Eintrag als Entwurf oder online speichern
    async function save(status) {
        if (speichert) return;   // Doppelklick
        text.quelleZu();
        if (!form.reportValidity()) return;
        msg.classList.remove('fehler'); msg.textContent = 'Speichere …';
        holder.querySelectorAll('.textblock').forEach(n => n.lesen());
        const stand = aenderungen, weg = ablage.loeschen.length;
        speichert = true;
        try {
            const r = await send(`admin/save/${item.id}`, {
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ version: item.version, status, title: form.elements.title.value, date: form.elements.date?.value,
                    parent: form.elements.parent?.value, area: form.elements.area?.value,
                    template: form.elements.template?.value, felder: item.felder, eigenschaften: eigenschaften(),
                    bloecke: sammeln(holder), images: item.images, dateien: item.dateien, loeschen: ablage.loeschen }),
            });
            item.version = r.version; ablage.loeschen.splice(0, weg);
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
    const BRUCH = { '': '¹⁄₁', '1/4': '¼', '1/3': '⅓', '1/2': '½', '2/3': '⅔', '3/4': '¾' };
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
            onclick: e => aufklappen(e, group('Breite', ...['', ...item.breiten].map(w => wahl(BRUCH[w], (daten.breite || '') === w, () => { k.setzeBreite(w); changed(); })))) });
        k.setzeBreite = w => {
            if (w && !fest) daten.breite = w; else delete daten.breite;
            k.dataset.breite = (daten.breite || '').replace('/', '-'); breite.textContent = BRUCH[daten.breite || ''];
            if (k.parentElement) luecken(k.parentElement);
        };
        k.setzeBreite(daten.breite);
        k.kopf = el('header', {}, el('span', { className: 'griff', title: 'Ziehen zum Verschieben', innerHTML: item.symbole.griff }),
            el('span', { className: 'blockname', title: titel, innerHTML: art?.symbol || '' }, el('b', { textContent: titel })), breite,
            el('button', { type: 'button', className: 'mehr', title: 'Block verschieben oder entfernen', innerHTML: item.symbole.mehr, onclick: e => aufklappen(e, ...blockmenue(k)) }));
        const inhalt = Object.entries(art?.felder || {}).map(([name, d]) =>
            d.typ === 'html' ? k.text = text.textfeld(daten[name] || '', h => { daten[name] = h; }, !!d.tabelle) : feldOderListe(name, d, daten, changed, item));
        if (art?.innen) { k.innen = el('div', { className: 'ebene' }, ...(innen || []).map(b => karte(b))); beobachten(k.innen); inhalt.push(k.innen, dazu(k.innen)); }
        k.append(k.kopf, el('div', { className: 'blockinhalt' }, ...inhalt));
        if (daten.typ !== 'seitengalerie') k.append(el('button', { type: 'button', className: 'plus', textContent: '＋', title: 'Block danach einfügen',
            onclick: e => einfuegen(e, k.parentElement, neu => k.after(...neu), REST[daten.breite]) }));
        return k;
    }
    // Auswahl neuer Blöcke. setzen(karten) fügt sie ein, breite gilt neben einem schmaleren Block.
    function einfuegen(e, ebene, setzen, breite = '') {
        const neu = (...daten) => {
            const k = daten.map(d => karte(d));
            setzen(k); changed(); ablage.zeichnen(); text.aktiv(k[0]);
            k[0].scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            const t = k[0].text || k[0].querySelector('.textblock');
            if (t) text.schreibeIn(t);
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
    // Freien Platz am Ende jeder Reihe mit einem ＋ füllen; ein Block, der dort entsteht, bekommt gleich die passende Breite
    function luecken(ebene) {
        const spalten = b => { const [z, n] = (b || '1/1').split('/'); return 12 * z / n; }, soll = new Map(), reihe = kinder(ebene);
        let belegt = 0;
        reihe.forEach((k, i) => {
            belegt += spalten(k.daten.breite);
            const naechste = reihe[i + 1];
            if (naechste && belegt + spalten(naechste.daten.breite) <= 12) return;
            const passt = item.breiten.filter(b => spalten(b) <= 12 - belegt).sort((a, b) => spalten(b) - spalten(a))[0];
            if (passt) soll.set(k, passt);
            belegt = 0;
        });
        // Nur ändern, was nicht stimmt: Der Beobachter ruft nach jeder Änderung wieder hier an
        [...ebene.children].filter(n => n.matches('.luecke')).forEach(n => {
            const k = n.previousElementSibling;
            if (k && soll.get(k) === n.breite) soll.delete(k); else n.remove();
        });
        soll.forEach((b, k) => { const n = el('button', { type: 'button', className: 'luecke', breite: b, textContent: `＋ ${BRUCH[b]}`, title: 'Block in den freien Bereich einfügen',
            onclick: e => einfuegen(e, ebene, neu => k.after(...neu), b) }); n.dataset.breite = b.replace('/', '-'); k.after(n); });
    }
    // Lücken nach jedem Einfügen, Verschieben und Entfernen in einer Ebene neu bestimmen
    function beobachten(ebene) {
        new MutationObserver(() => luecken(ebene)).observe(ebene, { childList: true });
        luecken(ebene);
    }
    // Block in einen neuen Abschnitt setzen, der seine Breite übernimmt
    function packen(k) {
        const a = karte({ typ: 'abschnitt', breite: k.daten.breite });
        k.before(a); k.setzeBreite(''); a.innen.append(k); return a;
    }
    // Tabelle aus dem Text lösen: Der Text danach bekommt einen eigenen Block
    function herausloesen(tab) {
        const feld = tab.closest('.textblock'), k = feld.closest('.blockkarte');
        if (k.daten.breite && darfHinein(k, 1)) packen(k);
        let oben = tab; while (oben.parentElement !== feld) oben = oben.parentElement;
        const rest = el('div'); while (oben.nextSibling) rest.append(oben.nextSibling);
        const inhalt = n => n.textContent.trim() || n.querySelector('img,hr,table');
        const html = tab.outerHTML; tab.remove(); if (oben !== tab && !inhalt(oben)) oben.remove();
        const neu = [karte({ typ: 'tabelle', html }), ...(inhalt(rest) ? [karte({ typ: 'text', html: rest.innerHTML })] : [])];
        k.after(...neu);
        if (k.daten.typ === 'text' && !inhalt(feld)) { text.parken(); k.remove(); }
        text.schreibeIn(neu[0].text);
    }
    // Leere Tabelle als Block unter die Karte k setzen
    function tabelleNach(k) {
        const n = karte({ typ: 'tabelle' });
        k.after(n); changed(); text.schreibeIn(n.text);
    }
    // Menü eines Blocks
    function blockmenue(k) {
        const geschwister = kinder(k.parentElement), i = geschwister.indexOf(k), aussen = k.parentElement.closest('.blockkarte');
        const tun = (label, fn) => entry(label, () => { text.quelleZu(); text.pick(null); fn(); changed(); });
        const teile = [group('Verschieben', ...(i > 0 ? [tun('Nach vorn', () => geschwister[i - 1].before(k))] : []),
            ...(i < geschwister.length - 1 ? [tun('Nach hinten', () => geschwister[i + 1].after(k))] : []),
            ...(aussen ? [tun('Aus dem Abschnitt heben', () => { k.setzeBreite(''); aussen.after(k); })] : []))];
        const abschnitt = [...(item.arten.abschnitt && darfHinein(k, 1) ? [tun('In einen Abschnitt setzen', () => packen(k))] : []),
            ...(k.innen ? [tun('Abschnitt auflösen, Inhalt behalten', () => { const inhalt = kinder(k.innen); text.parken(); k.before(...inhalt); k.remove(); })] : [])];
        if (abschnitt.length) teile.push(group('Abschnitt', ...abschnitt));
        teile.push(group('Block', entry('Entfernen', () => {
            const frage = k.innen && kinder(k.innen).length ? 'Abschnitt mit allen Blöcken darin entfernen?' : 'Block entfernen?';
            if (k.daten.typ !== 'seitengalerie' && !confirm(frage + ' Die Dateien bleiben in der Liste.')) return;
            text.quelleZu(); text.parken(); text.pick(null); k.remove(); changed();
        })));
        return teile.filter(n => n.children.length > 1);
    }
    holder.addEventListener('focusin', e => { if (!e.target.closest('.kontext')) text.aktiv(e.target.closest('.blockkarte')); });
    holder.addEventListener('click', e => { const k = e.target.closest('.blockkarte'); if (k && !e.target.closest('.plus, .dazu, .luecke')) text.aktiv(k); });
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
            text.quelleZu(); text.pick(null);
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
    holder.append(...item.bloecke.map(b => karte(b))); beobachten(holder);
    ablage.zeichnen(); text.aktiv(karten().find(k => k.text));
    felderZeichnen(item, changed);
}

const form = document.getElementById('editor');
if (form) editor();
