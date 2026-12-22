<?php

declare(strict_types=1);

namespace Klaracase\Resource;

use DateTimeInterface;
use Klaracase\Exception\KlaracaseException;
use Klaracase\Exception\ValidationException;
use Klaracase\Http\Path;
use Klaracase\Http\Request;
use Klaracase\RequestOptions;
use Klaracase\Response\TatbestandskatalogEntryResult;
use Klaracase\Response\TatbestandskatalogSearchResult;

/**
 * Reference tables and value catalogues (such as the KBA Bundeseinheitlicher Tatbestandskatalog).
 */
final class ReferenceValues extends AbstractResource
{
    /**
     * Search the KBA Bundeseinheitlicher Tatbestandskatalog (BT-KAT-OWI). Free (0 credits).
     *
     * Provide `$tbnr`, `$query`, or both.
     *
     * @param string|null $tbnr Optional 6-digit Tatbestandsnummer (TBNR), for example `141712`. Required when `$query` is omitted.
     * @param string|null $query Optional German keyword or norm search (2 to 200 characters), for example `Rotlicht` or `§ 23 StVO`. Required when `$tbnr` is omitted.
     * @param DateTimeInterface|string|null $asOf Optional date `YYYY-MM-DD` (not in the future): return entries valid on that date instead of today.
     * @param int<1, 25>|null $limit Optional maximum entries to return (1 to 25, default 10).
     * @param RequestOptions|null $options Timeout, retries, extra headers and query for this call.
     *
     * @throws ValidationException With code `client_validation`, before any request, when neither `$tbnr` nor `$query` is given or `$asOf` is malformed.
     * @throws KlaracaseException On an API error or when no answer arrives.
     */
    public function searchTatbestandskatalog(
        ?string $tbnr = null,
        ?string $query = null,
        DateTimeInterface|string|null $asOf = null,
        ?int $limit = null,
        ?RequestOptions $options = null,
    ): TatbestandskatalogSearchResult {
        if ($tbnr === null && $query === null) {
            throw ValidationException::client('Send `tbnr` or `query` (or both).');
        }

        $response = $this->call(new Request('GET', '/reference-values/tatbestandskatalog', [
            'tbnr' => $tbnr,
            'query' => $query,
            'as_of' => Params::date($asOf, 'asOf'),
            'limit' => $limit,
        ]), $options);

        return TatbestandskatalogSearchResult::fromArray($response->body, $response->meta);
    }

    /**
     * Read one entry from the KBA Bundeseinheitlicher Tatbestandskatalog (BT-KAT-OWI) by its 6-digit TBNR. Free (0 credits).
     *
     * @param string $tbnr 6-digit Tatbestandsnummer (TBNR), for example `137618`.
     * @param DateTimeInterface|string|null $asOf Optional date `YYYY-MM-DD` (not in the future): return the entry valid on that date instead of today.
     * @param RequestOptions|null $options Timeout, retries, extra headers and query for this call.
     *
     * @throws ValidationException With code `client_validation`, before any request, when `$asOf` is malformed.
     * @throws KlaracaseException On an API error or when no answer arrives.
     */
    public function getTatbestandskatalog(
        string $tbnr,
        DateTimeInterface|string|null $asOf = null,
        ?RequestOptions $options = null,
    ): TatbestandskatalogEntryResult {
        $response = $this->call(new Request('GET', '/reference-values/tatbestandskatalog/' . Path::segment($tbnr), [
            'as_of' => Params::date($asOf, 'asOf'),
        ]), $options);

        return TatbestandskatalogEntryResult::fromArray($response->body, $response->meta);
    }
}
