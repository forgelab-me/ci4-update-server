<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Server</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <?= view('partials/head_assets') ?>
</head>
<body class="landing">

<a class="visually-hidden-focusable skip-link" href="#main">Skip to main content</a>

<nav class="navbar" aria-label="Main">
    <div class="container">
        <span class="navbar-brand fw-bold text-white">
            <i aria-hidden="true" class="bi bi-cloud-upload-fill text-primary me-2"></i>Update Server
        </span>
        <a href="<?= site_url('dashboard') ?>" class="btn btn-sm btn-outline-secondary">
            <i aria-hidden="true" class="bi bi-lock me-1"></i>Dashboard
        </a>
    </div>
</nav>

<main id="main" tabindex="-1">

<!-- Hero -->
<section class="hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <p class="eyebrow fw-semibold small mb-2 text-uppercase">Software Distribution</p>
                <h1>Ship updates to your<br>apps with one API call.</h1>
                <p class="mt-3">
                    A lightweight self-hosted update server. Upload a release, get a versioned endpoint.
                    Your app checks for updates, downloads the ZIP — done.
                </p>
                <div class="d-flex gap-2 mt-4 flex-wrap">
                    <a href="#api" class="btn btn-primary">
                        <i aria-hidden="true" class="bi bi-code-slash me-2"></i>API Reference
                    </a>
                    <?php if (! empty($publicProjects)): ?>
                    <a href="#projects" class="btn btn-outline-secondary">
                        <i aria-hidden="true" class="bi bi-box-seam me-2"></i>Browse Projects
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="d-flex gap-3">
                    <div class="stat-card flex-fill text-center">
                        <div class="num text-primary"><?= $totalProjects ?></div>
                        <div class="lbl">Project<?= $totalProjects !== 1 ? 's' : '' ?></div>
                    </div>
                    <div class="stat-card flex-fill text-center">
                        <div class="num text-success"><?= $totalReleases ?></div>
                        <div class="lbl">Release<?= $totalReleases !== 1 ? 's' : '' ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- API Reference -->
<section class="py-5" id="api">
    <div class="container">

        <h2 class="section-title">API Reference</h2>

        <div class="row g-5">
            <div class="col-lg-6">

                <div class="endpoint p-3 d-flex align-items-start gap-3">
                    <div>
                        <span class="method bg-success text-white">GET</span>
                    </div>
                    <div>
                        <div class="path">/api/<span class="text-warning">{slug}</span>/latest.json</div>
                        <div class="desc mt-1">Returns the latest release metadata as JSON.</div>
                    </div>
                </div>

                <div class="endpoint p-3 d-flex align-items-start gap-3">
                    <div>
                        <span class="method bg-success text-white">GET</span>
                    </div>
                    <div>
                        <div class="path">/api/<span class="text-warning">{slug}</span>/files/<span class="text-warning">{version}</span>/release.zip</div>
                        <div class="desc mt-1">Downloads the release archive for a given version.</div>
                    </div>
                </div>

                <div class="endpoint p-3 d-flex align-items-start gap-3">
                    <div>
                        <span class="method bg-success text-white">GET</span>
                    </div>
                    <div>
                        <div class="path">/api/<span class="text-warning">{slug}</span>/files/<span class="text-warning">{version}</span>/manifest.json</div>
                        <div class="desc mt-1">Downloads the manifest file for a given version.</div>
                    </div>
                </div>

                <div class="note-box mt-4 p-3">
                    <p class="small mb-2 text-muted-app">
                        <i aria-hidden="true" class="bi bi-lock-fill me-1 text-warning"></i>
                        <strong class="text-white">Protected projects</strong> require a Bearer token:
                    </p>
                    <pre class="snippet">Authorization: Bearer <span class="hl">&lt;token&gt;</span></pre>
                </div>

            </div>

            <div class="col-lg-6">
                <p class="small text-secondary mb-2">Example response — <code>latest.json</code></p>
                <pre class="snippet">{
  <span class="hl">"version"</span>:      "1.4.2",
  <span class="hl">"changelog"</span>:    "Bug fixes and performance improvements.",
  <span class="hl">"date"</span>:         "2026-06-06",
  <span class="hl">"zip_url"</span>:      "<?= rtrim(base_url(), '/') ?>/api/my-app/files/1.4.2/release.zip",
  <span class="hl">"manifest_url"</span>: "<?= rtrim(base_url(), '/') ?>/api/my-app/files/1.4.2/manifest.json"
}</pre>

                <p class="small text-secondary mt-4 mb-2">Check for updates in your app</p>
                <pre class="snippet"><span class="cmd">curl</span> <?= rtrim(base_url(), '/') ?>/api/<span class="hl">my-app</span>/latest.json</pre>

                <p class="small text-secondary mt-3 mb-2">Protected project</p>
                <pre class="snippet"><span class="cmd">curl</span> -H "Authorization: Bearer <span class="hl">&lt;token&gt;</span>" \
     <?= rtrim(base_url(), '/') ?>/api/<span class="hl">my-app</span>/latest.json</pre>
            </div>
        </div>

    </div>
</section>

<!-- Public Projects -->
<?php if (! empty($publicProjects)): ?>
<section class="py-5 border-top section-ruled" id="projects">
    <div class="container">

        <h2 class="section-title">Public Projects</h2>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Project</th>
                        <th>Slug</th>
                        <th>Latest version</th>
                        <th>Released</th>
                        <th>Endpoint</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($publicProjects as $p): ?>
                    <?php $latest = $latestByProject[$p['id']] ?? null; ?>
                    <tr class="project-row">
                        <td class="fw-semibold"><?= esc($p['name']) ?></td>
                        <td><code><?= esc($p['slug']) ?></code></td>
                        <td>
                            <?php if ($latest): ?>
                                <span class="badge bg-success"><?= esc($latest['version']) ?></span>
                            <?php else: ?>
                                <span class="text-secondary small">No releases</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-secondary small">
                            <?= $latest ? esc($latest['released_at']) : '—' ?>
                        </td>
                        <td>
                            <?php $url = site_url("api/{$p['slug']}/latest.json") ?>
                            <span class="font-monospace small text-secondary" id="ep-<?= $p['id'] ?>">
                                <?= esc($url) ?>
                            </span>
                            <button type="button" class="copy-btn ms-1"
                                    onclick="copyText('<?= esc($url, 'js') ?>', this)"
                                    aria-label="Copy endpoint URL for <?= esc($p['name']) ?>" title="Copy">
                                <i aria-hidden="true" class="bi bi-copy"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </div>
</section>
<?php endif; ?>

</main>

<?php // This page is public: no version number here either. ?>
<footer class="site-footer py-4 mt-2">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>&copy; <?= date('Y') ?> ForgeLab &mdash; MIT</span>
        <span class="d-flex flex-wrap gap-3">
            <a href="https://github.com/forgelab-me/ci4-update-server" target="_blank" rel="noopener noreferrer">
                <i aria-hidden="true" class="bi bi-github me-1"></i>forgelab-me/ci4-update-server
            </a>
            <a href="<?= site_url('dashboard') ?>">Dashboard</a>
        </span>
    </div>
</footer>

<span class="visually-hidden" role="status" id="copyStatus"></span>

<?= view('partials/body_scripts') ?>
<script>
function copyText(text, btn) {
    const icon   = btn.querySelector('i');
    const status = document.getElementById('copyStatus');
    navigator.clipboard.writeText(text).then(() => {
        icon.className = 'bi bi-check2 text-success';
        status.textContent = 'Copied to clipboard';
        setTimeout(() => {
            icon.className = 'bi bi-copy';
            status.textContent = '';
        }, 1500);
    });
}
</script>
</body>
</html>


