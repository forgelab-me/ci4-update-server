<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * What the pages load: third-party files pinned by hash, and one stylesheet
 * that holds every colour (public/assets/app.css).
 *
 * @internal
 */
final class AssetsTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace;

    /** @return array<string, array{0: string}> */
    public static function publicPages(): array
    {
        return ['landing page' => ['/'], 'login page' => ['auth/login']];
    }

    #[DataProvider('publicPages')]
    public function testEveryFileFromTheCdnIsPinnedByHash(string $uri): void
    {
        $result = $this->get($uri);
        $result->assertOK();
        $body = $result->getBody();

        preg_match_all('#<(?:link|script)\b[^>]*cdn\.jsdelivr\.net[^>]*>#s', $body, $tags);
        self::assertGreaterThanOrEqual(3, count($tags[0]), 'Bootstrap, its icons and its script');

        foreach ($tags[0] as $tag) {
            self::assertMatchesRegularExpression('#integrity="sha384-[A-Za-z0-9+/]{64}"#', $tag, $tag);
            self::assertStringContainsString('crossorigin="anonymous"', $tag);
            self::assertMatchesRegularExpression('#/npm/[a-z-]+@\d+\.\d+\.\d+/#', $tag, 'an exact version, not a range or "latest"');
        }
    }

    #[DataProvider('publicPages')]
    public function testStylesComeFromTheStylesheetNotFromThePage(string $uri): void
    {
        $body = $this->get($uri)->getBody();

        self::assertMatchesRegularExpression('#<link href="[^"]*/assets/app\.css\?v=\d+" rel="stylesheet">#', $body);
        self::assertStringNotContainsString('<style', $body);
        self::assertDoesNotMatchRegularExpression('/style="[^"]*#[0-9a-fA-F]{3,8}/', $body, 'no colour written inline');
    }

    public function testEachPageTellsTheStylesheetWhichPageItIs(): void
    {
        self::assertStringContainsString('<body class="landing">', $this->get('/')->getBody());
        self::assertStringContainsString('<body class="admin">', $this->get('auth/login')->getBody());
    }

    public function testTheStylesheetKeepsItsColoursInTokens(): void
    {
        $css = (string) file_get_contents(FCPATH . 'assets/app.css');

        // Outside the :root block, a colour is a var(), never a literal.
        $outside = preg_replace('#/\*.*?\*/#s', '', $css);
        $outside = preg_replace('#:root\s*\{.*?\n\}#s', '', (string) $outside);
        self::assertDoesNotMatchRegularExpression('/#[0-9a-fA-F]{3,8}\b|rgba?\(/', (string) $outside, 'a literal colour outside the tokens');

        // And every token that is used is defined.
        preg_match_all('/var\((--app-[a-z-]+)\)/', $css, $used);
        preg_match_all('/^\s*(--app-[a-z-]+):/m', $css, $defined);
        self::assertSame([], array_values(array_diff(array_unique($used[1]), $defined[1])));
    }
}
