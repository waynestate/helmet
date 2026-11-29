<?php

declare(strict_types=1);

namespace Waynestate\Helmet\Tests\Ribbon;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Waynestate\Helmet\Ribbon\Ribbon;

use function Waynestate\Helmet\helmet_ribbon;

final class RibbonTest extends TestCase
{
    private const POLICY = __DIR__ . '/../fixtures/policy.json';

    /**
     * php 8.3 is active until 2027-11-30, so on 2026-10-28 it is active and
     * the ribbon shows no warning line.
     */
    public function testActiveVersionShowsNoWarningLine(): void
    {
        $ribbon = new Ribbon(
            'staging',
            true,
            self::POLICY,
            [['php', '8.3']],
            new DateTimeImmutable('2026-10-28'),
        );

        self::assertSame(
            '<div class="helmet-ribbon" data-environment="staging">staging</div>',
            $ribbon->html(),
        );
    }

    /**
     * php 8.3 is in its security-only phase from 2027-12-01 to 2028-11-30, so
     * on 2028-01-01 the ribbon shows a security-only warning line.
     */
    public function testSecurityOnlyVersionShowsWarningLine(): void
    {
        $ribbon = new Ribbon(
            'staging',
            true,
            self::POLICY,
            [['php', '8.3']],
            new DateTimeImmutable('2028-01-01'),
        );

        $html = $ribbon->html();

        self::assertStringContainsString(
            '<div class="helmet-ribbon-warning">PHP 8.3 is in its security-only phase and will not receive new features. Upgrade to a supported version.</div>',
            $html,
        );
        // The environment label is still present.
        self::assertStringContainsString('data-environment="staging"', $html);
    }

    /**
     * php 8.3 is end of life after 2028-11-30, so on 2029-01-01 the ribbon
     * shows an end-of-life warning line.
     */
    public function testEolVersionShowsWarningLine(): void
    {
        $ribbon = new Ribbon(
            'staging',
            true,
            self::POLICY,
            [['php', '8.3']],
            new DateTimeImmutable('2029-01-01'),
        );

        $html = $ribbon->html();

        self::assertStringContainsString(
            '<div class="helmet-ribbon-warning">PHP 8.3 is end of life and no longer receives security updates. Upgrade to a supported version.</div>',
            $html,
        );
    }

    /**
     * With no policy path the ribbon shows no warning line, even though a
     * policy file exists that would produce one. No file is read.
     */
    public function testNoPolicyPathShowsNoWarningLine(): void
    {
        $ribbon = new Ribbon(
            'staging',
            true,
            null,
            [['php', '8.3']],
            new DateTimeImmutable('2028-01-01'),
        );

        self::assertSame(
            '<div class="helmet-ribbon" data-environment="staging">staging</div>',
            $ribbon->html(),
        );
    }

    /**
     * A broken policy file (invalid JSON) produces no warning and never breaks
     * the page: the ribbon still renders the environment label.
     */
    public function testBrokenPolicyFileStillRendersRibbon(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'helmet-policy-');
        self::assertIsString($path);
        file_put_contents($path, '{ this is not valid json');

        try {
            $ribbon = new Ribbon(
                'staging',
                true,
                $path,
                [['php', '8.3']],
                new DateTimeImmutable('2028-01-01'),
            );

            self::assertSame(
                '<div class="helmet-ribbon" data-environment="staging">staging</div>',
                $ribbon->html(),
            );
        } finally {
            unlink($path);
        }
    }

    /**
     * A missing policy file produces no warning and never breaks the page.
     */
    public function testMissingPolicyFileStillRendersRibbon(): void
    {
        $ribbon = new Ribbon(
            'staging',
            true,
            __DIR__ . '/does-not-exist.json',
            [['php', '8.3']],
            new DateTimeImmutable('2028-01-01'),
        );

        self::assertSame(
            '<div class="helmet-ribbon" data-environment="staging">staging</div>',
            $ribbon->html(),
        );
    }

    /**
     * Every non-production environment gets the ribbon.
     */
    #[DataProvider('nonProductionEnvironments')]
    public function testEveryNonProductionEnvironmentShowsTheRibbon(string $environment): void
    {
        $ribbon = new Ribbon($environment);

        self::assertTrue($ribbon->shouldShow());
        self::assertSame(
            '<div class="helmet-ribbon" data-environment="' . $environment . '">' . $environment . '</div>',
            $ribbon->html(),
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function nonProductionEnvironments(): iterable
    {
        // Listed by hand, not read from Ribbon::ENVIRONMENTS, so dropping a
        // name from the constant fails here instead of passing quietly.
        $names = ['local', 'development', 'dev', 'testing', 'test', 'staging', 'stage', 'qa', 'uat', 'preprod', 'pre-prod', 'sandbox'];
        foreach ($names as $environment) {
            yield $environment => [$environment];
        }
    }

    /**
     * The constant holds exactly the documented names, so the README and
     * guide lists cannot drift from the code without a red test.
     */
    public function testEnvironmentListIsTheDocumentedOne(): void
    {
        self::assertSame(
            ['local', 'development', 'dev', 'testing', 'test', 'staging', 'stage', 'qa', 'uat', 'preprod', 'pre-prod', 'sandbox'],
            Ribbon::ENVIRONMENTS,
        );
    }

    /**
     * Production, its aliases, an empty name and any name the ribbon does
     * not know are all production: no ribbon, even when enabled. A typo in
     * APP_ENV should hide the ribbon, not paint "prodution" on a live site.
     */
    #[DataProvider('productionLikeEnvironments')]
    public function testProductionAndUnknownEnvironmentsNeverShowTheRibbon(string $environment): void
    {
        $ribbon = new Ribbon($environment, true, self::POLICY, [['php', '8.1']], new DateTimeImmutable('2028-01-01'));

        self::assertFalse($ribbon->shouldShow());
        self::assertSame('', $ribbon->html());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function productionLikeEnvironments(): iterable
    {
        yield 'production' => ['production'];
        yield 'PRODUCTION' => ['PRODUCTION'];
        yield 'prod' => ['prod'];
        yield 'live' => ['live'];
        yield 'empty' => [''];
        yield 'blank' => ['   '];
        yield 'unknown' => ['demo'];
        yield 'production-like' => ['production-2'];
        yield 'typo' => ['stagin'];
    }

    /**
     * The match ignores case and surrounding space, and the label keeps the
     * name exactly as given (escaped).
     */
    public function testEnvironmentMatchIgnoresCaseAndKeepsTheLabel(): void
    {
        self::assertTrue(Ribbon::showsFor('STAGING'));
        self::assertTrue(Ribbon::showsFor(' Local '));
        self::assertFalse(Ribbon::showsFor('Production'));

        self::assertSame(
            '<div class="helmet-ribbon" data-environment="STAGING">STAGING</div>',
            (new Ribbon('STAGING'))->html(),
        );
    }

    /**
     * A disabled ribbon stays hidden in a non-production environment too.
     */
    public function testDisabledRibbonIsHiddenInStaging(): void
    {
        $ribbon = new Ribbon('staging', false);

        self::assertFalse($ribbon->shouldShow());
        self::assertSame('', $ribbon->html());
    }

    /**
     * The raw PHP helper follows the same rule as the class and the Laravel
     * adapter: it renders in staging and never in production.
     */
    public function testHelperRendersInStagingAndNeverInProduction(): void
    {
        self::assertSame(
            '<div class="helmet-ribbon" data-environment="staging">staging</div>',
            helmet_ribbon('staging')->html(),
        );
        self::assertSame('', helmet_ribbon('production')->html());
        self::assertSame('', helmet_ribbon('production', true, self::POLICY)->html());
        self::assertSame('', helmet_ribbon('staging', false)->html());
    }

    /**
     * The old Waynestate\Helmet\Ribbon\helmet_ribbon() name still returns the
     * same HTML as the new Waynestate\Helmet\helmet_ribbon(), and it raises an
     * E_USER_DEPRECATED so a caller knows to switch.
     */
    public function testOldNamespacedHelperIsDeprecatedButStillRendersTheSameHtml(): void
    {
        $deprecations = [];
        set_error_handler(
            static function (int $errno, string $errstr) use (&$deprecations): bool {
                if ($errno === E_USER_DEPRECATED) {
                    $deprecations[] = $errstr;
                }

                return true;
            },
            E_USER_DEPRECATED,
        );

        try {
            $old = \Waynestate\Helmet\Ribbon\helmet_ribbon('staging');
            $new = helmet_ribbon('staging');
        } finally {
            restore_error_handler();
        }

        self::assertSame($new->html(), $old->html());
        self::assertCount(1, $deprecations);
        self::assertSame(
            'Waynestate\Helmet\Ribbon\helmet_ribbon() is deprecated; use Waynestate\Helmet\helmet_ribbon().',
            $deprecations[0],
        );
    }

    /**
     * The helper checks the running PHP version against the policy, and a
     * missing policy file still renders the plain ribbon.
     */
    public function testHelperChecksTheRunningPhpVersionAgainstThePolicy(): void
    {
        $version = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
        $path = tempnam(sys_get_temp_dir(), 'helmet-policy-');
        self::assertIsString($path);

        try {
            // A policy whose only PHP entry is the running version, long past
            // end of life, so the warning shows whatever today's date is.
            file_put_contents($path, (string) json_encode([
                'schema_version' => 1,
                'components' => [
                    'php' => [
                        $version => ['active_until' => '2000-01-01', 'security_until' => '2000-06-01'],
                    ],
                ],
            ]));

            self::assertSame(
                '<div class="helmet-ribbon" data-environment="staging">staging'
                . '<div class="helmet-ribbon-warning">PHP ' . $version . ' is end of life and no longer receives security updates. Upgrade to a supported version.</div>'
                . '</div>',
                helmet_ribbon('staging', true, $path)->html(),
            );
        } finally {
            unlink($path);
        }

        self::assertSame(
            '<div class="helmet-ribbon" data-environment="staging">staging</div>',
            helmet_ribbon('staging', true, __DIR__ . '/does-not-exist.json')->html(),
        );
    }

    /**
     * The tri-state parser: 1, true, on and yes force the ribbon on; 0,
     * false, off and no force it off; anything else is treated as unset so a
     * bad value cannot hide or force the ribbon.
     */
    #[DataProvider('forceValues')]
    public function testForceParsesSettingValues(?bool $expected, mixed $value): void
    {
        self::assertSame($expected, Ribbon::force($value));
    }

    /**
     * @return iterable<string, array{?bool, mixed}>
     */
    public static function forceValues(): iterable
    {
        // Listed by hand, not derived from the parser, so a change to the
        // accepted spellings fails here instead of passing quietly.
        yield 'one' => [true, '1'];
        yield 'true' => [true, 'true'];
        yield 'on' => [true, 'on'];
        yield 'yes' => [true, 'yes'];
        yield 'zero' => [false, '0'];
        yield 'false' => [false, 'false'];
        yield 'off' => [false, 'off'];
        yield 'no' => [false, 'no'];
        yield 'case-insensitive' => [true, 'TRUE'];
        yield 'surrounding-space' => [false, ' Off '];
        yield 'boolean-passes-through' => [true, true];
        yield 'boolean-false-passes-through' => [false, false];
        yield 'unset-null' => [null, null];
        yield 'empty-string' => [null, ''];
        yield 'typo' => [null, 'truly'];
        yield 'other-number' => [null, '2'];
        yield 'array-is-unset' => [null, []];
        yield 'object-is-unset' => [null, new \stdClass()];
    }

    /**
     * Forced on shows the ribbon in production, where the environment name
     * alone would never show it. This is the pre-production case: a host
     * that runs APP_ENV=production but wants the ribbon to prove it is not
     * the live site.
     */
    public function testForcedOnShowsTheRibbonInProduction(): void
    {
        $ribbon = new Ribbon(environment: 'production', forced: true);

        self::assertTrue($ribbon->shouldShow());
        self::assertSame(
            '<div class="helmet-ribbon" data-environment="production">production</div>',
            $ribbon->html(),
        );
    }

    /**
     * Forced off hides the ribbon in a non-production environment, so a
     * deploy can silence it without touching the master switch.
     */
    public function testForcedOffHidesTheRibbonInStaging(): void
    {
        $ribbon = new Ribbon(environment: 'staging', forced: false);

        self::assertFalse($ribbon->shouldShow());
        self::assertSame('', $ribbon->html());
    }

    /**
     * No force keeps today's behaviour exactly: staging shows, production
     * does not.
     */
    public function testUnforcedKeepsTheEnvironmentNameDecision(): void
    {
        self::assertTrue((new Ribbon(environment: 'staging', forced: null))->shouldShow());
        self::assertFalse((new Ribbon(environment: 'production', forced: null))->shouldShow());
    }

    /**
     * The label replaces the visible text while the data-environment
     * attribute keeps the real name, and the label is escaped like the name.
     */
    public function testLabelReplacesTheVisibleTextButNotDataEnvironment(): void
    {
        $ribbon = new Ribbon(environment: 'production', forced: true, label: 'PRE-PROD');

        self::assertSame(
            '<div class="helmet-ribbon" data-environment="production">PRE-PROD</div>',
            $ribbon->html(),
        );

        $xss = new Ribbon(environment: 'staging', label: '<b>bold</b>');

        self::assertSame(
            '<div class="helmet-ribbon" data-environment="staging">&lt;b&gt;bold&lt;/b&gt;</div>',
            $xss->html(),
        );
    }

    /**
     * The master switch still wins: a disabled ribbon stays hidden even when
     * forced on.
     */
    public function testDisabledMasterSwitchWinsOverForcedOn(): void
    {
        $ribbon = new Ribbon(environment: 'production', enabled: false, forced: true);

        self::assertFalse($ribbon->shouldShow());
        self::assertSame('', $ribbon->html());
    }

    /**
     * forcedShows() is the shared rule the raw PHP helper and the Laravel
     * adapter both build on: forced on always, forced off never, no force
     * falls back to the environment name.
     */
    public function testForcedShowsIsTheSharedRule(): void
    {
        self::assertTrue(Ribbon::forcedShows(true, 'production'));
        self::assertTrue(Ribbon::forcedShows(true, ''));
        self::assertFalse(Ribbon::forcedShows(false, 'staging'));
        self::assertFalse(Ribbon::forcedShows(false, 'local'));
        self::assertTrue(Ribbon::forcedShows(null, 'staging'));
        self::assertFalse(Ribbon::forcedShows(null, 'production'));
    }

    /**
     * The raw PHP helper takes the same force and label parameters and passes
     * them through to the ribbon.
     */
    public function testHelperTakesForceAndLabelParameters(): void
    {
        self::assertSame(
            '<div class="helmet-ribbon" data-environment="production">PRE-PROD</div>',
            helmet_ribbon('production', true, null, true, 'PRE-PROD')->html(),
        );
        self::assertSame('', helmet_ribbon('staging', true, null, false)->html());
        self::assertSame(
            '<div class="helmet-ribbon" data-environment="staging">staging</div>',
            helmet_ribbon('staging', true, null, null, null)->html(),
        );
    }
}
