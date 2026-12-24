<?php

declare(strict_types=1);

namespace Klaracase\Exception;

use Throwable;

/**
 * HTTP 403: the token lacks an ability, lost its organization, two-factor sign-in is required,
 * or the outer feature module is disabled or unavailable (`feature_disabled_by_organization`,
 * `plan_required`, `reseller_tenant_forbidden`). Never retried.
 */
final class ForbiddenException extends KlaracaseException
{
    public const CODE_FEATURE_DISABLED_BY_ORGANIZATION = 'feature_disabled_by_organization';

    public const CODE_PLAN_REQUIRED = 'plan_required';

    public const CODE_RESELLER_TENANT_FORBIDDEN = 'reseller_tenant_forbidden';

    /** The ability the endpoint needs, when the problem names one (`token_ability_missing`). */
    public readonly ?string $requiredAbility;

    /** The outer feature module slug refused by the server (`feature_module`), when present. */
    public readonly ?string $featureModule;

    /**
     * @param array<string, mixed> $extra
     * @param array<string, list<string>> $headers
     * @param array<string, mixed> $body
     */
    public function __construct(
        string $message,
        ?int $status = null,
        ?string $type = null,
        ?string $title = null,
        ?string $detail = null,
        ?string $errorCode = null,
        ?string $apiRelease = null,
        array $extra = [],
        ?Throwable $previous = null,
        array $headers = [],
        array $body = [],
    ) {
        parent::__construct($message, $status, $type, $title, $detail, $errorCode, $apiRelease, $extra, $previous, $headers, $body);

        $ability = $extra['required_ability'] ?? null;
        $this->requiredAbility = is_string($ability) ? $ability : null;

        $module = $extra['feature_module'] ?? null;
        $this->featureModule = is_string($module) ? $module : null;
    }
}
