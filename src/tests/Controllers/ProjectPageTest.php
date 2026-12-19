<?php

declare(strict_types=1);

use App\Models\ProjectModel;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * How the project page is laid out: the destructive action kept apart from
 * Save, and the CI section folded away unless there is something in it to see.
 *
 * @internal
 */
final class ProjectPageTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use DatabaseTestTrait;
    use FeatureTestTrait;

    /** Null so Shield's tables (users, tokens) are migrated too. */
    protected $namespace;

    protected function tearDown(): void
    {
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

    /** @param array<string, mixed> $flash key => value, as a redirect would have left them */
    private function page(User $as, string $uri, array $flash = []): string
    {
        if ($flash !== []) {
            // A flash set straight on the session is dropped by the request
            // harness; withSession() is kept, and the marker makes it a flash.
            $this->withSession($flash + ['__ci_vars' => array_fill_keys(array_keys($flash), 'new')]);
        }

        $response = $this->actingAs($as)->get($uri);
        $response->assertOK();

        return $response->getBody();
    }

    public function testDeletingAProjectIsAnActionOfItsOwnNotAFooterOnTheSaveCard(): void
    {
        $admin = $this->admin();
        $id    = $this->makeProject('my-app');

        $body = $this->page($admin, "projects/{$id}");

        self::assertStringContainsString('Danger zone', $body);
        self::assertStringContainsString('Deletes this project, its 0 releases', $body);
        self::assertStringContainsString('projects/' . $id . '/delete', $body, 'the delete action itself is still there');
    }

    public function testTheCiSectionIsFoldedAwayByDefaultAndSaysWhatIsInside(): void
    {
        $admin = $this->admin();
        $id    = $this->makeProject('my-app');

        $body = $this->page($admin, "projects/{$id}");

        self::assertStringContainsString('aria-expanded="false" aria-controls="ciPublishing"', $body);
        self::assertStringContainsString('<div id="ciPublishing" class="collapse">', $body);
        self::assertStringContainsString('0 tokens', $body);
        self::assertStringContainsString('0 trusted publishers', $body);
    }

    /** The token is shown once: it must not be hidden behind a closed section. */
    public function testTheCiSectionOpensByItselfWhenATokenWasJustCreated(): void
    {
        $admin = $this->admin();
        $id    = $this->makeProject('my-app');

        $body = $this->page($admin, "projects/{$id}", ['new_publish_token' => 'tok_abcdef']);

        self::assertStringContainsString('aria-expanded="true" aria-controls="ciPublishing"', $body);
        self::assertStringContainsString('<div id="ciPublishing" class="collapse show">', $body);
        self::assertStringContainsString('tok_abcdef', $body);
    }

    public function testTheCiSectionOpensByItselfWhenAPublisherWasRefused(): void
    {
        $admin = $this->admin();
        $id    = $this->makeProject('my-app');

        $body = $this->page($admin, "projects/{$id}", ['field_errors' => ['repository_owner_id' => 'Owner id must be numeric.']]);

        self::assertStringContainsString('<div id="ciPublishing" class="collapse show">', $body);
        self::assertStringContainsString('Owner id must be numeric.', $body);
    }

    public function testBothEndpointsCarryTheSameMethodBadge(): void
    {
        $admin = $this->admin();
        $id    = $this->makeProject('my-app');

        $body = $this->page($admin, "projects/{$id}");

        self::assertSame(2, substr_count($body, '<span class="badge bg-success">GET</span>'));
    }

    public function testTheBrandAndTheBackLinksGoToTheSamePlace(): void
    {
        $admin = $this->admin();
        $body  = $this->page($admin, 'projects/new');

        self::assertStringContainsString('class="navbar-brand text-white" href="' . site_url('dashboard') . '"', $body);
        self::assertStringNotContainsString('href="' . site_url('admin') . '"', $body);
    }

    public function testSettingsNoLongerRepeatsTheNavigationAsACard(): void
    {
        $body = $this->page($this->admin(), 'admin/settings');

        self::assertStringNotContainsString('Quick access', $body);
        self::assertStringNotContainsString('text-warning', $body);
    }

    public function testTheDashboardKeepsHealthApartFromTheVersion(): void
    {
        $this->makeProject('my-app');

        $body = $this->page($this->admin(), 'dashboard');

        self::assertStringContainsString('<th>Latest Version</th>', $body);
        self::assertStringContainsString('<th>Status</th>', $body);
    }
}
