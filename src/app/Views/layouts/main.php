<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <?php helper('auth'); ?>
    <?php
    $uri        = service('uri');
    $isAdminPage = $uri->getSegment(1) === 'admin';

    // Which nav entry is the current page (shown as active, announced as
    // aria-current). Project pages belong to the dashboard. getSegment(2)
    // throws on a URL with no segment at all, hence the guard.
    $seg1 = $uri->getTotalSegments() >= 1 ? $uri->getSegment(1) : '';
    $seg2 = $uri->getTotalSegments() >= 1 ? $uri->getSegment(2) : '';
    $navOnDashboard = in_array($seg1, ['dashboard', 'projects'], true) || ($seg1 === 'admin' && $seg2 === '');
    $navOnSettings  = $seg1 === 'admin' && $seg2 === 'settings';
    $navOnUpdates   = $seg1 === 'admin' && $seg2 === 'updates';
    $navOnProfile   = $seg1 === 'admin' && $seg2 === 'profile';
    ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Update Server') ?> — Update Server</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <?= $this->renderSection('head') ?>
    <style>
        /* Column layout so the footer sits at the bottom on short pages
           (the login screen) without floating over long ones. */
        body { background-color: #0d1117; min-height: 100vh; display: flex; flex-direction: column; }
        main { flex: 1 0 auto; }
        main:focus { outline: none; }
        .site-footer { border-top: 1px solid #30363d; color: #8b949e; font-size: .8125rem; }
        .site-footer a { color: #c9d1d9; text-decoration: underline; }
        .site-footer a:hover { color: #79c0ff; }
        .navbar { border-bottom: 1px solid #30363d; }
        .card { border-color: #30363d; }
        .card-header { border-color: #30363d; background-color: rgba(255,255,255,.03); }
        .card-footer { border-color: #30363d; background-color: rgba(255,255,255,.02); }
        .table { --bs-table-bg: transparent; }
        .table > thead > tr > th { border-color: #30363d; color: #8b949e; font-size: .8rem; text-transform: uppercase; letter-spacing: .04em; }
        .table > tbody > tr > td { border-color: #21262d; vertical-align: middle; }
        .navbar-brand { font-weight: 700; letter-spacing: .3px; }
        code { color: #79c0ff; }
        .font-monospace { font-family: ui-monospace, "SFMono-Regular", monospace; font-size: .875em; }

        /* Keyboard users: jump past the navigation. Hidden until focused. */
        .skip-link:focus { position: fixed; top: .5rem; left: .5rem; z-index: 2000; padding: .5rem 1rem;
                           background: #0d1117; border: 1px solid #79c0ff; border-radius: .375rem; color: #fff; }

        /* Contrast. Bootstrap's stock secondary / danger / primary / success
           text colours sit around 3-4:1 on these dark surfaces, under the 4.5:1
           that small text needs. Its own dark-theme "emphasis" tokens clear it. */
        .text-secondary { color: #9da7b3 !important; }
        .text-danger { color: var(--bs-danger-text-emphasis) !important; }
        .btn-outline-secondary { --bs-btn-color: var(--bs-body-color); --bs-btn-border-color: #4b535d;
                                 --bs-btn-hover-bg: #30363d; --bs-btn-hover-border-color: #6e7681;
                                 --bs-btn-active-bg: #30363d; --bs-btn-active-border-color: #8b949e; }
        .btn-outline-primary { --bs-btn-color: var(--bs-primary-text-emphasis); }
        .btn-outline-success { --bs-btn-color: var(--bs-success-text-emphasis); }
        .btn-outline-danger  { --bs-btn-color: var(--bs-danger-text-emphasis); }

        /* Touch screens: small buttons are ~31px tall, and the row actions on
           the release table sit 4px apart (Delete next to Require). */
        @media (pointer: coarse) {
            .btn-sm { display: inline-flex; align-items: center; justify-content: center;
                      min-height: 2.75rem; min-width: 2.75rem; }
            .form-control-sm, .form-select-sm { min-height: 2.75rem; }
            .row-actions { gap: .5rem !important; }
        }

        /* A long changelog is clipped to one line in the release table; focusing
           the cell (Tab, click, tap) shows all of it. */
        .cell-clip { max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .cell-clip[tabindex] { cursor: pointer; }
        .cell-clip:focus { white-space: normal; overflow: visible; }

        /* A card whose header folds its body away (Publishing from CI). */
        .card-toggle { color: inherit; }
        .card-toggle:hover { background-color: rgba(255,255,255,.04); color: inherit; }
        .card-toggle .chevron { transition: transform .2s; }
        .card-toggle[aria-expanded="true"] .chevron { transform: rotate(180deg); }
        @media (prefers-reduced-motion: reduce) { .card-toggle .chevron { transition: none; } }
    </style>
</head>
<body>

<a class="visually-hidden-focusable skip-link" href="#main">Skip to main content</a>

<?php if (auth()->loggedIn()): ?>
<nav class="navbar navbar-expand-md bg-dark mb-4" aria-label="Main">
    <div class="container">
        <a class="navbar-brand text-white" href="<?= site_url('dashboard') ?>">
            <i aria-hidden="true" class="bi bi-cloud-upload-fill text-primary me-1"></i>Update Server
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <div class="d-flex flex-column flex-md-row gap-2 me-md-auto mt-3 mt-md-0 ms-md-3">
                <a href="<?= site_url('dashboard') ?>" class="btn btn-sm btn-outline-secondary<?= $navOnDashboard ? ' active' : '' ?>"<?= $navOnDashboard ? ' aria-current="page"' : '' ?>>
                    <i aria-hidden="true" class="bi bi-speedometer2 me-1"></i>Dashboard
                </a>
                <a href="<?= site_url('admin/settings') ?>" class="btn btn-sm btn-outline-secondary<?= $navOnSettings ? ' active' : '' ?>"<?= $navOnSettings ? ' aria-current="page"' : '' ?>>
                    <i aria-hidden="true" class="bi bi-gear me-1"></i>Settings
                </a>
                <a href="<?= site_url('admin/updates') ?>" class="btn btn-sm btn-outline-secondary<?= $navOnUpdates ? ' active' : '' ?>"<?= $navOnUpdates ? ' aria-current="page"' : '' ?>>
                    <i aria-hidden="true" class="bi bi-arrow-repeat me-1"></i>Updates
                </a>
            </div>
            <div class="d-flex gap-2 align-items-center mt-2 mt-md-0">
                <a href="<?= site_url('admin/profile') ?>" class="btn btn-sm btn-outline-secondary<?= $navOnProfile ? ' active' : '' ?>"<?= $navOnProfile ? ' aria-current="page"' : '' ?>>
                    <i aria-hidden="true" class="bi bi-person me-1"></i><?= esc(auth()->user()->username) ?>
                </a>
                <?php /* A form, not a link: a GET that logs you out can be fired by any page that embeds an image. */ ?>
                <form method="POST" action="<?= site_url('auth/logout') ?>" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="Log out" aria-label="Log out">
                        <i aria-hidden="true" class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>
<?php endif; ?>

<main id="main" tabindex="-1" class="container pb-5">
    <?php if ($flash = session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i aria-hidden="true" class="bi bi-check-circle-fill me-2"></i><?= esc($flash) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if ($flash = session()->getFlashdata('warning')): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i aria-hidden="true" class="bi bi-exclamation-triangle-fill me-2"></i><?= esc($flash) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if ($flash = session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i aria-hidden="true" class="bi bi-exclamation-triangle-fill me-2"></i><?= esc($flash) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?= $this->renderSection('content') ?>
</main>

<?php // Deliberately no version number: this layout is also used by the login
      // page, and announcing the running version to anyone who reaches it
      // saves an attacker the trouble of finding out. ?>
<footer class="site-footer py-3 mt-5">
    <div class="container d-flex flex-wrap justify-content-between gap-2">
        <span>&copy; <?= date('Y') ?> ForgeLab — MIT</span>
        <a href="https://github.com/forgelab-me/ci4-update-server" target="_blank" rel="noopener noreferrer">
            <i aria-hidden="true" class="bi bi-github me-1"></i>forgelab-me/ci4-update-server
        </a>
    </div>
</footer>

<?php // One polite live region for the whole page: copy results and the like. ?>
<div class="visually-hidden" role="status" aria-live="polite" id="liveStatus"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    'use strict';

    const live = document.getElementById('liveStatus');
    // Cleared first so the same message said twice is still announced.
    const say = function (message) {
        live.textContent = '';
        setTimeout(function () { live.textContent = message; }, 50);
    };

    // --- Copy to clipboard ------------------------------------------------
    // <button data-copy-from="#id"> copies that element's value or text.
    // navigator.clipboard only exists on HTTPS or localhost, and a self-hosted
    // server is often reached over plain HTTP, so fall back to execCommand.
    function legacyCopy(text) {
        const area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.cssText = 'position:fixed;opacity:0';
        document.body.appendChild(area);
        area.select();
        let ok = false;
        try { ok = document.execCommand('copy'); } catch (e) { /* refused */ }
        area.remove();
        return ok;
    }

    async function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            try { await navigator.clipboard.writeText(text); return true; } catch (e) { /* fall through */ }
        }
        return legacyCopy(text);
    }

    document.addEventListener('click', async function (event) {
        const button = event.target.closest('[data-copy-from]');
        if (!button) { return; }

        const source = document.querySelector(button.dataset.copyFrom);
        const text = source ? ('value' in source ? source.value : source.textContent).trim() : '';
        if (text === '') { say('Nothing to copy'); return; }

        const icon = button.querySelector('i.bi');
        const label = button.querySelector('span');
        const ok = await copyText(text);

        if (!ok) {
            // Leave the text selected so Ctrl+C is one keystroke away.
            if (source && typeof source.select === 'function') { source.select(); }
            say('Copy failed. The text is selected: press Ctrl+C to copy it.');
            return;
        }

        const wasIcon = icon && icon.className;
        const wasLabel = label && label.textContent;
        if (icon) { icon.className = 'bi bi-check2'; }
        if (label && button.hasAttribute('data-copy-label')) { label.textContent = 'Copied'; }
        say('Copied to clipboard');

        clearTimeout(button._copyTimer);
        button._copyTimer = setTimeout(function () {
            if (icon) { icon.className = wasIcon; }
            if (label && button.hasAttribute('data-copy-label')) { label.textContent = wasLabel; }
        }, 1500);
    });

    // --- Submit feedback ----------------------------------------------------
    // A POST can take a while (an upload reads and hashes the whole ZIP), and
    // with nothing changing on screen the natural move is to click again —
    // which sends it twice. Lock the form and say it is working.
    // The confirm() on the delete forms is an inline onsubmit that runs first;
    // if it was cancelled the event is already defaultPrevented and we leave it.
    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (event.defaultPrevented || form.hasAttribute('data-no-loading')) { return; }

        // Enter pressed again while the request is in flight.
        if (form.dataset.submitting === '1') { event.preventDefault(); return; }
        form.dataset.submitting = '1';

        const trigger = event.submitter || form.querySelector('[type="submit"]');

        // After the event: a button disabled during it is left out of the data.
        setTimeout(function () {
            form.querySelectorAll('[type="submit"]').forEach(function (b) { b.disabled = true; });
            if (!trigger) { return; }
            trigger.dataset.idleHtml = trigger.innerHTML;
            const text = trigger.dataset.loadingText || trigger.textContent.trim();
            trigger.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>';
            trigger.appendChild(document.createTextNode(text));
            trigger.setAttribute('aria-busy', 'true');
        }, 0);
    });

    // Back/forward restores the page from memory, spinner and all.
    window.addEventListener('pageshow', function (event) {
        if (!event.persisted) { return; }
        document.querySelectorAll('form[data-submitting]').forEach(function (form) {
            delete form.dataset.submitting;
            form.querySelectorAll('[type="submit"]').forEach(function (b) {
                b.disabled = false;
                b.removeAttribute('aria-busy');
                if (b.dataset.idleHtml) { b.innerHTML = b.dataset.idleHtml; delete b.dataset.idleHtml; }
            });
        });
    });

    // --- Tooltips that keyboard and touch can reach -----------------------
    // The explanation on a badge used to be a bare title="", which only a
    // mouse hover shows. Bootstrap's tooltip also opens on focus.
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
        new bootstrap.Tooltip(el, { container: 'body' });
    });

    // --- A refused form: take the user to the first field to fix -----------
    const invalid = document.querySelector('.is-invalid');
    if (invalid) { invalid.focus(); }
})();
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
