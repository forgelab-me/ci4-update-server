<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="d-flex align-items-center mb-4">
    <a href="<?= site_url('dashboard') ?>" class="btn btn-sm btn-outline-secondary me-3"
       aria-label="Back to dashboard" title="Back to dashboard">
        <i aria-hidden="true" class="bi bi-arrow-left"></i>
    </a>
    <h1 class="h3 mb-0 fw-bold">Settings</h1>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header px-4 py-3 fw-semibold">All settings</div>
            <form method="post" action="<?= site_url('admin/settings') ?>">
                <?= csrf_field() ?>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th style="width:40%">Key</th>
                                <th>Value</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($settings as $key => $value): ?>
                            <?php $isSecret = in_array($key, $passwordFields ?? [], true); ?>
                            <tr>
                                <td>
                                    <label for="setting-<?= esc($key) ?>" class="mb-0"><code class="small"><?= esc($key) ?></code></label>
                                </td>
                                <td>
                                    <input type="<?= $isSecret ? 'password' : 'text' ?>"
                                           id="setting-<?= esc($key) ?>"
                                           name="<?= esc($key) ?>"
                                           value="<?= $isSecret ? '' : esc($value) ?>"
                                           placeholder="<?= $isSecret && $value !== '' ? '••••••••' : '' ?>"
                                           autocomplete="<?= $isSecret ? 'new-password' : 'off' ?>"
                                           class="form-control form-control-sm">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($settings)): ?>
                            <tr><td colspan="2" class="text-center text-secondary py-3">No settings yet</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (! empty($settings)): ?>
                <div class="card-footer px-4 py-3">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i aria-hidden="true" class="bi bi-floppy me-1"></i>Save
                    </button>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header px-4 py-3 fw-semibold">
                <i aria-hidden="true" class="bi bi-info-circle me-1"></i>Key reference
            </div>
            <div class="card-body p-4 small text-secondary">
                <dl class="mb-0">
                    <dt><code>update_server_url</code></dt>
                    <dd>
                        URL of this project's <code>latest.json</code> endpoint on an update server.<br>
                        <code class="text-secondary" style="font-size:.8em">https://updates.example.com/api/my-project/</code>
                    </dd>
                    <dt class="mt-2"><code>update_server_token</code></dt>
                    <dd>
                        Optional bearer token, if the project is protected.<br>
                        Leave empty to keep the current value.
                    </dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>


