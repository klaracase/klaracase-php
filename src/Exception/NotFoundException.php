<?php

declare(strict_types=1);

namespace Klaracase\Exception;

use Throwable;

/**
 * HTTP 404. Read `$errorCode` for the reason: `not_found`, `statute_superseded` (see `$successor`),
 * `section_not_in_current_text`, and so on.
 *
 * On norm lookups (`GET /norms/{reference}`), a `not_found` problem may carry `$detailCode` (`detail_code`):
 * `statute_unknown`, `section_unknown`, `state_law_out_of_scope`, `edition_unknown`, `treaty_copy_unavailable`,
 * or `treaty_version_not_held`.
 */
final class NotFoundException extends KlaracaseException
{
    public const DETAIL_STATUTE_UNKNOWN = 'statute_unknown';

    public const DETAIL_SECTION_UNKNOWN = 'section_unknown';

    public const DETAIL_STATE_LAW_OUT_OF_SCOPE = 'state_law_out_of_scope';

    public const DETAIL_EDITION_UNKNOWN = 'edition_unknown';

    public const DETAIL_TREATY_COPY_UNAVAILABLE = 'treaty_copy_unavailable';

    public const DETAIL_TREATY_VERSION_NOT_HELD = 'treaty_version_not_held';

    /** Optional machine-readable sub-reason from the `detail_code` member (for example on norm/treaty `not_found`). */
    public readonly ?string $detailCode;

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

        $detailCode = $extra['detail_code'] ?? null;
        $this->detailCode = is_string($detailCode) ? $detailCode : null;
    }
}
