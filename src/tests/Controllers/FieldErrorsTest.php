<?php

declare(strict_types=1);

use App\Models\ProjectModel;
use App\Models\TrustedPublisherModel;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * A refused form names the fields that failed and sends back what was typed,
 * so the page can put each message under its input (see field_helper.php).
 *
 * @internal
 */
final class FieldErrorsTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use DatabaseTestTrait;
    use FeatureTestTrait;

    /** Null so Shield's tables (users, tokens) are migrated too. */
    protected $namespace;

    protected function setUp(): void
    {
        parent::setUp();

        helper('field');
    }

    protected function tearDown(): void
    {
        // actingAs() logs the user into the shared authenticator; left there, it
        // would make every later test in the run start out logged in.
        auth()->logout();

        parent::tearDown();
    }

    private function admin(): User
    {
        $users = new UserModel();
        $users->save(new User([
            'username' => 'admin' . bin2hex(random_bytes(3)),
            'email'    => bin2hex(random_bytes(4)) . '@example.com',
            'password' => 'sup3r-s3cret-pass',
        ]));

        return $users->findById($users->getInsertID());
    }

    private function makeProject(string $slug): int
    {
        return (int) (new ProjectModel())->insert([
            'name' => ucfirst($slug), 'slug' => $slug, 'created_at' => '2026-01-01 00:00:00',
        ], true);
    }

    /** @param array<string, mixed> $data */
    private function post(User $as, string $uri, array $data = []): \CodeIgniter\Test\TestResponse
    {
        return $this->actingAs($as)->call('post', $uri, $data + [csrf_token() => csrf_hash()]);
    }

    /**
     * What the redirect would have left for the next page. A flash set straight
     * on the session is dropped by the request harness; withSession() is kept,
     * and the marker is what makes getFlashdata() treat the key as one.
     *
     * @param array<string, string> $errors
     */
    private function flash(array $errors): void
    {
        $this->withSession(['field_errors' => $errors, '__ci_vars' => ['field_errors' => 'new']]);
    }

    /** The HTML of a page, after checking it rendered at all. */
    private function page(User $as, string $uri): string
    {
        $response = $this->actingAs($as)->get($uri);
        $response->assertOK();

        return $response->getBody();
    }

    /** @return array<string, string> */
    private function fieldErrors(): array
    {
        $errors = session()->getFlashdata('field_errors');

        return is_array($errors) ? $errors : [];
    }

    // -- New project ---------------------------------------------------------

    /**
     * The slug column is unique and the form used not to look: a taken slug
     * reached the database and came back as an exception, not a message.
     */
    public function testANewProjectWithATakenSlugIsRefusedUnderTheSlugField(): void
    {
        $this->makeProject('taken');

        $this->post($this->admin(), 'projects/new', ['name' => 'Other', 'slug' => 'taken', 'token' => ''])
            ->assertRedirect();

        self::assertSame(['slug'], array_keys($this->fieldErrors()));
        self::assertStringContainsString('belongs to another project', $this->fieldErrors()['slug']);
        self::assertCount(1, (new ProjectModel())->where('slug', 'taken')->findAll());
    }

    public function testEveryBadFieldIsNamedNotJustTheFirst(): void
    {
        $this->post($this->admin(), 'projects/new', ['name' => '', 'slug' => '!!!', 'token' => ''])
            ->assertRedirect();

        self::assertEqualsCanonicalizing(['name', 'slug'], array_keys($this->fieldErrors()));
        self::assertSame('Some fields need your attention.', session()->getFlashdata('error'));
        self::assertSame(0, (new ProjectModel())->countAll());
    }

    public function testASingleBadFieldIsAlsoTheSummaryAlert(): void
    {
        $this->post($this->admin(), 'projects/new', ['name' => '', 'slug' => 'fine', 'token' => ''])
            ->assertRedirect();

        self::assertSame($this->fieldErrors()['name'], session()->getFlashdata('error'));
    }

    public function testAValidNewProjectIsCreatedWithNoFieldErrors(): void
    {
        $this->post($this->admin(), 'projects/new', ['name' => 'Fine', 'slug' => 'fine', 'token' => ''])
            ->assertRedirect();

        self::assertSame([], $this->fieldErrors());
        self::assertNotNull((new ProjectModel())->findBySlug('fine'));
    }

    // -- Trusted publishers --------------------------------------------------

    /** Five fields is a lot to retype because one id had a typo in it. */
    public function testARefusedPublisherNamesTheBadFieldsAndKeepsWhatWasTyped(): void
    {
        $id = $this->makeProject('my-app');

        $this->post($this->admin(), "projects/{$id}/publishers", [
            'provider' => 'github', 'repository' => 'forgelab-me/my-app', 'repository_owner_id' => 'abc',
            'environment' => 'release', 'workflow' => '.github/workflows/release.yml',
        ])->assertRedirect();

        self::assertSame(['repository_owner_id'], array_keys($this->fieldErrors()));

        $old = session()->getFlashdata('_ci_old_input')['post'] ?? [];
        self::assertSame('forgelab-me/my-app', $old['repository'] ?? null);
        self::assertSame('release', $old['environment'] ?? null);
        self::assertSame([], (new TrustedPublisherModel())->forProject($id));
    }

    // -- Profile -------------------------------------------------------------

    public function testMismatchedPasswordsAreReportedOnTheConfirmationField(): void
    {
        $admin = $this->admin();

        $this->post($admin, 'admin/profile', [
            'username' => $admin->username, 'email' => $admin->email,
            'password' => 'one-password-here', 'password_confirm' => 'another-one-here',
        ])->assertRedirect();

        self::assertSame(['password_confirm'], array_keys($this->fieldErrors()));
    }

    // -- The pages that show them -------------------------------------------

    public function testTheProjectPageShowsTheMessageUnderItsFieldAndLinksItToTheInput(): void
    {
        $admin = $this->admin();
        $id    = $this->makeProject('my-app');
        $this->flash(['repository' => 'Repository must look like owner/name.']);

        $body = $this->page($admin, "projects/{$id}");

        self::assertStringContainsString('<div class="invalid-feedback" id="pubRepository-error">Repository must look like owner/name.</div>', $body);
        self::assertMatchesRegularExpression('/<input id="pubRepository"[^>]*is-invalid[^>]*aria-invalid="true"[^>]*aria-describedby="pubRepositoryHelp pubRepository-error"/s', $body);
        // The fields that passed carry no error markup.
        self::assertStringNotContainsString('id="pubOwnerId-error"', $body);
    }

    public function testTheProjectPageOffersToCopyWhatAnIntegratorNeeds(): void
    {
        $admin = $this->admin();
        $id    = $this->makeProject('my-app');
        (new ProjectModel())->update($id, ['token' => 'abc123']);

        $body = $this->page($admin, "projects/{$id}");

        foreach (['#tokenInput', '#epLatest', '#epFile', '#epAuth'] as $target) {
            self::assertStringContainsString('data-copy-from="' . $target . '"', $body);
        }
        // The upload button says what it is doing once pressed.
        self::assertStringContainsString('data-loading-text="Uploading', $body);
    }

    public function testTheNewProjectPageShowsAnErrorOnTheSlugField(): void
    {
        $admin = $this->admin();
        $this->flash(['slug' => 'The slug "taken" belongs to another project.']);

        $body = $this->page($admin, 'projects/new');

        self::assertStringContainsString('id="slug-error"', $body);
        self::assertMatchesRegularExpression('/id="slug"[^>]*aria-describedby="slugHelp slug-error"/s', $body);
    }

    public function testTheProfilePageShowsAnErrorOnTheEmailField(): void
    {
        $admin = $this->admin();
        $this->flash(['email' => 'This is not a valid email address.']);

        $body = $this->page($admin, 'admin/profile');

        self::assertStringContainsString('<div class="invalid-feedback" id="email-error">This is not a valid email address.</div>', $body);
    }

    // -- The helpers the views use ------------------------------------------

    public function testTheHelpersTieTheMessageToTheInput(): void
    {
        session()->setFlashdata('field_errors', ['slug' => 'Taken']);

        self::assertSame(' is-invalid', field_invalid('slug'));
        self::assertSame(
            ' aria-invalid="true" aria-describedby="slugHelp slug-error"',
            field_aria('slug', 'slug-error', 'slugHelp')
        );
        self::assertSame('<div class="invalid-feedback" id="slug-error">Taken</div>', field_feedback('slug', 'slug-error'));
    }

    public function testAFieldThatPassedGetsNoErrorMarkupButKeepsItsHelpLink(): void
    {
        session()->setFlashdata('field_errors', ['slug' => 'Taken']);

        self::assertSame('', field_invalid('name'));
        self::assertSame('', field_feedback('name', 'name-error'));
        self::assertSame(' aria-describedby="nameHelp"', field_aria('name', 'name-error', 'nameHelp'));
        self::assertSame('', field_aria('name', 'name-error'));
    }

    public function testAMessageIsEscaped(): void
    {
        session()->setFlashdata('field_errors', ['slug' => '<script>alert(1)</script>']);

        self::assertStringNotContainsString('<script>', field_feedback('slug', 'slug-error'));
    }
}
