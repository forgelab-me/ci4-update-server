<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">

        <div class="d-flex align-items-center mb-4">
            <a href="<?= site_url('dashboard') ?>" class="btn btn-sm btn-outline-secondary me-3"
               aria-label="Back to dashboard" title="Back to dashboard">
                <i aria-hidden="true" class="bi bi-arrow-left"></i>
            </a>
            <h1 class="h3 mb-0 fw-bold">My Profile</h1>
        </div>

        <div class="card">
            <div class="card-header px-4 py-3">
                <span class="fw-semibold">Account information</span>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="<?= site_url('admin/profile') ?>">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" id="username" name="username" class="form-control<?= field_invalid('username') ?>"
                               value="<?= esc(old('username', $user->username, false)) ?>"
                               required autocomplete="username"<?= field_aria('username', 'username-error') ?>>
                        <?= field_feedback('username', 'username-error') ?>
                    </div>

                    <div class="mb-4">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" class="form-control<?= field_invalid('email') ?>"
                               value="<?= esc(old('email', $user->email, false)) ?>"
                               required autocomplete="email"<?= field_aria('email', 'email-error') ?>>
                        <?= field_feedback('email', 'email-error') ?>
                    </div>

                    <hr class="border-secondary my-4">

                    <p class="text-secondary small mb-3">
                        <i aria-hidden="true" class="bi bi-lock me-1"></i>Leave the password fields blank to keep your current password.
                    </p>

                    <div class="mb-3">
                        <label for="password" class="form-label">New password</label>
                        <input type="password" id="password" name="password" class="form-control<?= field_invalid('password') ?>"
                               autocomplete="new-password" minlength="8"<?= field_aria('password', 'password-error') ?>>
                        <?= field_feedback('password', 'password-error') ?>
                    </div>

                    <div class="mb-4">
                        <label for="password_confirm" class="form-label">Confirm new password</label>
                        <input type="password" id="password_confirm" name="password_confirm" class="form-control<?= field_invalid('password_confirm') ?>"
                               autocomplete="new-password"<?= field_aria('password_confirm', 'password_confirm-error') ?>>
                        <?= field_feedback('password_confirm', 'password_confirm-error') ?>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">
                            <i aria-hidden="true" class="bi bi-check-lg me-1"></i>Save changes
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

<?= $this->endSection() ?>


