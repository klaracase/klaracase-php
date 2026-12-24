<?php

declare(strict_types=1);

namespace Klaracase\Resource;

use Klaracase\Enum\Branch;
use Klaracase\Enum\FacetField;
use Klaracase\Exception\KlaracaseException;
use Klaracase\Exception\ValidationException;
use Klaracase\Http\Path;
use Klaracase\Http\Request;
use Klaracase\RequestOptions;
use Klaracase\Response\CorpusCoverage;
use Klaracase\Response\CorpusFacets;

/**
 * What the corpus holds. Both calls are free.
 */
final class Corpus extends AbstractResource
{
    /**
     * Coverage per branch and per court, or indexed filter values when `$facetField` is given.
     *
     * @param Branch|string|null $branch Scope the report to one court branch: ordentlich, verwaltung, sozial, arbeit, finanz, verfassung, patent (Bundespatentgericht and EPO Boards of Appeal) or unbekannt. A branch is a court jurisdiction, not a legal subject area.
     * @param int<1, 100>|null $top Cap on the per-court rows, busiest first. The server default is 20. The branch rollup is never capped.
     * @param FacetField|string|null $facetField Optional: return indexed filter values for one field instead of coverage totals (`court_name`, `court_branch`, `document_type`, `jurisdiction`, `law_type`, `issuer`, `guidance_kind`, `subject_area`, or `cited_norms`). `cited_norms` requires `$facetNorm`.
     * @param string|null $facetType Optional artifact scope for `$facetField`: `decision` or `law`.
     * @param string|null $facetNorm Required when `$facetField` is `cited_norms`: norm family to list, at most 120 characters, for example `§ 543 BGB`.
     * @param string|null $facetPrefix Optional case-insensitive prefix filter for `$facetField`, at most 120 characters. Trailing space counts (for example `"AG "`) and is preserved verbatim.
     * @param RequestOptions|null $options Timeout, retries, extra headers and query for this call.
     *
     * @throws ValidationException With code `client_validation`, before any request, when `$facetField` is `cited_norms` without `$facetNorm`, or `$facetNorm`/`$facetPrefix` exceeds 120 characters.
     * @throws KlaracaseException On an API error or when no answer arrives.
     */
    public function coverage(
        Branch|string|null $branch = null,
        ?int $top = null,
        FacetField|string|null $facetField = null,
        ?string $facetType = null,
        ?string $facetNorm = null,
        ?string $facetPrefix = null,
        ?RequestOptions $options = null,
    ): CorpusCoverage {
        $field = Params::enum($facetField);
        if ($field === FacetField::CitedNorms->value && ($facetNorm === null || trim($facetNorm) === '')) {
            throw ValidationException::client('`facetNorm` is required when `facetField` is `cited_norms`.');
        }
        Params::maxLength($facetNorm, 120, 'facetNorm');
        Params::maxLength($facetPrefix, 120, 'facetPrefix');

        $response = $this->call(new Request('GET', '/corpus/coverage', [
            'branch' => Params::enum($branch),
            'top' => $top,
            'facet_field' => $field,
            'facet_type' => $facetType,
            'facet_norm' => $facetNorm,
            'facet_prefix' => $facetPrefix,
        ]), $options);

        return CorpusCoverage::fromArray($response->body, $response->meta);
    }

    /**
     * Values of one facet with counts.
     *
     * @param FacetField|string $field court_name, court_branch, document_type, jurisdiction, law_type, cited_norms, issuer, guidance_kind or subject_area.
     * @param string|null $type decision or law. Ignored for `cited_norms`.
     * @param string|null $norm Required for `cited_norms`: the norm whose family to list, for example `§ 543 BGB`.
     * @param string|null $prefix Case-insensitive prefix filter on the facet value. A trailing space counts.
     * @param RequestOptions|null $options Timeout, retries, extra headers and query for this call.
     *
     * @throws KlaracaseException On an API error or when no answer arrives.
     */
    public function facets(FacetField|string $field, ?string $type = null, ?string $norm = null, ?string $prefix = null, ?RequestOptions $options = null): CorpusFacets
    {
        $response = $this->call(new Request('GET', '/corpus/facets/' . Path::segment((string) Params::enum($field)), [
            'type' => $type,
            'norm' => $norm,
            'prefix' => $prefix,
        ]), $options);

        return CorpusFacets::fromArray($response->body, $response->meta);
    }
}
