<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php helper('number') ?>

<div class="d-flex align-items-center mb-4">
    <a href="<?= site_url('dashboard') ?>" class="btn btn-outline-secondary btn-sm me-3"
       aria-label="Back to dashboard" title="Back to dashboard">
        <i aria-hidden="true" class="bi bi-arrow-left"></i>
    </a>
    <h1 class="h3 mb-0 fw-bold"><?= esc($project['name']) ?></h1>
    <?php if ($project['token']): ?>
        <span class="badge bg-warning text-dark ms-3"><i aria-hidden="true" class="bi bi-lock-fill me-1"></i>Protected</span>
    <?php else: ?>
        <span class="badge bg-secondary ms-3"><i aria-hidden="true" class="bi bi-unlock me-1"></i>Public</span>
    <?php endif; ?>
</div>

<div class="row g-4">

    <?php /* Project settings */ ?>
    <div class="col-lg-5 d-flex flex-column gap-4">
        <div class="card">
            <div class="card-header">
                <i aria-hidden="true" class="bi bi-gear-fill me-2"></i>Project Settings
            </div>
            <div class="card-body">
                <form method="POST" action="<?= site_url("projects/{$project['id']}/update") ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="projName" class="form-label">Name</label>
                        <input type="text" id="projName" name="name" class="form-control<?= field_invalid('name') ?>"
                            value="<?= esc(old('name', $project['name'], false)) ?>" required<?= field_aria('name', 'projName-error') ?>>
                        <?= field_feedback('name', 'projName-error') ?>
                    </div>
                    <div class="mb-3">
                        <label for="projSlug" class="form-label">Slug</label>
                        <input type="text" id="projSlug" name="slug" class="form-control font-monospace<?= field_invalid('slug') ?>"
                            value="<?= esc(old('slug', $project['slug'], false)) ?>"
                            pattern="[a-z0-9\-]+" required<?= field_aria('slug', 'projSlug-error') ?>>
                        <?= field_feedback('slug', 'projSlug-error') ?>
                    </div>
                    <div class="mb-4">
                        <label for="tokenInput" class="form-label">
                            API Token
                            <span class="text-muted fw-normal small">— empty = public</span>
                        </label>
                        <div class="input-group">
                            <input type="text" id="tokenInput" name="token"
                                class="form-control font-monospace"
                                value="<?= esc(old('token', $project['token'] ?? '', false)) ?>"
                                autocomplete="off">
                            <button type="button" class="btn btn-outline-secondary" data-copy-from="#tokenInput"
                                    aria-label="Copy API token" title="Copy API token">
                                <i aria-hidden="true" class="bi bi-clipboard"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" id="genToken"
                                    aria-label="Generate a random token" title="Generate a random token">
                                <i aria-hidden="true" class="bi bi-arrow-clockwise"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i aria-hidden="true" class="bi bi-floppy-fill me-1"></i>Save Changes
                    </button>
                </form>
            </div>
        </div>

        <?php /* Kept apart from Save: the two sat side by side and one slip apart. */ ?>
        <div class="card border-danger">
            <div class="card-header border-danger text-danger-emphasis">
                <i aria-hidden="true" class="bi bi-exclamation-octagon me-2"></i>Danger zone
            </div>
            <div class="card-body">
                <p class="small text-secondary">
                    Deletes this project, its <?= count($releases) ?> release<?= count($releases) === 1 ? '' : 's' ?>
                    and their archives, and revokes its publish tokens. This cannot be undone.
                </p>
                <form method="POST"
                    action="<?= site_url("projects/{$project['id']}/delete") ?>"
                    onsubmit="return confirm('Delete «<?= esc($project['name'], 'js') ?>» and ALL its releases?\n\nThis cannot be undone.')">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i aria-hidden="true" class="bi bi-trash3 me-1"></i>Delete Project
                    </button>
                </form>
            </div>
        </div>
    </div>

    <?php /* Upload form */ ?>
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">
                <i aria-hidden="true" class="bi bi-cloud-upload-fill me-2"></i>Upload New Release
            </div>
            <div class="card-body">
                <form method="POST"
                    action="<?= site_url("projects/{$project['id']}/releases") ?>"
                    enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <?php // After a refused upload the form comes back as it was typed. The
                          // release date is always posted, so its presence tells "came back
                          // from a refusal" from "first visit" — which an unticked checkbox
                          // cannot, since it posts nothing. ?>
                    <?php $cameBack = old('released_at', null, false) !== null; ?>
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="releaseDate" class="form-label">Release Date</label>
                            <input type="date" id="releaseDate" name="released_at" class="form-control"
                                value="<?= esc(old('released_at', date('Y-m-d'), false)) ?>">
                        </div>
                        <div class="col-12">
                            <label for="releaseChangelog" class="form-label">Changelog</label>
                            <textarea id="releaseChangelog" name="changelog" class="form-control" rows="3"
                                placeholder="What's new in this release?"><?= esc(old('changelog', '', false)) ?></textarea>
                        </div>
                        <div class="col-12">
                            <label for="zipFile" class="form-label">
                                ZIP Archive <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <input type="file" id="zipFile" name="zip_file" class="form-control<?= field_invalid('zip_file') ?>"
                                accept=".zip,application/zip" required<?= field_aria('zip_file', 'zipFile-error', 'zipHelp') ?>>
                            <?= field_feedback('zip_file', 'zipFile-error') ?>
                            <div class="form-text" id="zipHelp">
                                <i aria-hidden="true" class="bi bi-info-circle me-1"></i>
                                The <code>manifest.json</code> is read automatically from inside the ZIP — version, covered directories and file hashes are extracted from it.
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox"
                                    name="set_latest" id="setLatest" value="1"
                                    <?= ($cameBack ? old('set_latest', null, false) : '1') ? 'checked' : '' ?>>
                                <label class="form-check-label" for="setLatest">
                                    Set as latest immediately
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox"
                                    name="required" id="requiredStep" value="1"
                                    <?= $cameBack && old('required', null, false) ? 'checked' : '' ?>
                                    aria-describedby="requiredHelp">
                                <label class="form-check-label" for="requiredStep">
                                    Required step
                                </label>
                                <div class="form-text" id="requiredHelp">
                                    Apps are served this release on its own before any newer one,
                                    instead of jumping straight to the latest. Use it when a release
                                    must not be skipped — it ships a directory later ones don't, or a
                                    migration a later one depends on. You'll be prompted after upload
                                    if the covered directories suggest it.
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-success" data-loading-text="Uploading…">
                                <i aria-hidden="true" class="bi bi-cloud-upload me-1"></i>Upload Release
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php /* Releases table */ ?>
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i aria-hidden="true" class="bi bi-tags-fill me-2"></i>Releases</span>
                <span class="d-flex align-items-center gap-2">
                    <?php $totalDl = array_sum(array_map(static fn ($r) => (int) ($r['downloads'] ?? 0), $releases)); ?>
                    <?php if ($totalDl > 0): ?>
                        <span class="badge bg-dark border border-secondary text-secondary"
                              title="Total across every version of this project">
                            <i aria-hidden="true" class="bi bi-download me-1"></i><?= number_format($totalDl) ?>
                        </span>
                    <?php endif; ?>
                    <span class="badge bg-secondary"><?= count($releases) ?></span>
                </span>
            </div>
            <?php if (empty($releases)): ?>
                <div class="card-body text-center text-muted py-4">
                    <i aria-hidden="true" class="bi bi-inbox me-2"></i>No releases yet — upload one above.
                </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Version</th>
                            <th>Covers</th>
                            <th class="text-end">Size</th>
                            <th class="text-end">Downloads</th>
                            <th>Date</th>
                            <th>Changelog</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($releases as $r): ?>
                        <tr>
                            <td><code><?= esc($r['version']) ?></code></td>
                            <td class="small">
                                <?php if (! empty($r['roots'])): ?>
                                    <?php // An app refuses a release covering a directory it hasn't
                                          // listed in Config\Updater::$allowedRoots, so it is worth
                                          // seeing before pointing an installation at it. ?>
                                    <span class="text-muted"><?= esc($r['roots']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted" title="Built before ci4-updater 2.6, which is when a release started declaring its scope.">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end font-monospace small">
                                <?php if ($r['size'] !== null): ?>
                                    <span class="text-muted"><?= number_to_size($r['size'], 1) ?></span>
                                <?php else: ?>
                                    <span class="text-danger" tabindex="0" data-bs-toggle="tooltip"
                                          title="The archive is missing from writable/uploads/ — downloading this release 404s.">
                                        <i aria-hidden="true" class="bi bi-x-octagon me-1"></i>Missing
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end font-monospace small">
                                <?php $dl = (int) ($r['downloads'] ?? 0); ?>
                                <?php if ($dl > 0): ?>
                                    <span class="text-light" title="release.zip served <?= $dl ?> time<?= $dl > 1 ? 's' : '' ?>"><?= number_format($dl) ?></span>
                                <?php else: ?>
                                    <span class="text-muted">0</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted small"><?= esc($r['released_at'] ?? '—') ?></td>
                            <?php // Clipped to one line. A long entry takes focus (Tab, click or tap)
                                  // and opens up: a title tooltip reaches neither keyboard nor touch. ?>
                            <?php $longLog = mb_strlen((string) ($r['changelog'] ?? '')) > 28; ?>
                            <td class="text-muted small cell-clip"<?= $longLog ? ' tabindex="0"' : '' ?>>
                                <?= esc($r['changelog'] ?? '—') ?>
                            </td>
                            <td class="text-center">
                                <?php if ($r['is_latest']): ?>
                                    <span class="badge bg-success">
                                        <i aria-hidden="true" class="bi bi-star-fill me-1"></i>Latest
                                    </span>
                                <?php endif; ?>

                                <?php if (! empty($r['required'])): ?>
                                    <span class="badge bg-primary" tabindex="0" data-bs-toggle="tooltip"
                                          title="Apps are served this release on its own, before anything newer.">
                                        <i aria-hidden="true" class="bi bi-signpost-split me-1"></i>Required step
                                    </span>
                                <?php elseif (isset($unguarded[$r['version']])): ?>
                                    <?php // Suggested, not enforced: only you know whether skipping
                                          // this release actually matters for your app. ?>
                                    <span class="badge bg-warning text-dark" tabindex="0" data-bs-toggle="tooltip"
                                          title="This release covers <?= esc(implode(', ', $unguarded[$r['version']])) ?>, which the latest one does not. An app updating from further back skips it, and nothing else will apply it.">
                                        <i aria-hidden="true" class="bi bi-exclamation-triangle me-1"></i>Skippable
                                    </span>
                                <?php elseif (! $r['is_latest']): ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="row-actions d-flex gap-1 justify-content-end flex-nowrap">
                                    <?php if (! $r['is_latest']): ?>
                                    <form method="POST"
                                        action="<?= site_url("projects/{$project['id']}/releases/{$r['id']}/set-latest") ?>">
                                        <?= csrf_field() ?>
                                        <button type="submit"
                                            class="btn btn-sm btn-outline-success"
                                            aria-label="Set <?= esc($r['version']) ?> as latest"
                                            title="Set as latest">
                                            <i aria-hidden="true" class="bi bi-star me-1"></i>Set Latest
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                    <form method="POST"
                                        action="<?= site_url("projects/{$project['id']}/releases/{$r['id']}/required") ?>">
                                        <?= csrf_field() ?>
                                        <button type="submit"
                                            class="btn btn-sm <?= empty($r['required']) ? 'btn-outline-primary' : 'btn-primary' ?>"
                                            aria-label="<?= empty($r['required']) ? 'Require' : 'Unrequire' ?> <?= esc($r['version']) ?>"
                                            title="<?= empty($r['required'])
                                                ? 'Serve this release on its own before anything newer'
                                                : 'Stop treating this release as a required step' ?>">
                                            <i aria-hidden="true" class="bi bi-signpost-split me-1"></i><?= empty($r['required']) ? 'Require' : 'Unrequire' ?>
                                        </button>
                                    </form>
                                    <form method="POST"
                                        action="<?= site_url("projects/{$project['id']}/releases/{$r['id']}/delete") ?>"
                                        onsubmit="return confirm('Delete release <?= esc($r['version'], 'js') ?>? This cannot be undone.')">
                                        <?= csrf_field() ?>
                                        <button type="submit"
                                            class="btn btn-sm btn-outline-danger"
                                            aria-label="Delete release <?= esc($r['version']) ?>"
                                            title="Delete release">
                                            <i aria-hidden="true" class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer small text-secondary">
                <strong class="text-body">Latest</strong> is what apps are offered.
                <strong class="text-body">Required step</strong> is served on its own, before anything newer,
                so an app cannot jump over it.
                <strong class="text-body">Skippable</strong> flags a release that covers a directory the latest one
                does not: an app updating from further back would skip it, and nothing else would apply it.
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php /* API info — above the CI section, which is the one people open least. */ ?>
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <i aria-hidden="true" class="bi bi-code-slash me-2"></i>API Endpoints
            </div>
            <div class="card-body">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-success">GET</span>
                    <code id="epLatest" class="user-select-all text-break"><?= site_url("api/{$project['slug']}/latest.json") ?></code>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-copy-from="#epLatest"
                            aria-label="Copy the latest.json URL" title="Copy">
                        <i aria-hidden="true" class="bi bi-clipboard"></i>
                    </button>
                </div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-success">GET</span>
                    <code id="epFile" class="user-select-all text-break"><?= site_url("api/{$project['slug']}/files/{version}/release.zip") ?></code>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-copy-from="#epFile"
                            aria-label="Copy the release.zip URL" title="Copy">
                        <i aria-hidden="true" class="bi bi-clipboard"></i>
                    </button>
                </div>
                <?php if ($project['token']): ?>
                <hr class="border-secondary">
                <div class="small text-muted mb-1">Required header:</div>
                <div class="d-flex align-items-center gap-2">
                    <code id="epAuth" class="user-select-all text-break">Authorization: Bearer <?= esc($project['token']) ?></code>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-copy-from="#epAuth"
                            aria-label="Copy the Authorization header" title="Copy">
                        <i aria-hidden="true" class="bi bi-clipboard"></i>
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php /* Publishing from CI */ ?>
    <?php
    // Folded away: it is long and used once per pipeline. It opens by itself when
    // there is something to see (a token to copy) or to fix (a refused publisher).
    $raw    = session()->getFlashdata('new_publish_token');
    $ciOpen = $raw
        || field_error('provider') !== null
        || field_error('repository') !== null
        || field_error('repository_owner_id') !== null;
    ?>
    <div class="col-12">
        <div class="card">
            <div class="card-header p-0">
                <button type="button" class="btn card-toggle w-100 text-start d-flex align-items-center gap-2 rounded-0 border-0 px-3 py-2"
                        data-bs-toggle="collapse" data-bs-target="#ciPublishing"
                        aria-expanded="<?= $ciOpen ? 'true' : 'false' ?>" aria-controls="ciPublishing">
                    <i aria-hidden="true" class="bi bi-robot"></i>
                    <span>Publishing from CI</span>
                    <span class="small text-secondary ms-2">
                        <?= count($publishTokens) ?> token<?= count($publishTokens) === 1 ? '' : 's' ?>
                        · <?= count($publishers) ?> trusted publisher<?= count($publishers) === 1 ? '' : 's' ?>
                    </span>
                    <i aria-hidden="true" class="bi bi-chevron-down chevron ms-auto"></i>
                </button>
            </div>
            <?php /* The body below is not re-indented: it is the same markup, now inside this wrapper. */ ?>
            <div id="ciPublishing" class="collapse<?= $ciOpen ? ' show' : '' ?>">
            <div class="card-body">

                <?php if ($raw): ?>
                    <div class="alert alert-success">
                        <div class="fw-semibold mb-1"><i aria-hidden="true" class="bi bi-key me-1"></i>Copy this token now — it is never shown again.</div>
                        <div class="d-flex align-items-center gap-2">
                            <code id="newPublishToken" class="flex-grow-1 p-2 rounded user-select-all" style="background:rgba(0,0,0,.35);word-break:break-all"><?= esc($raw) ?></code>
                            <button type="button" class="btn btn-sm btn-light flex-shrink-0" data-copy-from="#newPublishToken" data-copy-label>
                                <i aria-hidden="true" class="bi bi-clipboard me-1"></i><span>Copy</span>
                            </button>
                        </div>
                    </div>
                <?php endif; ?>

                <p class="text-muted small">
                    Both routes end at the same place: a token scoped
                    <code><?= esc($publishScope) ?></code> that may upload a release here.
                    Uploading never promotes to <em>latest</em> — that stays a click on this page.
                </p>

                <h6 class="mt-4">Tokens</h6>
                <?php if (empty($publishTokens)): ?>
                    <p class="text-muted small mb-3">None yet.</p>
                <?php else: ?>
                    <div class="table-responsive mb-3">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Name</th><th>Expires</th><th>Last used</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
                            <tbody>
                            <?php foreach ($publishTokens as $tk): ?>
                                <tr>
                                    <td><?= esc($tk['name']) ?></td>
                                    <td class="small <?= $tk['expired'] ? 'text-danger' : 'text-muted' ?>">
                                        <?= $tk['expires'] ? esc($tk['expires']) . ($tk['expired'] ? ' (expired)' : '') : 'never' ?>
                                    </td>
                                    <td class="small text-muted"><?= esc($tk['last_used_at'] ?? 'never') ?></td>
                                    <td class="text-end">
                                        <form method="POST" action="<?= site_url('projects/' . $project['id'] . '/publish-tokens/' . $tk['id'] . '/revoke') ?>"
                                              onsubmit="return confirm('Revoke this token? Any pipeline using it stops publishing.')">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-danger" aria-label="Revoke token <?= esc($tk['name']) ?>">Revoke</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= site_url('projects/' . $project['id'] . '/publish-tokens') ?>" class="row g-2 align-items-end mb-4">
                    <?= csrf_field() ?>
                    <div class="col-sm-5">
                        <label for="tokenName" class="form-label small">Name</label>
                        <input id="tokenName" name="name" class="form-control form-control-sm" placeholder="GitHub Actions">
                    </div>
                    <div class="col-sm-4">
                        <label for="tokenExpires" class="form-label small">Expires in (days, blank = never)</label>
                        <input id="tokenExpires" name="expires_days" type="number" min="1" class="form-control form-control-sm" placeholder="90">
                    </div>
                    <div class="col-sm-3">
                        <button class="btn btn-sm btn-success w-100"><i aria-hidden="true" class="bi bi-plus-lg me-1"></i>Create token</button>
                    </div>
                </form>

                <h6>Trusted publishers <span class="badge bg-secondary ms-1">no stored secret</span></h6>
                <p class="text-muted small">
                    A workflow proves who it is with the identity token its CI system mints for it —
                    <?= esc(implode(' or ', array_map(static fn ($p) => $p === 'github' ? 'GitHub Actions' : ($p === 'gitlab' ? 'GitLab CI' : $p), $ciProviders))) ?> —
                    and gets a 15-minute token in exchange. It must request the audience
                    <code><?= esc($oidcAudience) ?></code>.
                </p>

                <?php if (! empty($publishers)): ?>
                    <div class="table-responsive mb-3">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Provider</th><th>Repository</th><th>Owner id</th><th>Environment</th><th>Workflow</th><th>Last used</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
                            <tbody>
                            <?php foreach ($publishers as $pb): ?>
                                <tr>
                                    <td class="small text-muted"><?= esc($pb['provider'] ?: 'github') ?></td>
                                    <td class="font-monospace small"><?= esc($pb['repository']) ?></td>
                                    <td class="font-monospace small text-muted"><?= esc($pb['repository_owner_id']) ?></td>
                                    <td class="small">
                                        <?php if ($pb['environment']): ?>
                                            <?= esc($pb['environment']) ?>
                                        <?php else: ?>
                                            <span class="text-muted">any</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small">
                                        <?php if (! empty($pb['workflow'])): ?>
                                            <span class="font-monospace" title="<?= esc($pb['workflow']) ?>"><?= esc($pb['workflow']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">any</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted"><?= esc($pb['last_used_at'] ?? 'never') ?></td>
                                    <td class="text-end">
                                        <form method="POST" action="<?= site_url('projects/' . $project['id'] . '/publishers/' . $pb['id'] . '/delete') ?>"
                                              onsubmit="return confirm('Remove this publisher?')">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-danger" aria-label="Remove publisher <?= esc($pb['repository']) ?>">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <?php /* align-items-start, not -end: the hints below some inputs would otherwise push their column up. */ ?>
                <form method="POST" action="<?= site_url('projects/' . $project['id'] . '/publishers') ?>" class="row g-2 align-items-start">
                    <?= csrf_field() ?>
                    <div class="col-sm-2">
                        <label for="pubProvider" class="form-label small">Provider</label>
                        <select id="pubProvider" name="provider" class="form-select form-select-sm<?= field_invalid('provider') ?>"<?= field_aria('provider', 'pubProvider-error') ?>>
                            <?php foreach ($ciProviders as $p): ?>
                                <option value="<?= esc($p) ?>"<?= old('provider', null, false) === $p ? ' selected' : '' ?>><?= esc($p) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_feedback('provider', 'pubProvider-error') ?>
                    </div>
                    <div class="col-sm-4">
                        <label for="pubRepository" class="form-label small">Repository</label>
                        <input id="pubRepository" name="repository" class="form-control form-control-sm<?= field_invalid('repository') ?>" placeholder="forgelab-me/my-app"
                               value="<?= esc(old('repository', '', false)) ?>" required<?= field_aria('repository', 'pubRepository-error', 'pubRepositoryHelp') ?>>
                        <?= field_feedback('repository', 'pubRepository-error') ?>
                        <div class="form-text" id="pubRepositoryHelp" style="font-size:.75rem">owner/repo, or group/subgroup/project on GitLab</div>
                    </div>
                    <div class="col-sm-3">
                        <label for="pubOwnerId" class="form-label small">Owner id</label>
                        <input id="pubOwnerId" name="repository_owner_id" class="form-control form-control-sm<?= field_invalid('repository_owner_id') ?>" placeholder="10387667"
                               value="<?= esc(old('repository_owner_id', '', false)) ?>" required<?= field_aria('repository_owner_id', 'pubOwnerId-error', 'pubOwnerIdHelp') ?>>
                        <?= field_feedback('repository_owner_id', 'pubOwnerId-error') ?>
                        <div class="form-text" id="pubOwnerIdHelp" style="font-size:.75rem">GitHub account id, or GitLab namespace id</div>
                    </div>
                    <div class="col-sm-3">
                        <label for="pubEnvironment" class="form-label small">Environment</label>
                        <input id="pubEnvironment" name="environment" class="form-control form-control-sm" placeholder="release"
                               value="<?= esc(old('environment', '', false)) ?>" aria-describedby="pubEnvironmentHelp">
                        <div class="form-text" id="pubEnvironmentHelp" style="font-size:.75rem">blank = any</div>
                    </div>
                    <div class="col-sm-4">
                        <label for="pubWorkflow" class="form-label small">Workflow</label>
                        <input id="pubWorkflow" name="workflow" class="form-control form-control-sm" placeholder=".github/workflows/release.yml"
                               value="<?= esc(old('workflow', '', false)) ?>" aria-describedby="pubWorkflowHelp">
                        <div class="form-text" id="pubWorkflowHelp" style="font-size:.75rem">blank = any workflow in the repository</div>
                    </div>
                    <div class="col-sm-3">
                        <span class="form-label small d-none d-sm-inline-block" aria-hidden="true">&nbsp;</span>
                        <button class="btn btn-sm btn-success w-100">Trust</button>
                    </div>
                </form>
            </div>
            </div><?php /* #ciPublishing */ ?>
        </div>
    </div>

</div>

<script>
document.getElementById('genToken').addEventListener('click', function () {
    const arr = new Uint8Array(32);
    window.crypto.getRandomValues(arr);
    document.getElementById('tokenInput').value =
        Array.from(arr).map(b => b.toString(16).padStart(2, '0')).join('');
});
</script>

<?= $this->endSection() ?>


