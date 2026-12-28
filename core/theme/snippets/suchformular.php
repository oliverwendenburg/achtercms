<form class="suchform" role="search" action="<?= $site['url'] ?>suche/">
    <input type="search" name="q" value="<?= $query ?? '' ?>" placeholder="Suchen" aria-label="Suchbegriff" required>
    <button aria-label="Suchen"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="3"><circle cx="10" cy="10" r="7"/><path d="m15 15 7 7"/></svg></button>
</form>
