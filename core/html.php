<?php
// Erlaubnisliste für den Text aus dem Editor. Alles andere wird entfernt oder ausgepackt.
const BLOCK = ['class'];
const TAGS = [
    'p' => BLOCK, 'br' => [], 'hr' => [], 'h2' => BLOCK, 'h3' => BLOCK, 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
    'sup' => [], 'sub' => [], 'span' => ['class'], 'ul' => [], 'ol' => [], 'li' => BLOCK, 'blockquote' => BLOCK,
    'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'td' => ['colspan', 'rowspan', 'class'], 'th' => ['colspan', 'rowspan', 'class'],
    'a' => ['href'], 'img' => ['src', 'alt', 'class', 'width', 'data-bild'],
];
// Gestaltung nur über diese Klassen, kein freies style-Attribut
const CLASSES = ['img' => ['links', 'rechts', 'mitte'], 'span' => ['rot', 'klein', 'gross'], '*' => ['mitte', 'ende', 'block']];
const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'svg', 'math', 'template', 'noscript'];

// Filtert Editor-HTML auf die Erlaubnisliste
function clean_html(string $html): string {
    if (trim($html) === '') return '';
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div id="root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $doc->getElementsByTagName('div')->item(0);
    clean_node($root);
    $out = '';
    foreach ($root->childNodes as $c) $out .= $doc->saveHTML($c);
    return trim($out);
}
// Prüft rekursiv Elemente und Attribute
function clean_node(DOMNode $node): void {
    foreach (iterator_to_array($node->childNodes) as $c) {
        if ($c instanceof DOMText) continue;
        if (!$c instanceof DOMElement || in_array($c->tagName, DROP, true)) { $node->removeChild($c); continue; }
        clean_node($c);
        $tag = $c->tagName;
        if ($tag === 'strike') {
            $p = $c->ownerDocument->createElement('s');
            while ($c->firstChild) $p->appendChild($c->firstChild);
            $node->replaceChild($p, $c); continue;
        }
        if ($tag === 'div') {   // Editoren erzeugen gern <div> statt <p>
            $p = $c->ownerDocument->createElement('p');
            while ($c->firstChild) $p->appendChild($c->firstChild);
            $node->replaceChild($p, $c); continue;
        }
        if (!isset(TAGS[$tag])) {
            while ($c->firstChild) $node->insertBefore($c->firstChild, $c);
            $node->removeChild($c); continue;
        }
        foreach (iterator_to_array($c->attributes) as $a) {
            $v = trim($a->value);
            $ok = in_array($a->name, TAGS[$tag], true) && match ($a->name) {
                'href' => (bool)preg_match('~^(https?:|mailto:|/|#|media/|seite:[\w-]+$|[\w./-]+$)~i', $v),
                'src' => str_starts_with($v, 'media/') && !str_contains($v, '..'),
                'class' => in_array($v, CLASSES[$tag] ?? CLASSES['*'], true),
                'width', 'colspan', 'rowspan' => ctype_digit($v),
                default => true,
            };
            if (!$ok) $c->removeAttribute($a->name);
        }
        if ($tag === 'img') {
            foreach (iterator_to_array($c->attributes) as $a) $c->setAttribute($a->name, str_replace(['"', '<', '>', '='], '', $a->value));
            if ($c->hasAttribute('data-bild')) $c->removeAttribute('src');
        }
        if ($tag === 'img' && !$c->hasAttribute('src') && !$c->hasAttribute('data-bild')) $node->removeChild($c);
    }
}
