<?php

declare(strict_types=1);

namespace Waynestate\Helmet\Ribbon;

use DateTimeImmutable;
use DateTimeInterface;
use Waynestate\Helmet\Policy\JsonFilePolicySource;
use Waynestate\Helmet\Policy\PolicyReadException;
use Waynestate\Helmet\Policy\VersionWarning;

/**
 * An environment ribbon: a small visual indicator that shows which
 * environment an app is running in (for example "STAGING" or "DEVELOPMENT").
 *
 * The ribbon is meant to be injected near the top of the page so that a
 * developer or operator can see at a glance that they are not looking at
 * production. By default it shows only for the non-production environments
 * in ENVIRONMENTS (matched without regard to case or surrounding space),
 * and only when enabled. Production, prod, live, an empty name and any name
 * it does not know are all treated as production and get no ribbon, so a
 * typo in an environment name hides the ribbon instead of showing it on a
 * live site; a forced state (see force()) overrides that decision in either
 * direction. Raw PHP (helmet_ribbon()) and Laravel (InjectRibbon) share this
 * one list.
 *
 * The environment name is escaped to prevent XSS.
 *
 * The ribbon can be forced on or off regardless of the environment name
 * (for example from the HELMET_ENV_RIBBON setting, parsed with force()), and
 * its visible text can be replaced by a label while the data-environment
 * attribute keeps the real name.
 *
 * When a policy file is configured, the ribbon also shows a warning line for
 * each component version that is in its security-only phase or end of life,
 * from CREED's policy.json. The warning is produced by VersionWarning; the
 * date is injected so the result is testable. A missing, unreadable or
 * invalid policy file produces no warning and never breaks the page.
 */
final class Ribbon
{
    /**
     * The environments the ribbon is shown for, in lower case. Any other
     * name (production, prod, live, empty, or unknown) never gets the
     * ribbon: when in doubt, it is production.
     *
     * @var list<string>
     */
    public const ENVIRONMENTS = ['local', 'development', 'dev', 'testing', 'test', 'staging', 'stage', 'qa', 'uat', 'preprod', 'pre-prod', 'sandbox'];

    private readonly ?VersionWarning $versionWarning;

    /**
     * @param string $environment The environment name (for example "STAGING").
     * @param bool $enabled Whether the ribbon should be shown.
     * @param string|null $policyPath The path to a CREED policy.json, or null
     *        for no version warnings. When null or empty, no file is read.
     * @param list<array{0: string, 1: string}> $components The [component,
     *        version] pairs to check against the policy (for example
     *        ['php', '8.3']). Ignored when no policy path is set.
     * @param DateTimeInterface|null $now The date to evaluate the policy
     *        against. Defaults to the current date; inject a fixed date in
     *        tests.
     * @param bool|null $forced Force the ribbon on (true) or off (false)
     *        regardless of the environment name; null (the default) lets the
     *        name decide. Build it from a setting value with force().
     * @param string|null $label Text the ribbon shows instead of the
     *        environment name; null (the default) keeps the name. The
     *        data-environment attribute always carries the real name.
     */
    public function __construct(
        private readonly string $environment,
        private readonly bool $enabled = true,
        ?string $policyPath = null,
        private readonly array $components = [],
        ?DateTimeInterface $now = null,
        private readonly ?bool $forced = null,
        private readonly ?string $label = null,
    ) {
        $this->versionWarning = $this->buildVersionWarning($policyPath, $now);
    }

    /**
     * Whether the ribbon should be shown: it is enabled, and either forced
     * on, or not forced off and the environment is one of ENVIRONMENTS.
     */
    public function shouldShow(): bool
    {
        if (!$this->enabled) {
            return false;
        }

        return self::forcedShows($this->forced, $this->environment);
    }

    /**
     * Parse a forced-ribbon value, such as the HELMET_ENV_RIBBON environment
     * variable, into the tri-state the ribbon understands.
     *
     * A boolean is taken as-is. A string is matched without regard to case or
     * surrounding space: "1", "true", "on" and "yes" force the ribbon on;
     * "0", "false", "off" and "no" force it off. Anything else (an empty
     * string, a typo, a number that is not 1 or 0, null or a non-scalar) is
     * treated as unset, which returns null and keeps the environment-name
     * decision, so a bad value cannot hide or force the ribbon.
     */
    public static function force(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (!is_scalar($value)) {
            return null;
        }

        return match (strtolower(trim((string) $value))) {
            '1', 'true', 'on', 'yes' => true,
            '0', 'false', 'off', 'no' => false,
            default => null,
        };
    }

    /**
     * Whether the ribbon shows for an environment when a forced state is in
     * play: forced on shows it for every environment, forced off hides it
     * for every environment, and no force (null) falls back to the
     * environment name (showsFor()). The caller still applies the master
     * switch itself.
     */
    public static function forcedShows(?bool $forced, string $environment): bool
    {
        if ($forced === true) {
            return true;
        }

        if ($forced === false) {
            return false;
        }

        return self::showsFor($environment);
    }

    /**
     * Whether an environment name is one the ribbon is shown for. The match
     * ignores case and surrounding space ("STAGING" and " staging " both
     * count); anything else is treated as production.
     */
    public static function showsFor(string $environment): bool
    {
        return in_array(strtolower(trim($environment)), self::ENVIRONMENTS, true);
    }

    /**
     * The environment name.
     */
    public function environment(): string
    {
        return $this->environment;
    }

    /**
     * The HTML for the ribbon, or an empty string if it should not be shown.
     *
     * The visible text is the label when one is set, else the environment
     * name; the data-environment attribute always carries the environment
     * name. The name, the label and any warning messages are escaped to
     * prevent XSS.
     */
    public function html(): string
    {
        if (!$this->shouldShow()) {
            return '';
        }

        $name = htmlspecialchars($this->environment, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $label = htmlspecialchars($this->label ?? $this->environment, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = '<div class="helmet-ribbon" data-environment="' . $name . '">' . $label;

        foreach ($this->warnings() as $warning) {
            $escaped = htmlspecialchars($warning, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $html .= '<div class="helmet-ribbon-warning">' . $escaped . '</div>';
        }

        return $html . '</div>';
    }

    /**
     * The warning messages for the configured components, or an empty list.
     *
     * @return list<string>
     */
    private function warnings(): array
    {
        if ($this->versionWarning === null) {
            return [];
        }

        $warnings = [];
        foreach ($this->components as [$component, $version]) {
            $warning = $this->versionWarning->warning($component, $version);
            if ($warning !== null) {
                $warnings[] = $warning;
            }
        }

        return $warnings;
    }

    /**
     * Build a VersionWarning from the policy path, or null when no policy is
     * configured or the policy file cannot be read.
     *
     * A missing, unreadable or invalid policy file must never break the page,
     * so PolicyReadException is caught and treated as "no warning". When no
     * policy path is set, no file is read at all.
     */
    private function buildVersionWarning(?string $policyPath, ?DateTimeInterface $now): ?VersionWarning
    {
        if ($policyPath === null || $policyPath === '') {
            return null;
        }

        try {
            $source = new JsonFilePolicySource($policyPath);
        } catch (PolicyReadException) {
            return null;
        }

        return new VersionWarning($source, $now ?? new DateTimeImmutable('now'));
    }
}
