---
title: "HELMET: Put it on before you ship."
description: "HELMET is a small PHP package that sends the security headers and a nonce-based CSP, hardens the session, checks the proxy, answers /up and writes JSON logs. Raw PHP, Laravel and PSR-15 apps all use the same core."
url: https://helmet.apps.wayne.edu/
llms: https://helmet.apps.wayne.edu/llms.txt
generator: Squire agent-ready
---

Play 0 · every app, every snap

# HELMET

HELMET stands for Headers, Errors, Logging, Monitoring, Environment, Trust.

Put it on before you ship.

HELMET is one small PHP package with no framework underneath. Before your app serves its first page, it sends the security headers, hardens the session, checks that the request really came over HTTPS, answers `/up` and sets up JSON logs. Raw PHP, Laravel and PSR-15 apps all wear the same one, so they send the same headers.

```
composer require waynestate/helmet
```

Already included in [WELD](https://weld.apps.wayne.edu/) and in every [Sourdough](https://sourdough.apps.wayne.edu/) app. Use HELMET on its own to add the security headers and a hardened session to an app you already have.

[Open the playbook](https://helmet.apps.wayne.edu/#playbook) [Pregame: three steps to kickoff](https://helmet.apps.wayne.edu/#quick-start)

Five rushers, five blockers, zero sacks. Point at a call to see who blocks whom.

## The playbook

Each play is one protection and the attack it stops. Laminated, because coffee happens on the sideline.

1. ### Play 22: Nonce Dive
   CSP
   Blocks Injected script (XSS)
   A fresh nonce on every response, plus `strict-dynamic`. A script without the nonce does not run, and there is no `'unsafe-inline'` or `'unsafe-eval'` to sneak through.
   `script-src 'self' 'nonce-…' 'strict-dynamic'`
   New nonce every snap.
2. ### Play 34: Frame Screen
   FRAMES
   Blocks Clickjacking
   `frame-ancestors 'self'` in the policy, and `X-Frame-Options` for older browsers. A stranger's page cannot frame yours and trick a click.
   `X-Frame-Options: SAMEORIGIN`
   No strangers in the frame.
3. ### Play 47: Long Snap
   HSTS
   Blocks A downgrade to plain HTTP
   The default is one year and covers subdomains, and HELMET sends it only when the request really was HTTPS. Start with a short `max-age` and raise it once nothing breaks. `preload` is the domain owner's call, so HELMET never adds it.
   `Strict-Transport-Security: max-age=31536000; includeSubDomains`
   Start short, then go long.
4. ### Play 41: Session Lock
   SESSION
   Blocks Session fixation and cookie theft
   HELMET turns on strict mode, cookie-only session IDs, `HttpOnly` and `SameSite=Lax` before the session starts. `Secure` follows the HTTPS decision, so behind Citadel's trusted proxy an HTTPS page gets it; pass `'secure' => 'always'` (or `HELMET_SESSION_SECURE=always` in Laravel) to force it. It won't run once a session is already active, because changing these mid-session does nothing.
   `session.use_strict_mode=1 cookie_httponly=1 cookie_samesite=Lax`
   Strapped before kickoff.
5. ### Play 58: Proxy Trap
   PROXIES
   Blocks A forged X-Forwarded-Proto
   HELMET believes `X-Forwarded-Proto` only when it comes from a trusted proxy's address. A spoofed one from the internet is ignored, and no HSTS goes out on a request that wasn't really secure. List the proxy's own address, never a whole private range.
   `helmet_boot(['preset' => 'citadel'])`
   The Unsung hero of the line.
6. ### Play 00: Victory Formation
   /UP
   Blocks A slow app called dead
   `GET` or `HEAD /up` answers `200 ok` with `Cache-Control: no-store` before your code runs, so the load balancer sees a live container even while the app is busy. Dependency checks go on `/ready`, opt-in, so a database blip never restarts a healthy app.
   `GET /up → 200 ok`
   Take a knee. Still up.

### Equipment check: the headers on every response

`SecurityHeaders::build()` makes these seven for raw PHP and Laravel alike, and a test checks that both send the same names and values. `Cross-Origin-Resource-Policy` and `Cross-Origin-Embedder-Policy` stay on the bench until you call their number.

- `Content-Security-Policy`the WayneUI default policy, a fresh nonce and `strict-dynamic`
- `X-Content-Type-Options``nosniff`
- `X-Frame-Options``SAMEORIGIN`
- `Referrer-Policy``strict-origin-when-cross-origin`
- `Permissions-Policy``camera=(), geolocation=(), microphone=(), payment=(), usb=()`
- `Cross-Origin-Opener-Policy``same-origin`, configurable
- `Strict-Transport-Security`one year with `includeSubDomains`, on HTTPS only

#### On the bench, opt-in, off by default

- `Cross-Origin-Resource-Policy``corp` or `HELMET_CORP`: `same-site`, `same-origin` or `cross-origin`
- `Cross-Origin-Embedder-Policy``coep` or `HELMET_COEP`: `require-corp`, `credentialless` or `unsafe-none`

**Even on a fumble.** The middleware still sends the headers when the inner handler throws, and `X-Powered-By` is stripped from every response. Milquetoast is a Helmet song. It is not a Content-Security-Policy.

## Pregame: three steps to kickoff

Pick your app's shape below. The commands are the same in PowerShell, bash and zsh, because Composer and Artisan don't care which shell snapped the ball.

Scoreboard: pregame, three steps to kickoff. HELMET 7, rushers 0: seven security headers sent, zero sacks allowed.

**Raw PHP**

### Raw PHP

1. Step 1: Strap it on
   It's one Composer package, and it doesn't need a framework.
   ```
   composer require waynestate/helmet
   ```
2. Step 2: Call helmet_boot() at the top
   Put it first in your front controller, before anything is echoed. This one call sends the headers, hardens the session, checks the proxy and answers `/up`.
   ```
   use function Waynestate\Helmet\helmet_boot;
   
   $helmet = helmet_boot(['preset' => 'citadel']);
   ```
3. Step 3: Nonce your inline scripts
   `$helmet['nonce']` is this request's nonce. If you use Vite, the meta tag lets its runtime use the nonce too.
   ```
   echo helmet_csp_nonce_meta($helmet['nonce']); // in <head>
   
   <script nonce="<?= $helmet['nonce'] ?>">…</script>
   ```

**Laravel**

### Laravel

1. Step 1: Strap it on
   Package discovery registers the provider and both middlewares. Nothing to add to `bootstrap/providers.php`.
   ```
   composer require waynestate/helmet
   ```
2. Step 2: Publish config/helmet.php
   Change the CSP there, where it's a PHP array. In `.env` it would have to be escaped JSON.
   ```
   php artisan vendor:publish --tag=helmet-config
   ```
3. Step 3: Set the platform in .env
   Keep `health: '/up'` in `withRouting()`, because the adapter adds no route of its own. `@vite` already carries the nonce.
   ```
   HELMET_PRESET=citadel
   ```

**PSR-15**

### PSR-15

1. Step 1: Strap it on
   The same core, mounted in a middleware pipeline.
   ```
   composer require waynestate/helmet
   ```
2. Step 2: Line up the middleware, /up first
   The health check goes first, then the headers. The headers still go out when the inner handler throws.
   ```
   $factory = new Psr17Factory();
   $proxies = new TrustedProxies(Presets::proxies('citadel'));
   
   $middleware = [
       new HealthCheck($factory, $factory, '/up'),
       new SecurityHeadersMiddleware($proxies),
   ];
   ```
3. Step 3: Read the nonce downstream
   Your handlers get the same nonce the CSP header carries, from a request attribute.
   ```
   $request->getAttribute('helmet.csp_nonce')
   ```

**Off the WSU platform?** Skip the preset and list the one address your front proxy connects from, for example `'trusted_proxies' => ['203.0.113.10']`. Never a whole private range: a broad range also trusts the other containers on the network. An unknown preset name throws at boot, so a typo fails loudly instead of trusting nothing.

## The huddle

Five prompts for the coding agent you already use. Copy one, or run it straight in OpenCode, Claude Code, Codex or ChatGPT. Each one has the agent work out your app's shape first and ask you before it guesses, and lists what it must not change.

### Get started with HELMET

The agent works out your app's shape and where it runs, then writes the smallest plan to add HELMET. It changes nothing yet.

A prompt for your coding agent. Copy it as it stands:

```text
You are a coding agent helping a Wayne State University developer add HELMET to the PHP app in this folder. HELMET is the baseline runtime of WELD, the Wayne State application stack: one small PHP core that sends the security headers and a nonce-based CSP, hardens the session, decides whether a request really arrived over HTTPS from a trusted proxy, answers the /up health check, and writes JSON logs. Raw PHP, Laravel and PSR-15 all mount the same core, so they send the same headers.

Read first:
- https://helmet.apps.wayne.edu/llms.txt, the index of HELMET's pages, each one as Markdown. Fetch the pages you need; do not work from memory.
- This app's composer.json and composer.lock, its front controller or bootstrap/app.php, and every inline script, inline style and third-party origin its pages load.
- ADVISOR, the stack's MCP server, if it is connected: read_project_docs for helmet, and list_stack_rules for the runtime chapter. If it is not connected, say so and work from the pages. How to add it: https://advisor.apps.wayne.edu/llms.txt

Task:
1. Say which formation this app is: raw PHP, Laravel with Blade, Laravel with Inertia and Vue, or a PSR-15 pipeline.
2. Say where it runs: on Citadel (the citadel preset) or elsewhere, and if elsewhere, which single proxy address HELMET_PROXIES should trust.
3. List what the default CSP would block in this app today (inline scripts without a nonce, eval, outside origins), and how to fix each one.
4. Write the plan as numbered steps, starting with `composer require waynestate/helmet`. Change nothing yet.

Constraints:
- Trust only the address the front proxy connects from, never a whole private range such as 10.0.0.0/8.
- Never loosen the CSP to make a page work: no unsafe-eval, and no unsafe-inline for scripts. Nonce the script, or move it into a file.
- Playbook is private on git.wayne.edu. If you get a 404, ask the Enterprise Applications team for read access. HELMET runs without it, from the environment alone.
- Never put a secret, a token or a key in a committed file.
- Ask me before you guess, and before you touch anything that deploys.

Output: the formation, the platform and its proxy setting, a table of what the CSP blocks today and the fix for each, the plan, then your questions.
```

### Or call your formation

### HELMET in a raw PHP app

Adds `helmet_boot()` to the front controller and the nonce to each inline script. If some pages skip the front controller, it adds `public/up.php` too.

A prompt for your coding agent. Copy it as it stands:

```text
You are a coding agent adding HELMET to a raw PHP app (no framework) at Wayne State University. HELMET is the baseline runtime of WELD, the Wayne State application stack.

Read first:
- https://helmet.apps.wayne.edu/llms.txt, then the README's Raw PHP section, The headers and The session.
- This app's composer.json, its front controller or entry scripts, every page template, and where it calls session_start().
- ADVISOR, the stack's MCP server, if it is connected: read_project_docs for helmet, and list_stack_rules with permutation raw-php. If it is not connected, say so and work from the pages.

Task:
1. Install with `composer require waynestate/helmet`.
2. Call helmet_boot() once at the very top of the front controller, before anything is echoed, with the citadel preset on Citadel (or trusted_proxies set to the one proxy address elsewhere) and a log stream of php://stderr off Citadel.
3. Put the nonce helmet_boot() returns on every inline script tag, and print helmet_csp_nonce_meta() in the head when the pages use Vite.
4. If some entry points never reach the front controller, add the two-line public/up.php that calls helmet_up(), as the README shows.
5. Show me each file you would change before you write it.

Constraints:
- Do not start the session before helmet_boot(); HELMET hardens it.
- HELMET renames a session still called PHPSESSID, so existing sessions end once on the first deploy. Say so in your output.
- Never loosen the CSP to make a page work: no unsafe-eval, and no unsafe-inline for scripts.
- Trust only the address the front proxy connects from, never a whole private range.
- Ask me before you guess, and before you touch anything that deploys.

Output: the changes as a diff per file, then how to check the headers locally (for example with curl -I), then your questions.
```

### HELMET in a Laravel app with Blade

Publishes the config, sets the platform and puts the nonce on inline scripts in Blade. Laravel keeps its own `/up` and its own session settings.

A prompt for your coding agent. Copy it as it stands:

```text
You are a coding agent adding HELMET to a Laravel app with Blade views at Wayne State University. HELMET is the baseline runtime of WELD, the Wayne State application stack; its Laravel adapter only wires the core, so Laravel and raw PHP send the same headers.

Read first:
- https://helmet.apps.wayne.edu/llms.txt, then the README's Laravel section: Install the adapter, Publish the config, Trust the proxy, Environment variables and The nonce in Blade.
- This app's composer.json, bootstrap/app.php, config/session.php, its layouts and every Blade view with an inline script.
- ADVISOR, the stack's MCP server, if it is connected: read_project_docs for helmet, and list_stack_rules with permutation laravel-blade. If it is not connected, say so and work from the pages.

Task:
1. Install with `composer require waynestate/helmet`. Package discovery registers the provider; add nothing to bootstrap/providers.php.
2. Publish the config with `php artisan vendor:publish --tag=helmet-config` and make any CSP change there, as a PHP array.
3. Set HELMET_PRESET=citadel on Citadel, or HELMET_PROXIES to the one proxy address elsewhere, in .env.example (never in .env).
4. Keep health: '/up' in withRouting(). Give every inline script nonce set to Vite::cspNonce(); @vite needs nothing.
5. Leave secure unset in config/session.php: HELMET marks the session cookie Secure on HTTPS requests (HELMET_SESSION_SECURE=auto). Set http_only and same_site there.
6. Show me each file you would change before you write it.

Constraints:
- Do not add your own trustProxies call unless I ask; HELMET copies its proxy list to Laravel when the app has none.
- Never loosen the CSP to make a page work: no unsafe-eval, and no unsafe-inline for scripts.
- The request-forgery guard is opt-in. Leave HELMET_CSRF_ENABLED off unless I ask.
- Ask me before you guess, and before you touch anything that deploys.

Output: the changes as a diff per file, the environment variables in a table, then your questions.
```

### HELMET in a Laravel app with Inertia and Vue

The Laravel setup, then a search for what the CSP will break: scripts in Inertia's Head, a second package that makes nonces, and HTML cached across requests.

A prompt for your coding agent. Copy it as it stands:

```text
You are a coding agent adding HELMET to a Laravel app that renders its pages with Inertia and Vue at Wayne State University. HELMET is the baseline runtime of WELD, the Wayne State application stack.

Read first:
- https://helmet.apps.wayne.edu/llms.txt, then the README's Laravel section, especially Vite and Inertia.
- This app's composer.json, package.json, vite.config, bootstrap/app.php, the root Blade layout, and every Vue page that uses Inertia's Head.
- ADVISOR, the stack's MCP server, if it is connected: read_project_docs for helmet, and list_stack_rules with permutation laravel-inertia-vue. If it is not connected, say so and work from the pages.

Task:
1. Install with `composer require waynestate/helmet`, publish the config with `php artisan vendor:publish --tag=helmet-config`, and set HELMET_PRESET or HELMET_PROXIES as for any Laravel app.
2. Find every script that will break under the CSP: inline scripts without a nonce, scripts placed through Inertia's Head, anything that needs eval. Move each into the layout or into the bundle.
3. Check that no other package calls Vite::useCspNonce(); if one does, tell me which.
4. Check for any layer that caches HTML across requests, and tell me where it is.
5. Show me each file you would change before you write it.

Constraints:
- Never loosen the CSP to make a page work: no unsafe-eval, no unsafe-inline for scripts, and no unsafe-inline in style-src (a nonce makes the browser ignore it).
- The Vite dev server is allowed only in local, and only while it runs. Do not add its origin by hand anywhere else.
- Ask me before you guess, and before you touch anything that deploys.

Output: what breaks today and the fix for each, the changes as a diff per file, then your questions.
```

### HELMET in a PSR-15 middleware pipeline

Adds `HealthCheck` and `SecurityHeadersMiddleware` to your pipeline. Your handlers read the nonce from the `helmet.csp_nonce` attribute.

A prompt for your coding agent. Copy it as it stands:

```text
You are a coding agent adding HELMET to a PHP app built on a PSR-15 middleware pipeline at Wayne State University. HELMET is the baseline runtime of WELD, the Wayne State application stack.

Read first:
- https://helmet.apps.wayne.edu/llms.txt, then the README's PSR-15 middleware section and The headers.
- This app's composer.json, where it builds its middleware pipeline, and the handlers that render HTML.
- ADVISOR, the stack's MCP server, if it is connected: read_project_docs for helmet, and list_stack_rules with permutation raw-php. If it is not connected, say so and work from the pages.

Task:
1. Install with `composer require waynestate/helmet`.
2. Build TrustedProxies from the citadel preset on Citadel (or from the one proxy address elsewhere), and add HealthCheck for /up, then SecurityHeadersMiddleware, to the pipeline as the README shows.
3. Read the nonce in handlers from the helmet.csp_nonce request attribute and put it on every inline script tag.
4. Show me each file you would change before you write it.

Constraints:
- Keep the default rethrow, so the framework's error handler still runs, unless I ask for the middleware's own 500.
- The request-forgery guard is opt-in. Do not mount RequestForgeryGuard unless I ask.
- Never loosen the CSP to make a page work: no unsafe-eval, and no unsafe-inline for scripts.
- Ask me before you guess, and before you touch anything that deploys.

Output: the changes as a diff per file, then how to check the headers locally, then your questions.
```

The prompts are plain text in the page, so an agent that reads [this page as Markdown](https://helmet.apps.wayne.edu/index.md) or [llms.txt](https://helmet.apps.wayne.edu/llms.txt) gets all five without the buttons. Nobody runs the ball without a helmet.

Already wearing HELMET? Load its [ADVISOR module](https://helmet.apps.wayne.edu/docs/guides/advisor.html) and your agent gets two read-only calls from the booth: `helmet_headers` says why each header and CSP directive is there, and `helmet_php_support` says how long your PHP floor has left. HELMET reports; PROCTOR decides.

## The film room

What HELMET writes down while the game is on, so you can watch the tape afterwards.

1. ### Logs, one line each
   ```
   {"message":"login failed",
    "context":{"user":"student42",
     "password":"***"},
    "level_name":"WARNING",
    "channel":"app"}
   ```
   Monolog JSON, one event per line, each with a request ID. Passwords, tokens and session IDs come out as `***`. If the log file can't be written, HELMET writes to stderr and the request carries on.
2. ### CSP reports, three fields
   ```
   CSP violation:
    directive=script-src-elem
    blocked_host=evil.example.com
    document_path=/courses/12
   ```
   Point `csp_report_uri` at `Route::cspReport()` in Laravel, `helmet_csp_report()` in raw PHP or `CspReportMiddleware` in PSR-15, and every play the policy blocks becomes one log line: the directive, the host it came from, the page's path. Never the report body, never the query string, at most 16 KiB and 20 reports a POST.
3. ### Ready, or benched
   ```
   GET /ready
   {"status":"not ready",
    "checks":{
     "headers":{"status":"pass"},
     "database":{"status":"fail"}}}
   ```
   `/up` says the player is breathing; `/ready` says he can go in. Your checks join HELMET's own, a failure answers `503` so the platform benches this instance instead of restarting it, and the body never names a host, a DSN or an exception.
4. ### Version warnings
   ```
   Laravel 11 is end of life and
   no longer receives security
   updates. Upgrade to a
   supported version.
   ```
   Point `HELMET_POLICY_PATH` at CREED's `policy.json` and the ribbon warns about a PHP or Laravel version in its security-only phase or past end of life. An active or unknown version gets no warning, and a missing file never breaks the page.
5. ### Metrics, off by default
   ```
   # TYPE helmet_info gauge
   helmet_info{php_version="8.5.12",
    helmet_version="1.4.1"} 1
   helmet_php_eol_timestamp_seconds{
    php_minor="8.5"} 1893369600
   helmet_http_request_duration_seconds_count{
    route="docs",method="GET",status="2xx"} 412
   ```
   A Prometheus endpoint you turn on with `HELMET_METRICS_ENABLED`: versions and PHP end of support, and, once you name a store, requests by route group and CSP violations. It needs a bearer token or an IP allow list; with neither, it answers `404`. The Grafana dashboard is ready for the day something scrapes it.
6. ### The ribbon
   In local, dev, testing and staging, Laravel apps get `<div class="helmet-ribbon">` right after `<body>`, so nobody mistakes the scrimmage for the game. It never shows in production or on JSON responses. No Aftertaste.

## Coach's rules for Vite and Inertia

The CSP stays honest only if the bundle plays along.

1. **Nonce every inline script.** There is no `'unsafe-inline'` for scripts; `@vite` tags already carry the nonce.
2. **No `'unsafe-eval'`.** If your bundle needs `eval`, fix the bundle. Vue's runtime template compiler is the usual suspect: let the Vite plugin precompile your templates.
3. **No scripts in Inertia's `<Head>`.** They render after load without the nonce, and the browser blocks them. Put scripts in the layout.
4. **One nonce per request, from one package.** A second `Vite::useCspNonce()` splits the header from the tags; HELMET logs a warning when it sees one.
5. **No shared caching of nonced HTML.** A cached page carries yesterday's nonce. Repetition is a fine Helmet song and a terrible nonce.

On film Every pipeline builds a small Vue app and plays it in Chromium under these rules, once from raw PHP and once through Laravel's `@vite`: it mounts, its styles and lazy chunks load, and a page that skips the nonce swap or reaches for the template compiler gets flagged.

## Practice squad

Still on HELMET's backlog. They suit up when they're ready. Called up this season: the readiness check on `/ready`, Gitleaks in CI, an opt-in Cross-Origin-Embedder-Policy and CSP report endpoints for raw PHP and PSR-15.

- A strict `style-src-attr` by default, once WayneUI's recipes stop writing inline styles (`style_src_attr` already reports or blocks them)
- Traded to SESAME: `Clear-Site-Data` on logout, since SESAME owns sign-out

Wayne State app stack · 0.1 season

## WELD depth chart

HELMET plays on the line for every app in the stack. Here's who lines up beside it, and what each one does.

### On the field

What runs inside every app

- [WayneUI](https://wayneui.apps.wayne.edu/) Wayne State's design system, for static HTML, raw PHP, Blade and Vue.
- [SESAME](https://sesame.apps.wayne.edu/) Sign-in through CAS, Entra ID, Drawbridge or bearer tokens. One setting picks the driver.
- HELMET you are here Headers, the session, the proxy check, /up and logs.
- [WELD](https://weld.apps.wayne.edu/) A Laravel app with Inertia and Vue, with every part already installed.

### Coaches and officials

What keeps the code honest

- [CREED](https://creed.apps.wayne.edu/) The written standards, and the policy.json HELMET reads.
- [PROCTOR](https://proctor.apps.wayne.edu/) Checks your composer.json and lock file against CREED.
- [Pinstripe](https://pinstripe.apps.wayne.edu/) Shared presets for Pint, PHPStan, Rector, ESLint and Prettier.
- [Preflight](https://preflight.apps.wayne.edu/) GitLab CI/CD components that run the checks on every push.
- [ADVISOR](https://advisor.apps.wayne.edu/) The voice in your headset: an MCP server that answers from CREED's policy file.

### Sideline and front office

Starters, deploys, local runs, sign-in and upgrades

- [Sourdough](https://sourdough.apps.wayne.edu/) Starts a new app in any of the five formations, from raw PHP to Inertia and Vue.
- [Squire](https://squire.apps.wayne.edu/) The deploy kit for Citadel: build.sh, a release script and local runs on the same images.
- [Parity](https://parity.apps.wayne.edu/) The scout team: runs Citadel's own plays on your computer.
- [PEREGRINE](https://peregrine.apps.wayne.edu/) Plain Markdown in, branded, accessible PDF out. Sets the type; the headers are ours.
- [Drawbridge](https://drawbridge.apps.wayne.edu/) Signs people in through Entra ID before they reach a Citadel app.
- [Booster](https://booster.apps.wayne.edu/) Upgrades PHP 7 to 8 and Laravel one version at a time.
- [Rollcall](https://rollcall.apps.wayne.edu/) Every app answers “present”, with its PHP version.
