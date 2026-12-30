'use strict';
// Dialog zum Setzen eines Links: Seiten und Artikel nach Titel finden oder eine Adresse nach außen eingeben.
const linkDialog = (() => {
    let dialog, feld, liste, weg, ziele = null, treffer = [], wahl = 0, fertig = null;

    // Vergleich ohne Groß- und Kleinschreibung und Akzente
    const glatt = s => s.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '').replace(/ß/g, 'ss');
    // Adresse nach außen oder auf der eigenen Website, sonst null
    function adresse(t) {
        if (/^(https?:\/\/.|mailto:.|\/|#)/i.test(t)) return t;
        if (/^www\.\S+$/i.test(t)) return 'https://' + t;
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(t) ? 'mailto:' + t : null;
    }
    // Antwort merken und schließen
    function ende(antwort) {
        const f = fertig; fertig = null;
        if (dialog.open) dialog.close();
        f?.(antwort);
    }
    // Treffer n hervorheben, am Ende wieder vorn
    function markiere(n) {
        wahl = treffer.length ? (n + treffer.length) % treffer.length : 0;
        [...liste.children].forEach((li, i) => li.setAttribute('aria-selected', i === wahl));
        const li = liste.children[wahl];
        if (li) { feld.setAttribute('aria-activedescendant', li.id); li.scrollIntoView({ block: 'nearest' }); } else feld.removeAttribute('aria-activedescendant');
    }
    // Treffer zur Eingabe zeigen
    function suche() {
        const t = feld.value.trim(), worte = glatt(t).split(/\s+/).filter(Boolean), url = adresse(t);
        // Titel vor Ort, Wortanfang vor Wortmitte
        const rang = z => glatt(z.titel).startsWith(worte[0] || '') ? 0 : worte.every(w => glatt(z.titel).includes(w)) ? 1 : 2;
        treffer = url ? [{ href: url, titel: url, ort: 'Adresse verwenden' }]
            : (ziele || []).filter(z => worte.every(w => glatt(`${z.titel} ${z.ort}`).includes(w)))
                .sort((a, b) => rang(a) - rang(b) || a.titel.localeCompare(b.titel, 'de')).slice(0, 50);
        liste.replaceChildren(...treffer.map((z, i) => {
            const li = el('li', { id: `linkziel-${i}`, onclick: () => ende({ href: z.href, titel: z.titel }) },
                el('span', { textContent: z.titel }), el('small', { textContent: [z.ort, z.entwurf ? 'Entwurf' : ''].filter(Boolean).join(' · ') }));
            li.setAttribute('role', 'option'); li.addEventListener('mousemove', () => wahl !== i && markiere(i));
            return li;
        }));
        if (!treffer.length) liste.append(el('li', { className: 'leer', textContent: ziele ? 'Nichts gefunden. Adressen nach außen beginnen mit https://' : 'Wird geladen …' }));
        markiere(0);
    }
    // Dialog beim ersten Aufruf anlegen
    function bauen() {
        feld = el('input', { type: 'text', placeholder: 'Titel oder https://…', autocomplete: 'off', spellcheck: false });
        feld.setAttribute('role', 'combobox'); feld.setAttribute('aria-label', 'Ziel des Links'); feld.setAttribute('aria-controls', 'linkziele'); feld.setAttribute('aria-expanded', 'true');
        liste = el('ul', { id: 'linkziele' }); liste.setAttribute('role', 'listbox');
        weg = button('Link entfernen', '', () => ende({ entfernen: true }));
        dialog = el('dialog', { className: 'linkdialog' }, feld, liste, el('footer', {}, weg, button('Abbrechen', '', () => ende(null))));
        dialog.setAttribute('aria-label', 'Link setzen');
        feld.addEventListener('input', e => { e.stopPropagation(); suche(); });
        feld.addEventListener('keydown', e => {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); markiere(wahl + (e.key === 'ArrowDown' ? 1 : -1)); }
            if (e.key === 'Enter') { e.preventDefault(); const z = treffer[wahl]; if (z) ende({ href: z.href, titel: z.titel }); }
        });
        // Escape selbst behandeln: Das Ereignis „close“ kommt verzögert, bis dahin stünde die Schreibmarke am Anfang
        dialog.addEventListener('keydown', e => { if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); ende(null); } });
        dialog.addEventListener('cancel', e => { e.preventDefault(); ende(null); });
        dialog.addEventListener('close', () => { if (!dialog.open) ende(null); });
        dialog.addEventListener('click', e => { if (e.target === dialog) ende(null); });
        document.body.append(dialog);
    }
    // href: bisherige Adresse eines vorhandenen Links, sonst null.
    // Antwort: { href, titel }, { entfernen: true } oder null bei Abbruch.
    return function (href) {
        if (!dialog) bauen();
        ende(null);
        return new Promise(ok => {
            fertig = ok;
            weg.hidden = href === null;
            const intern = href?.startsWith('seite:');
            feld.value = href && !intern ? href.replace(BASE + 'media/', 'media/') : '';
            suche(); dialog.showModal(); feld.focus(); feld.select();
            const zeige = () => {
                suche();
                if (!intern) return;
                const i = treffer.findIndex(z => z.href === href);
                if (i >= 0) markiere(i);
            };
            if (ziele) return zeige();
            fetch(BASE + 'admin/ziele', { cache: 'no-store' }).then(r => r.ok ? r.json() : Promise.reject())
                .then(z => { ziele = z; if (fertig) zeige(); })
                .catch(() => { liste.replaceChildren(el('li', { className: 'leer', textContent: 'Die Seiten lassen sich gerade nicht laden. Adressen mit https:// gehen trotzdem.' })); });
        });
    };
})();
