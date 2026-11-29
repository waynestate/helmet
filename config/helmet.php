<?php

declare(strict_types=1);

use Waynestate\Helmet\Headers\SecurityHeaders;
use Waynestate\Helmet\Platform\Presets;
use Waynestate\Helmet\Ribbon\Ribbon;
use Waynestate\Helmet\Support\Setting;

/*
|--------------------------------------------------------------------------
| HELMET
|--------------------------------------------------------------------------
|
| The configuration for the HELMET baseline runtime. This file is the only
| place in the package that reads the environment: every setting goes
| through env(), except HELMET_PRESET, which goes through
| Waynestate\Helmet\Support\Setting and also asks the private
| waynestate/playbook package when the environment has no value. Every other
| part of the package reads these values through config().
|
| "preset"      The platform preset that fills "proxies" (see
|               Waynestate\Helmet\Platform\Presets). Set with the
|               HELMET_PRESET env var, or by the private
|               waynestate/playbook package when the environment has no
|               value. null when no preset is named.
|
| "proxies"     The trusted proxies (a list of IPs or CIDR ranges) that may
|               set the X-Forwarded-Proto header. Filled from HELMET_PROXIES
|               (comma-separated) when it is set. Only when HELMET_PROXIES
|               is unset does the list fall back to the HELMET_PRESET
|               preset, then to empty. Empty means the app trusts no proxy
|               and HTTPS is detected from the direct connection only.
|               HELMET_PROXIES wins over HELMET_PRESET. A set-but-empty or
|               whitespace-only HELMET_PROXIES keeps the empty list, so an
|               explicit empty value trusts nobody. An unknown
|               HELMET_PRESET throws, even when HELMET_PROXIES is set.
|
| "scope"       Where the SecurityHeaders middleware runs. "global" (the
|               default) adds it to the kernel's global middleware, so every
|               response - including 404s and JSON routes - carries the
|               baseline headers. "web" keeps it in the `web` middleware
|               group only. InjectRibbon always stays in the `web` group,
|               because it edits HTML. Set with the HELMET_SCOPE env var.
|
| "csp"         The Content-Security-Policy, as a policy array in the shape
|               SecurityHeaders::defaultCspPolicy() returns. The middleware
|               merges it over the core default, per directive: a directive
|               you set replaces the default's, a directive you leave out
|               keeps the default's, and a directive set to null is removed
|               (the same rule helmet_boot() applies to its "csp" option).
|               Defaults to the core default policy. Override it with a
|               JSON-encoded policy array via the HELMET_CSP env var, or edit
|               the array here once the config is published.
|
| "csp_report_uri"
|               The CSP report destination: an absolute https:// URL with a
|               host, or a path relative to the page's origin that starts
|               with a single slash. When set, the policy carries
|               "report-to csp-endpoint" and "report-uri <uri>", and the
|               response carries a Reporting-Endpoints header pointing
|               "csp-endpoint" at the same URI. null (the default) sends no
|               reporting directives. Set with the HELMET_CSP_REPORT_URI env
|               var. An invalid value throws
|               InvalidCspReportUriException when the headers are built.
|
| "csp_report_only"
|               When true, the policy is sent as
|               Content-Security-Policy-Report-Only instead of
|               Content-Security-Policy, so the browser reports violations
|               without enforcing them. Use it to roll out a stricter policy:
|               watch the reports, then flip it to false to enforce.
|               Defaults to false. Set with the HELMET_CSP_REPORT_ONLY env
|               var.
|
| "csp_trusted_types"
|               The Trusted Types directives, appended to the report-only
|               Content-Security-Policy header only (never the enforcing
|               header). Off by default. When enabled, the report-only policy
|               carries "require-trusted-types-for 'script'" and
|               "trusted-types <policies>".
|
|               "csp_trusted_types.enabled"
|                       Whether the directives are appended. Defaults to
|                       false. Set with the HELMET_CSP_TRUSTED_TYPES_ENABLED
|                       env var.
|
|               "csp_trusted_types.policies"
|                       The Trusted Types policy names. Defaults to
|                       ["default"]. Filled from
|                       HELMET_CSP_TRUSTED_TYPES_POLICIES (comma-separated).
|                       An invalid policy name throws
|                       \InvalidArgumentException when the headers are built.
|
| "csp_style_src_attr"
|               The inline style attribute mode (ADR-0001): "inline" (the
|               default) keeps style-src-attr 'unsafe-inline', which WayneUI's
|               recipes need; "report" keeps it and adds a report-only probe
|               with style-src-attr 'none', so the browser names each inline
|               style attribute a strict policy would block; "none" blocks
|               them. An app that sets style-src-attr in "csp" keeps its own
|               value. Any other value throws \InvalidArgumentException when
|               the headers are built. Set with the
|               HELMET_CSP_STYLE_SRC_ATTR env var.
|
| "coop"        The Cross-Origin-Opener-Policy value: "same-origin" (the
|               default), "same-origin-allow-popups", "noopener-allow-popups"
|               or "unsafe-none". null sends no COOP header. Set with the
|               HELMET_COOP env var. An invalid value throws
|               \InvalidArgumentException when the headers are built.
|
| "corp"        The Cross-Origin-Resource-Policy value: "same-site",
|               "same-origin" or "cross-origin". null (the default) sends no
|               CORP header. Set with the HELMET_CORP env var. An invalid
|               value throws \InvalidArgumentException when the headers are
|               built.
|
| "coep"        The Cross-Origin-Embedder-Policy value: "require-corp",
|               "credentialless" or "unsafe-none". null (the default) sends
|               no COEP header. require-corp blocks every cross-origin
|               resource that does not opt in with CORP or CORS, so test
|               before turning it on. Set with the HELMET_COEP env var. An
|               invalid value throws \InvalidArgumentException when the
|               headers are built.
|
| "permissions_policy"
|               The Permissions-Policy, as a feature map: each feature name
|               maps to its allowlist, an array of "self" and https origins.
|               An empty allowlist denies the feature. Defaults to the core
|               deny list (camera, geolocation, microphone, payment and usb
|               all denied). An empty array sends no Permissions-Policy
|               header. Override it with a JSON-encoded feature map via the
|               HELMET_PERMISSIONS_POLICY env var, or edit the array here
|               once the config is published. An invalid feature name or
|               allowlist entry throws \InvalidArgumentException when the
|               headers are built.
|
| "hsts"        The Strict-Transport-Security max-age, in seconds. Only sent
|               on HTTPS responses. Defaults to one year (31536000).
|
| "hsts_include_subdomains"
|               Whether the Strict-Transport-Security header covers
|               subdomains (the includeSubDomains directive). Only sent on
|               HTTPS responses. Defaults to true.
|
| "hsts_preload"
|               Whether to append the preload directive to the
|               Strict-Transport-Security header. Only sent on HTTPS
|               responses. Defaults to false. Set with the
|               HELMET_HSTS_PRELOAD env var. Preload is hard to undo: once a
|               browser has preloaded the domain it refuses plain-HTTP
|               connections until the preload entry is removed, so enable it
|               only when every subdomain serves HTTPS.
|
| "no_store"      Whether to send Cache-Control: no-store on matching
|               responses. Off by default. When enabled, the header is added
|               to every response (or to the matching path prefixes) unless
|               the response already sets Cache-Control.
|
|               "no_store.enabled"
|                       Whether the header is sent. Defaults to false. Set
|                       with the HELMET_NO_STORE_ENABLED env var.
|
|               "no_store.paths"
|                       Path prefixes that carry no-store. Empty (the
|                       default) means every response. Filled from
|                       HELMET_NO_STORE_PATHS (comma-separated).
|
 | "session"     The session cookie settings. The Laravel adapter reads them
 |               at boot and maps them onto Laravel's own session config; it
 |               does not apply the raw PHP ini hardening, because Laravel
 |               does not use PHP's native session. A raw PHP app passes the
 |               same array to helmet_boot() as its "session" option
 |               (helmet_boot() reads no environment).
 |
 |               "session.secure"
 |                       Whether the session cookie carries the Secure flag.
 |                       "auto" (the default) sets it only when the request
 |                       is HTTPS, as decided from the trusted-proxy list, so
 |                       the "citadel" preset is enough behind Citadel's
 |                       proxy. "always" sets it even when the request is not
 |                       HTTPS, for apps whose TLS always terminates in front
 |                       of the app; plain HTTP development then needs
 |                       "auto". In Laravel, "always" sets session.secure to
 |                       true and "auto" leaves it unset, so Laravel marks the
 |                       cookie Secure on each HTTPS request. An app that
 |                       sets session.secure itself (SESSION_SECURE_COOKIE)
 |                       keeps its own value. Set with the
 |                       HELMET_SESSION_SECURE env var. An invalid value
 |                       throws \InvalidArgumentException when the config
 |                       loads.
 |
 | "ribbon"      Whether the environment ribbon is injected into HTML
 |               responses in non-production environments. On by default.
 |
 | "env_ribbon"  Force the environment ribbon on (true) or off (false)
 |               regardless of the environment name. null (the default) lets
 |               the environment name decide, so this is how a deploy shows
 |               the ribbon even when APP_ENV is production, for example on
 |               a pre-production host that runs as production. Set with the
 |               HELMET_ENV_RIBBON env var: 1, true, on and yes force it on;
 |               0, false, off and no force it off, case-insensitively; any
 |               other value is treated as unset. It never overrides the
 |               "ribbon" master switch, which still wins when it is off.
 |
 | "env_ribbon_label"
 |               Text the environment ribbon shows instead of the
 |               environment name. null (the default) keeps the name. The
 |               data-environment attribute always carries the real name.
 |               Set with the HELMET_ENV_RIBBON_LABEL env var. An empty
 |               string means "not set".
 |
| "policy_path" The path to a CREED policy.json that the environment ribbon
|               reads to show a version warning for the running PHP (and, in
|               the Laravel adapter, the framework) version. null (the
|               default) means no version warning and no file read. A
|               missing, unreadable or invalid file produces no warning and
|               never breaks the page. Set with the HELMET_POLICY_PATH env
|               var.
|
| "dev_origin"  The Vite dev server origin, used only in the local
|               environment when the dev server is running (a hot file
|               exists). When set, it overrides the hot file contents. The
|               origin must be http or https on localhost, 127.0.0.1 or
|               [::1], with an optional port. An invalid origin is ignored
|               and a warning is logged. Set with the HELMET_DEV_ORIGIN env
 |               var. null when not set.
 |
 | "warn_debug"  Whether the Laravel adapter writes the
 |               helmet.debug_enabled_in_production warning when the app
 |               boots with app.debug true in the production environment.
 |               On by default. Set with the HELMET_WARN_DEBUG env var.
 |
 | "warn_broad_proxies"
 |               Whether the Laravel adapter writes the
 |               helmet.broad_trusted_proxy warning when the resolved
 |               trusted-proxy list contains a broad entry (an IPv4 range
 |               shorter than /16 or an IPv6 range shorter than /48). On by
 |               default. Set with the HELMET_WARN_BROAD_PROXIES env var.
 |
 | "error_pages" Whether the Laravel adapter answers a 4xx HTTP exception
 |               (abort(404), a missing route, a wrong method, a throttle)
 |               with HELMET's fixed client-error page instead of the
 |               framework's error view, so no exception message reaches the
 |               visitor. Requests that expect JSON, validation errors,
 |               authentication redirects and every 5xx stay with Laravel.
 |               Off by default. Set with the HELMET_ERROR_PAGES env var.
 |
 | "metrics"     The /metrics endpoint, in the Prometheus text exposition
|               format. Off by default. When enabled, a request is served
|               only if it presents the bearer token or comes from an
|               allowed client IP; anything else is 403, and an
|               enabled-but-unconfigured endpoint (no token and no allow
|               list) is 404 plus a warning. The client IP is resolved
|               through the "proxies" trusted-proxy list, so a spoofed
|               X-Forwarded-For from an untrusted peer cannot grant access.
|
|               "metrics.enabled"
|                       Whether the endpoint is on. Defaults to false. Set
|                       with the HELMET_METRICS_ENABLED env var.
|
|               "metrics.token"
|                       The bearer token a scraper must present
|                       (Authorization: Bearer <token>). null when not set.
|                       Set with the HELMET_METRICS_TOKEN env var.
|
|               "metrics.allow"
|                       A list of client IPs or CIDR ranges allowed to read
|                       the endpoint without a token. Filled from
|                       HELMET_METRICS_ALLOW (comma-separated). Empty by
|                       default.
|
|               "metrics.storage"
|                       Where the request metrics (counts and latency by
|                       route group, CSP violations) are kept between
|                       requests: "apcu", "redis" or "sqlite". null (the
|                       default) leaves request metrics off; the endpoint
|                       then reports the request-free gauges only. Set with
|                       the HELMET_METRICS_STORAGE env var.
|
|               "metrics.redis_url"
|                       For "redis": redis://[:password@]host[:port][/db].
|                       null means redis://127.0.0.1:6379. Set with the
|                       HELMET_METRICS_REDIS_URL env var.
|
|               "metrics.sqlite_path"
|                       For "sqlite": the database file. null means
|                       helmet-metrics.sqlite in the system temp folder.
|                       Set with the HELMET_METRICS_SQLITE_PATH env var.
|
| "csrf"        The request-forgery guard. Off by default. When enabled, a
|               state-changing request (anything other than GET, HEAD and
|               OPTIONS) is rejected with 403 unless Sec-Fetch-Site says
|               same-origin or none, says same-site when allow_same_site is
|               true, or the Origin header matches the request's own origin
|               or a trusted origin. An absent Origin passes, because a
|               non-browser client authenticates some other way.
|
|               "csrf.enabled"
|                       Whether the guard is on. Defaults to false. Set with
|                       the HELMET_CSRF_ENABLED env var.
|
|               "csrf.allow_same_site"
|                       Whether Sec-Fetch-Site: same-site passes. Defaults to
|                       false, because same-site still includes sibling
|                       subdomains. Set with the HELMET_CSRF_ALLOW_SAME_SITE
|                       env var.
|
|               "csrf.trusted_origins"
|                       Origins that may make state-changing requests to this
|                       app. Filled from HELMET_CSRF_TRUSTED_ORIGINS
|                       (comma-separated). Empty by default.
|
|               "csrf.except"
|                       Paths that skip the guard. A pattern is either an
|                       exact path or a prefix ending in "*"; "*" matches
|                       every path. Filled from HELMET_CSRF_EXCEPT
|                       (comma-separated). Empty by default.
|
*/

// HELMET_PROXIES wins over HELMET_PRESET, so an app can start from a preset
// and override the proxy list. With neither, nothing is trusted.
//
// The fallback is about whether the variable was set at all. env() returns
// null only when HELMET_PROXIES is unset. A set-but-empty or whitespace-only
// value is a deliberate "trust nobody" and keeps the empty list.
$helmetProxies = env('HELMET_PROXIES');
$proxies = [];
if (is_string($helmetProxies) && $helmetProxies !== '') {
    foreach (explode(',', $helmetProxies) as $proxy) {
        $proxy = trim($proxy);
        if ($proxy !== '') {
            $proxies[] = $proxy;
        }
    }
}

// The preset comes from the environment first, then from the private
// waynestate/playbook package when it is installed (Setting checks both).
// A missing preset is not an error: with no preset and no list, nothing
// is trusted.
$helmetPreset = Setting::get('HELMET_PRESET');

// An unknown preset throws even when HELMET_PROXIES already filled the
// list: a typo in HELMET_PRESET should fail loudly at boot instead of
// going silently unused.
$presetProxies = $helmetPreset !== null ? Presets::proxies($helmetPreset) : null;

// Fall back to the preset only when HELMET_PROXIES was never set at all.
// A set-but-empty or whitespace-only value already decided to trust
// nobody, so it keeps its empty list here.
if ($helmetProxies === null && $presetProxies !== null) {
    $proxies = $presetProxies;
}

$scope = env('HELMET_SCOPE', 'global');
if ($scope !== 'web') {
    $scope = 'global';
}

$csp = SecurityHeaders::defaultCspPolicy();
$helmetCsp = env('HELMET_CSP');
if (is_string($helmetCsp) && $helmetCsp !== '') {
    $decoded = json_decode($helmetCsp, true);
    if (is_array($decoded) && $decoded !== []) {
        $csp = $decoded;
    }
}

$hstsIncludeSubDomains = (bool) env('HELMET_HSTS_INCLUDE_SUBDOMAINS', true);
$hstsPreload = (bool) env('HELMET_HSTS_PRELOAD', false);

// An empty string from env means "not set", so normalize it to null.
$cspReportUri = env('HELMET_CSP_REPORT_URI');
$cspReportUri = is_string($cspReportUri) && $cspReportUri !== '' ? $cspReportUri : null;

$cspReportOnly = (bool) env('HELMET_CSP_REPORT_ONLY', false);

// The inline style attribute mode: "inline" by default. An empty value means
// "not set"; anything else is passed through and checked when the headers
// are built, so a typo fails loudly.
$cspStyleSrcAttr = env('HELMET_CSP_STYLE_SRC_ATTR');
$cspStyleSrcAttr = is_string($cspStyleSrcAttr) && trim($cspStyleSrcAttr) !== '' ? strtolower(trim($cspStyleSrcAttr)) : 'inline';

// Trusted Types: off by default. The policy names default to ["default"]; a
// non-empty HELMET_CSP_TRUSTED_TYPES_POLICIES replaces them, but a value that
// parses to nothing keeps the default so the header never goes empty.
$cspTrustedTypesEnabled = (bool) env('HELMET_CSP_TRUSTED_TYPES_ENABLED', false);
$cspTrustedTypesPolicies = ['default'];
$helmetCspTrustedTypesPolicies = env('HELMET_CSP_TRUSTED_TYPES_POLICIES');
if (is_string($helmetCspTrustedTypesPolicies) && $helmetCspTrustedTypesPolicies !== '') {
    $parsedPolicies = [];
    foreach (explode(',', $helmetCspTrustedTypesPolicies) as $policy) {
        $policy = trim($policy);
        if ($policy !== '') {
            $parsedPolicies[] = $policy;
        }
    }
    if ($parsedPolicies !== []) {
        $cspTrustedTypesPolicies = $parsedPolicies;
    }
}

// An empty string from env means "not set", so normalize it to null.
$coop = env('HELMET_COOP', 'same-origin');
$coop = is_string($coop) && $coop !== '' ? $coop : null;

$corp = env('HELMET_CORP');
$corp = is_string($corp) && $corp !== '' ? $corp : null;

$coep = env('HELMET_COEP');
$coep = is_string($coep) && $coep !== '' ? $coep : null;

// An empty JSON object is meaningful: it sends no Permissions-Policy header.
// Invalid JSON keeps the default deny list, like HELMET_CSP.
$permissionsPolicy = null;
$helmetPermissionsPolicy = env('HELMET_PERMISSIONS_POLICY');
if (is_string($helmetPermissionsPolicy) && $helmetPermissionsPolicy !== '') {
    $decoded = json_decode($helmetPermissionsPolicy, true);
    if (is_array($decoded)) {
        $permissionsPolicy = $decoded;
    }
}

// The /metrics endpoint: off by default. When on, it is protected by a
// bearer token and/or a client IP allow list.
$metricsEnabled = (bool) env('HELMET_METRICS_ENABLED', false);

$metricsToken = env('HELMET_METRICS_TOKEN');
$metricsToken = is_string($metricsToken) && $metricsToken !== '' ? $metricsToken : null;

$metricsAllow = env('HELMET_METRICS_ALLOW');
$metricsAllowList = [];
if (is_string($metricsAllow) && $metricsAllow !== '') {
    foreach (explode(',', $metricsAllow) as $entry) {
        $entry = trim($entry);
        if ($entry !== '') {
            $metricsAllowList[] = $entry;
        }
    }
}

// Request metrics need storage every worker shares; none means off.
$metricsStorage = env('HELMET_METRICS_STORAGE');
$metricsStorage = is_string($metricsStorage) && $metricsStorage !== '' ? strtolower($metricsStorage) : null;

$metricsRedisUrl = env('HELMET_METRICS_REDIS_URL');
$metricsRedisUrl = is_string($metricsRedisUrl) && $metricsRedisUrl !== '' ? $metricsRedisUrl : null;

$metricsSqlitePath = env('HELMET_METRICS_SQLITE_PATH');
$metricsSqlitePath = is_string($metricsSqlitePath) && $metricsSqlitePath !== '' ? $metricsSqlitePath : null;

// An empty string from env means "not set", so normalize it to null.
$policyPath = env('HELMET_POLICY_PATH');
$policyPath = is_string($policyPath) && $policyPath !== '' ? $policyPath : null;

// The environment ribbon force switch: null (the default) lets the
// environment name decide, true forces the ribbon on, false forces it off.
// Ribbon::force() owns the parse, so config, raw PHP and the tests share
// one rule; a value it does not recognize comes back as null.
$envRibbon = Ribbon::force(env('HELMET_ENV_RIBBON'));

// The ribbon label: text shown instead of the environment name. An empty
// string from env means "not set", so normalize it to null.
$envRibbonLabel = env('HELMET_ENV_RIBBON_LABEL');
$envRibbonLabel = is_string($envRibbonLabel) && $envRibbonLabel !== '' ? $envRibbonLabel : null;

// The debug-in-production warning: on by default. A deploy that boots with
// APP_DEBUG=true in production should show up in the logs.
$warnDebug = (bool) env('HELMET_WARN_DEBUG', true);

// The broad-trusted-proxy warning: on by default. A deploy that trusts a
// whole private range should show up in the logs.
$warnBroadProxies = (bool) env('HELMET_WARN_BROAD_PROXIES', true);

// The generic 4xx pages: off by default. When on, a 4xx HTTP exception is
// answered with HELMET's fixed client-error page (H42).
$errorPages = (bool) env('HELMET_ERROR_PAGES', false);

// The request-forgery guard: off by default. When on, it rejects
// state-changing requests that are not same-origin (or from a trusted
// origin).
$csrfEnabled = (bool) env('HELMET_CSRF_ENABLED', false);
$csrfAllowSameSite = (bool) env('HELMET_CSRF_ALLOW_SAME_SITE', false);

$csrfTrustedOrigins = env('HELMET_CSRF_TRUSTED_ORIGINS');
$csrfTrustedOriginsList = [];
if (is_string($csrfTrustedOrigins) && $csrfTrustedOrigins !== '') {
    foreach (explode(',', $csrfTrustedOrigins) as $origin) {
        $origin = trim($origin);
        if ($origin !== '') {
            $csrfTrustedOriginsList[] = $origin;
        }
    }
}

$csrfExcept = env('HELMET_CSRF_EXCEPT');
$csrfExceptList = [];
if (is_string($csrfExcept) && $csrfExcept !== '') {
    foreach (explode(',', $csrfExcept) as $pattern) {
        $pattern = trim($pattern);
        if ($pattern !== '') {
            $csrfExceptList[] = $pattern;
        }
    }
}

// Cache-Control: no-store: off by default. Empty paths mean every response.
$noStoreEnabled = (bool) env('HELMET_NO_STORE_ENABLED', false);
$noStorePaths = env('HELMET_NO_STORE_PATHS');
$noStorePathsList = [];
if (is_string($noStorePaths) && $noStorePaths !== '') {
    foreach (explode(',', $noStorePaths) as $path) {
        $path = trim($path);
        if ($path !== '') {
            $noStorePathsList[] = $path;
        }
    }
}

// The session cookie Secure flag: "auto" (the default) follows the request's
// HTTPS detection, "always" forces the flag for apps whose TLS terminates in
// front of the app. An invalid value fails loudly at boot.
$sessionSecure = env('HELMET_SESSION_SECURE', 'auto');
if ($sessionSecure !== 'auto' && $sessionSecure !== 'always') {
    throw new \InvalidArgumentException('HELMET_SESSION_SECURE must be "auto" or "always".');
}

return [
    'preset' => $helmetPreset,
    'proxies' => $proxies,
    'scope' => $scope,
    'csp' => $csp,
    'csp_report_uri' => $cspReportUri,
    'csp_report_only' => $cspReportOnly,
    'csp_trusted_types' => [
        'enabled' => $cspTrustedTypesEnabled,
        'policies' => $cspTrustedTypesPolicies,
    ],
    'csp_style_src_attr' => $cspStyleSrcAttr,
    'coop' => $coop,
    'corp' => $corp,
    'coep' => $coep,
    'permissions_policy' => $permissionsPolicy,
    'hsts' => (int) env('HELMET_HSTS_MAX_AGE', 31536000),
    'hsts_include_subdomains' => $hstsIncludeSubDomains,
    'hsts_preload' => $hstsPreload,
    'no_store' => [
        'enabled' => $noStoreEnabled,
        'paths' => $noStorePathsList,
    ],
    'session' => [
        'secure' => $sessionSecure,
    ],
    'ribbon' => (bool) env('HELMET_RIBBON', true),
    'env_ribbon' => $envRibbon,
    'env_ribbon_label' => $envRibbonLabel,
    'policy_path' => $policyPath,
    'dev_origin' => env('HELMET_DEV_ORIGIN'),
    'warn_debug' => $warnDebug,
    'warn_broad_proxies' => $warnBroadProxies,
    'error_pages' => $errorPages,
    'metrics' => [
        'enabled' => $metricsEnabled,
        'token' => $metricsToken,
        'allow' => $metricsAllowList,
        'storage' => $metricsStorage,
        'redis_url' => $metricsRedisUrl,
        'sqlite_path' => $metricsSqlitePath,
    ],
    'csrf' => [
        'enabled' => $csrfEnabled,
        'allow_same_site' => $csrfAllowSameSite,
        'trusted_origins' => $csrfTrustedOriginsList,
        'except' => $csrfExceptList,
    ],
];
