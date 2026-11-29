<?php

declare(strict_types=1);

namespace Waynestate\Helmet\Laravel;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use Waynestate\Helmet\Ribbon\Ribbon;

/**
 * Laravel middleware that injects the HELMET environment ribbon into HTML
 * responses.
 *
 * The ribbon is a small visual indicator that shows which environment an app
 * is running in, so a developer or operator can see at a glance that they are
 * not looking at production. It is only injected:
 *
 *  - when config('helmet.ribbon') is true,
 *  - when the response Content-Type is HTML,
 *  - when the environment is one of the non-production environments in
 *    Ribbon::ENVIRONMENTS (local, development, dev, testing, test, staging,
 *    stage, qa, uat, preprod, pre-prod, sandbox, in any case). It is never injected for production, prod, live, an
 *    empty environment or one it does not know, unless config('helmet.env_ribbon')
 *    forces the ribbon on (true) or off (false); null (the default) keeps the
 *    environment-name decision. When a label is set in
 *    config('helmet.env_ribbon_label'), the ribbon shows it instead of the
 *    environment name while the data-environment attribute keeps the real
 *    name.
 *
 * The ribbon HTML is inserted right after the opening <body ...> tag. If the
 * content has no <body> tag, it is left unchanged. A ribbon error must never
 * break the page, so any failure is swallowed and the response is returned
 * as-is.
 */
final class InjectRibbon
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            $this->maybeInjectRibbon($response);
        } catch (Throwable) {
            // A ribbon error must not break the page.
        }

        return $response;
    }

    private function maybeInjectRibbon(Response $response): void
    {
        if (!(bool) config('helmet.ribbon')) {
            return;
        }

        $forced = $this->forced();
        if (!$this->shouldShowForEnvironment($forced)) {
            return;
        }

        if (!$this->isHtml($response)) {
            return;
        }

        $content = $response->getContent();
        if (!is_string($content) || $content === '') {
            return;
        }

        $ribbon = new Ribbon(
            environment: (string) app()->environment(),
            enabled: true,
            policyPath: $this->policyPath(),
            components: $this->components(),
            forced: $forced,
            label: $this->label(),
        );
        $ribbonHtml = $ribbon->html();
        if ($ribbonHtml === '') {
            return;
        }

        $modified = preg_replace_callback(
            '/<body[^>]*>/i',
            static function (array $matches) use ($ribbonHtml): string {
                return $matches[0] . $ribbonHtml;
            },
            $content,
            1,
        );

        if (is_string($modified) && $modified !== $content) {
            // setContent() on a Laravel response overwrites the public
            // $original property with whatever we pass in (here a string),
            // and test helpers such as assertInertia() and assertViewHas()
            // read that property to find the view. Save it, swap the body,
            // put it back: the ribbon shows up, the view stays put.
            $original = null;
            if ($response instanceof \Illuminate\Http\Response) {
                $original = $response->original;
            }
            $response->setContent($modified);
            if ($response instanceof \Illuminate\Http\Response) {
                $response->original = $original;
            }
        }
    }

    /**
     * Whether the ribbon should be shown for the current environment,
     * honoring the forced state: forced on shows it for every environment,
     * forced off hides it for every environment, and no force (null) falls
     * back to the environment name. The list lives in
     * Ribbon::ENVIRONMENTS, so raw PHP and Laravel agree.
     */
    private function shouldShowForEnvironment(?bool $forced): bool
    {
        return Ribbon::forcedShows($forced, (string) app()->environment());
    }

    /**
     * The forced ribbon state from config('helmet.env_ribbon'): true forces
     * the ribbon on, false forces it off, null lets the environment name
     * decide.
     */
    private function forced(): ?bool
    {
        $forced = config('helmet.env_ribbon');

        return is_bool($forced) ? $forced : null;
    }

    /**
     * The configured ribbon label, or null for the environment name.
     */
    private function label(): ?string
    {
        $label = config('helmet.env_ribbon_label');

        return is_string($label) && $label !== '' ? $label : null;
    }

    /**
     * The configured policy file path, or null for no version warnings.
     */
    private function policyPath(): ?string
    {
        $path = config('helmet.policy_path');

        return is_string($path) && $path !== '' ? $path : null;
    }

    /**
     * The [component, version] pairs the ribbon checks against the policy:
     * the running PHP version and the Laravel framework's major version.
     *
     * @return list<array{0: string, 1: string}>
     */
    private function components(): array
    {
        return [
            ['php', PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION],
            ['laravel', explode('.', (string) app()->version(), 2)[0]],
        ];
    }

    /**
     * Whether the response Content-Type is HTML.
     */
    private function isHtml(Response $response): bool
    {
        $contentType = $response->headers->get('Content-Type');
        if (!is_string($contentType) || $contentType === '') {
            return false;
        }

        $mime = strtolower(trim(explode(';', $contentType)[0]));

        return $mime === 'text/html' || $mime === 'application/xhtml+xml';
    }
}
