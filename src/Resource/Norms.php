<?php

declare(strict_types=1);

namespace Klaracase\Resource;

use DateTimeInterface;
use Klaracase\Exception\KlaracaseException;
use Klaracase\Http\Path;
use Klaracase\Http\Request;
use Klaracase\RequestOptions;
use Klaracase\Response\Norm;

/**
 * Federal, EU and interstate treaty (Staatsvertrag) norms.
 */
final class Norms extends AbstractResource
{
    /**
     * Read the consolidated text of one German federal, EU or interstate treaty (Staatsvertrag) norm. Costs 0 credits within the daily statute allowance.
     *
     * Interstate treaty answers include a `treaty` disclosure block. A named edition whose in-force period disagrees
     * with `$asOf` throws `ValidationException` with code `edition_not_in_force` (HTTP 422, non-retryable).
     * A treaty `not_found` (HTTP 404) may set `$detailCode` to `edition_unknown`, `treaty_copy_unavailable`, or
     * `treaty_version_not_held`.
     *
     * @param string $reference For example `§ 535 BGB`, `Art. 6 DSGVO`, or `§ 4 GlüStV 2021`, at most 120 characters.
     * @param string|null $jurisdiction DE or EU. Read only when the abbreviation is ambiguous.
     * @param DateTimeInterface|string|null $asOf Optional historical date (YYYY-MM-DD): the text held that day, not the current text.
     * @param RequestOptions|null $options Timeout, retries, extra headers and query for this call.
     *
     * @throws KlaracaseException On an API error or when no answer arrives.
     */
    public function get(
        string $reference,
        ?string $jurisdiction = null,
        DateTimeInterface|string|null $asOf = null,
        ?RequestOptions $options = null,
    ): Norm {
        $response = $this->call(new Request('GET', '/norms/' . Path::segment($reference), [
            'jurisdiction' => $jurisdiction,
            'as_of' => Params::date($asOf, 'asOf'),
        ]), $options);

        return Norm::fromArray($response->body, $response->meta);
    }
}
