<?php

declare(strict_types=1);

namespace Waynestate\Helmet\Tests\Laravel;

use Dotenv\Dotenv;
use Waynestate\Helmet\Headers\SecurityHeaders;

final class ConfigTest extends TestCase
{
    protected function tearDown(): void
    {
        $this->clearEnv('HELMET_PROXIES');
        $this->clearEnv('HELMET_PRESET');
        $this->clearEnv('HELMET_SCOPE');
        $this->clearEnv('HELMET_CSP');
        $this->clearEnv('HELMET_HSTS_MAX_AGE');
        $this->clearEnv('HELMET_HSTS_INCLUDE_SUBDOMAINS');
        $this->clearEnv('HELMET_RIBBON');
        $this->clearEnv('HELMET_ENV_RIBBON');
        $this->clearEnv('HELMET_ENV_RIBBON_LABEL');
        $this->clearEnv('HELMET_CSP_REPORT_URI');
        $this->clearEnv('HELMET_CSP_REPORT_ONLY');
        $this->clearEnv('HELMET_COOP');
        $this->clearEnv('HELMET_CORP');
        $this->clearEnv('HELMET_COEP');
        $this->clearEnv('HELMET_PERMISSIONS_POLICY');
        $this->clearEnv('HELMET_CSRF_ENABLED');
        $this->clearEnv('HELMET_CSRF_ALLOW_SAME_SITE');
        $this->clearEnv('HELMET_CSRF_TRUSTED_ORIGINS');
        $this->clearEnv('HELMET_CSRF_EXCEPT');
        $this->clearEnv('HELMET_SESSION_SECURE');

        parent::tearDown();
    }

    public function testProxiesEnvVarIsSplitIntoAList(): void
    {
        $this->putEnv('HELMET_PROXIES', '10.0.0.1, 10.0.0.0/8');
        $this->reloadPackageConfig();

        self::assertSame(['10.0.0.1', '10.0.0.0/8'], config('helmet.proxies'));
    }

    public function testPresetEnvVarFillsProxies(): void
    {
        $this->putEnv('HELMET_PRESET', 'citadel');
        $this->reloadPackageConfig();
        self::assertSame(['172.18.0.1'], config('helmet.proxies'));
        self::assertSame('citadel', config('helmet.preset'));

        $this->putEnv('HELMET_PRESET', 'docker');
        $this->reloadPackageConfig();
        self::assertSame([], config('helmet.proxies'));
        self::assertSame('docker', config('helmet.preset'));
    }

    public function testNoPresetLeavesPresetNullAndProxiesEmpty(): void
    {
        self::assertNull(config('helmet.preset'));
        self::assertSame([], config('helmet.proxies'));
    }

    public function testProxiesEnvVarWinsOverPreset(): void
    {
        $this->putEnv('HELMET_PRESET', 'citadel');
        $this->putEnv('HELMET_PROXIES', '10.0.0.1');
        $this->reloadPackageConfig();

        self::assertSame(['10.0.0.1'], config('helmet.proxies'));
        // The preset is still reported, but the explicit list is what is used.
        self::assertSame('citadel', config('helmet.preset'));
    }

    public function testUnknownPresetThrowsAtConfigLoad(): void
    {
        $this->putEnv('HELMET_PRESET', 'openshift');

        $this->expectException(\Waynestate\Helmet\Platform\UnknownPresetException::class);
        $this->reloadPackageConfig();
    }

    public function testUnknownPresetThrowsEvenWhenProxiesAreSet(): void
    {
        // HELMET_PROXIES wins over HELMET_PRESET for the proxy list, but a
        // typo in the preset name still has to fail loudly at boot instead
        // of going silently unused.
        $this->putEnv('HELMET_PRESET', 'openshift');
        $this->putEnv('HELMET_PROXIES', '10.0.0.1');

        $this->expectException(\Waynestate\Helmet\Platform\UnknownPresetException::class);
        $this->reloadPackageConfig();
    }

    public function testExplicitEmptyProxiesUnsetWithPresetUsesPresetList(): void
    {
        // HELMET_PROXIES is unset, so the preset list fills the gap. This
        // is the only case that may borrow the preset.
        $this->putEnv('HELMET_PRESET', 'citadel');
        $this->reloadPackageConfig();

        self::assertSame(['172.18.0.1'], config('helmet.proxies'));
        self::assertSame('citadel', config('helmet.preset'));
    }

    public function testExplicitEmptyProxiesSetToEmptyWithPresetKeepsEmptyList(): void
    {
        // HELMET_PROXIES is set to an empty string, which means the
        // operator wants to trust nobody. The preset list must not come
        // back.
        $this->putEnv('HELMET_PRESET', 'citadel');
        $this->putEnv('HELMET_PROXIES', '');
        $this->reloadPackageConfig();

        self::assertSame([], config('helmet.proxies'));
        self::assertSame('citadel', config('helmet.preset'));

        // A whitespace-only value means the same thing.
        $this->putEnv('HELMET_PROXIES', '   ');
        $this->reloadPackageConfig();

        self::assertSame([], config('helmet.proxies'));
    }

    public function testExplicitEmptyProxiesSetToListWithPresetUsesThatList(): void
    {
        // A non-empty HELMET_PROXIES still wins over the preset, exactly
        // as before.
        $this->putEnv('HELMET_PRESET', 'citadel');
        $this->putEnv('HELMET_PROXIES', '10.0.0.1, 10.0.0.0/8');
        $this->reloadPackageConfig();

        self::assertSame(['10.0.0.1', '10.0.0.0/8'], config('helmet.proxies'));
        self::assertSame('citadel', config('helmet.preset'));
    }

    public function testScopeEnvVarIsReadWithGlobalAsTheDefault(): void
    {
        self::assertSame('global', config('helmet.scope'));

        $this->putEnv('HELMET_SCOPE', 'web');
        $this->reloadPackageConfig();
        self::assertSame('web', config('helmet.scope'));

        $this->putEnv('HELMET_SCOPE', 'global');
        $this->reloadPackageConfig();
        self::assertSame('global', config('helmet.scope'));
    }

    public function testUnknownScopeFallsBackToGlobal(): void
    {
        $this->putEnv('HELMET_SCOPE', 'everywhere');
        $this->reloadPackageConfig();

        self::assertSame('global', config('helmet.scope'));
    }

    public function testHstsIncludeSubDomainsEnvVarIsReadWithTrueAsTheDefault(): void
    {
        self::assertTrue(config('helmet.hsts_include_subdomains'));

        $this->putEnv('HELMET_HSTS_INCLUDE_SUBDOMAINS', 'false');
        $this->reloadPackageConfig();
        self::assertFalse(config('helmet.hsts_include_subdomains'));

        $this->putEnv('HELMET_HSTS_INCLUDE_SUBDOMAINS', 'true');
        $this->reloadPackageConfig();
        self::assertTrue(config('helmet.hsts_include_subdomains'));
    }

    public function testValidCspEnvVarOverridesTheDefault(): void
    {
        $custom = [
            'default-src' => ["'self'"],
            'script-src' => ["'self'", 'https://env-csp-test.example'],
        ];
        $this->putEnv('HELMET_CSP', json_encode($custom));
        $this->reloadPackageConfig();

        self::assertSame($custom, config('helmet.csp'));
    }

    public function testInvalidCspEnvVarKeepsTheDefault(): void
    {
        $this->putEnv('HELMET_CSP', '{not valid json');
        $this->reloadPackageConfig();

        self::assertSame(SecurityHeaders::defaultCspPolicy(), config('helmet.csp'));
    }

    public function testEmptyCspEnvVarKeepsTheDefault(): void
    {
        $this->putEnv('HELMET_CSP', '');
        $this->reloadPackageConfig();

        self::assertSame(SecurityHeaders::defaultCspPolicy(), config('helmet.csp'));
    }

    /**
     * The README shows HELMET_CSP written for a .env file. Feed that exact
     * line through the .env parser Laravel uses, to prove the quoting works.
     */
    public function testCspLineFromTheReadmeSurvivesTheDotEnvParser(): void
    {
        $line = 'HELMET_CSP="{\"img-src\":[\"\'self\'\",\"data:\"],\"form-action\":null}"';
        $this->putEnv('HELMET_CSP', Dotenv::parse($line)['HELMET_CSP']);
        $this->reloadPackageConfig();

        self::assertSame(
            ['img-src' => ["'self'", 'data:'], 'form-action' => null],
            config('helmet.csp'),
        );
    }

    public function testOtherEnvVarsAreReadWithTheirDefaults(): void
    {
        self::assertSame(31536000, config('helmet.hsts'));
        self::assertTrue(config('helmet.ribbon'));
        self::assertSame([], config('helmet.proxies'));

        $this->putEnv('HELMET_HSTS_MAX_AGE', '600');
        $this->putEnv('HELMET_RIBBON', 'false');
        $this->reloadPackageConfig();

        self::assertSame(600, config('helmet.hsts'));
        self::assertFalse(config('helmet.ribbon'));
    }

    /**
     * HELMET_ENV_RIBBON is a tri-state: 1/true/on/yes force the ribbon on,
     * 0/false/off/no force it off, and unset or an unrecognized value leaves
     * the environment name in charge (null).
     */
    public function testEnvRibbonEnvVarIsReadAsATriStateWithNullAsTheDefault(): void
    {
        self::assertNull(config('helmet.env_ribbon'));

        $this->putEnv('HELMET_ENV_RIBBON', '1');
        $this->reloadPackageConfig();
        self::assertTrue(config('helmet.env_ribbon'));

        $this->putEnv('HELMET_ENV_RIBBON', 'true');
        $this->reloadPackageConfig();
        self::assertTrue(config('helmet.env_ribbon'));

        $this->putEnv('HELMET_ENV_RIBBON', 'on');
        $this->reloadPackageConfig();
        self::assertTrue(config('helmet.env_ribbon'));

        $this->putEnv('HELMET_ENV_RIBBON', 'yes');
        $this->reloadPackageConfig();
        self::assertTrue(config('helmet.env_ribbon'));

        $this->putEnv('HELMET_ENV_RIBBON', '0');
        $this->reloadPackageConfig();
        self::assertFalse(config('helmet.env_ribbon'));

        $this->putEnv('HELMET_ENV_RIBBON', 'false');
        $this->reloadPackageConfig();
        self::assertFalse(config('helmet.env_ribbon'));

        $this->putEnv('HELMET_ENV_RIBBON', 'off');
        $this->reloadPackageConfig();
        self::assertFalse(config('helmet.env_ribbon'));

        $this->putEnv('HELMET_ENV_RIBBON', 'no');
        $this->reloadPackageConfig();
        self::assertFalse(config('helmet.env_ribbon'));

        // A bad value is treated as unset, so it cannot hide or force the
        // ribbon.
        $this->putEnv('HELMET_ENV_RIBBON', 'maybe');
        $this->reloadPackageConfig();
        self::assertNull(config('helmet.env_ribbon'));

        // An empty value means "not set", the same as unset.
        $this->putEnv('HELMET_ENV_RIBBON', '');
        $this->reloadPackageConfig();
        self::assertNull(config('helmet.env_ribbon'));
    }

    public function testEnvRibbonLabelEnvVarIsReadWithNullAsTheDefault(): void
    {
        self::assertNull(config('helmet.env_ribbon_label'));

        $this->putEnv('HELMET_ENV_RIBBON_LABEL', 'PRE-PROD');
        $this->reloadPackageConfig();
        self::assertSame('PRE-PROD', config('helmet.env_ribbon_label'));

        // An empty value means "not set", the same as unset.
        $this->putEnv('HELMET_ENV_RIBBON_LABEL', '');
        $this->reloadPackageConfig();
        self::assertNull(config('helmet.env_ribbon_label'));
    }

    public function testCspReportUriEnvVarIsReadWithNullAsTheDefault(): void
    {
        self::assertNull(config('helmet.csp_report_uri'));

        $this->putEnv('HELMET_CSP_REPORT_URI', 'https://example.com/csp-report');
        $this->reloadPackageConfig();
        self::assertSame('https://example.com/csp-report', config('helmet.csp_report_uri'));

        // An empty value is treated as "no endpoint", the same as unset.
        $this->putEnv('HELMET_CSP_REPORT_URI', '');
        $this->reloadPackageConfig();
        self::assertNull(config('helmet.csp_report_uri'));
    }

    public function testCspReportOnlyEnvVarIsReadWithFalseAsTheDefault(): void
    {
        self::assertFalse(config('helmet.csp_report_only'));

        $this->putEnv('HELMET_CSP_REPORT_ONLY', 'true');
        $this->reloadPackageConfig();
        self::assertTrue(config('helmet.csp_report_only'));

        $this->putEnv('HELMET_CSP_REPORT_ONLY', 'false');
        $this->reloadPackageConfig();
        self::assertFalse(config('helmet.csp_report_only'));
    }

    public function testCoopEnvVarIsReadWithSameOriginAsTheDefault(): void
    {
        self::assertSame('same-origin', config('helmet.coop'));

        $this->putEnv('HELMET_COOP', 'unsafe-none');
        $this->reloadPackageConfig();
        self::assertSame('unsafe-none', config('helmet.coop'));

        // An empty value is treated as "no COOP header", the same as null.
        $this->putEnv('HELMET_COOP', '');
        $this->reloadPackageConfig();
        self::assertNull(config('helmet.coop'));
    }

    public function testCorpEnvVarIsReadWithNullAsTheDefault(): void
    {
        self::assertNull(config('helmet.corp'));

        $this->putEnv('HELMET_CORP', 'same-site');
        $this->reloadPackageConfig();
        self::assertSame('same-site', config('helmet.corp'));

        // An empty value is treated as "no CORP header", the same as unset.
        $this->putEnv('HELMET_CORP', '');
        $this->reloadPackageConfig();
        self::assertNull(config('helmet.corp'));
    }

    public function testCoepEnvVarIsReadWithNullAsTheDefault(): void
    {
        self::assertNull(config('helmet.coep'));

        $this->putEnv('HELMET_COEP', 'require-corp');
        $this->reloadPackageConfig();
        self::assertSame('require-corp', config('helmet.coep'));

        // An empty value is treated as "no COEP header", the same as unset.
        $this->putEnv('HELMET_COEP', '');
        $this->reloadPackageConfig();
        self::assertNull(config('helmet.coep'));
    }

    public function testPermissionsPolicyEnvVarIsReadWithNullAsTheDefault(): void
    {
        self::assertNull(config('helmet.permissions_policy'));

        $this->putEnv('HELMET_PERMISSIONS_POLICY', '{"camera":["self"]}');
        $this->reloadPackageConfig();
        self::assertSame(['camera' => ['self']], config('helmet.permissions_policy'));

        // An empty JSON object is meaningful: it sends no Permissions-Policy
        // header, so it must survive as an empty array, not fall back to null.
        $this->putEnv('HELMET_PERMISSIONS_POLICY', '{}');
        $this->reloadPackageConfig();
        self::assertSame([], config('helmet.permissions_policy'));

        // Invalid JSON keeps the default (null), like HELMET_CSP.
        $this->putEnv('HELMET_PERMISSIONS_POLICY', '{not valid json');
        $this->reloadPackageConfig();
        self::assertNull(config('helmet.permissions_policy'));

        // An empty value is treated as "not set", the same as unset.
        $this->putEnv('HELMET_PERMISSIONS_POLICY', '');
        $this->reloadPackageConfig();
        self::assertNull(config('helmet.permissions_policy'));
    }

    public function testCsrfEnvVarsAreReadWithTheirDefaults(): void
    {
        self::assertFalse(config('helmet.csrf.enabled'));
        self::assertFalse(config('helmet.csrf.allow_same_site'));
        self::assertSame([], config('helmet.csrf.trusted_origins'));
        self::assertSame([], config('helmet.csrf.except'));

        $this->putEnv('HELMET_CSRF_ENABLED', 'true');
        $this->putEnv('HELMET_CSRF_ALLOW_SAME_SITE', 'true');
        $this->putEnv('HELMET_CSRF_TRUSTED_ORIGINS', 'https://a.example, https://b.example:8443');
        $this->putEnv('HELMET_CSRF_EXCEPT', '/webhook, /api/*');
        $this->reloadPackageConfig();

        self::assertTrue(config('helmet.csrf.enabled'));
        self::assertTrue(config('helmet.csrf.allow_same_site'));
        self::assertSame(['https://a.example', 'https://b.example:8443'], config('helmet.csrf.trusted_origins'));
        self::assertSame(['/webhook', '/api/*'], config('helmet.csrf.except'));

        $this->putEnv('HELMET_CSRF_ENABLED', 'false');
        $this->putEnv('HELMET_CSRF_ALLOW_SAME_SITE', 'false');
        $this->putEnv('HELMET_CSRF_TRUSTED_ORIGINS', '');
        $this->putEnv('HELMET_CSRF_EXCEPT', '');
        $this->reloadPackageConfig();

        self::assertFalse(config('helmet.csrf.enabled'));
        self::assertFalse(config('helmet.csrf.allow_same_site'));
        self::assertSame([], config('helmet.csrf.trusted_origins'));
        self::assertSame([], config('helmet.csrf.except'));
    }

    public function testSessionSecureEnvVarIsReadWithAutoAsTheDefault(): void
    {
        self::assertSame('auto', config('helmet.session.secure'));

        $this->putEnv('HELMET_SESSION_SECURE', 'always');
        $this->reloadPackageConfig();
        self::assertSame('always', config('helmet.session.secure'));
    }

    /**
     * Unlike HELMET_SCOPE (an unknown value falls back to the default), an
     * invalid secure mode is a typo that would silently change cookie
     * behavior, so it fails loudly at boot instead.
     */
    public function testInvalidSessionSecureThrowsAtConfigLoad(): void
    {
        $this->putEnv('HELMET_SESSION_SECURE', 'bogus');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('HELMET_SESSION_SECURE must be "auto" or "always".');
        $this->reloadPackageConfig();
    }
}
