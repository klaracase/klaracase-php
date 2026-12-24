<?php

declare(strict_types=1);

namespace Klaracase\Resource;

use DateTimeInterface;
use Generator;
use Klaracase\Enum\Branch;
use Klaracase\Enum\DecisionSort;
use Klaracase\Enum\Direction;
use Klaracase\Enum\DocumentType;
use Klaracase\Enum\Mode;
use Klaracase\Enum\Section;
use Klaracase\Enum\Statute;
use Klaracase\Exception\KlaracaseException;
use Klaracase\Exception\ValidationException;
use Klaracase\Http\Path;
use Klaracase\Http\Request;
use Klaracase\RequestOptions;
use Klaracase\Response\CitationEdge;
use Klaracase\Response\Decision;
use Klaracase\Response\DecisionCitations;
use Klaracase\Response\DecisionHit;
use Klaracase\Response\DecisionSearchResult;

/**
 * Court decisions: search, read, citation graph.
 */
final class Decisions extends AbstractResource
{
    /** The server serves search pages 1 to 10. */
    public const MAX_SEARCH_PAGES = 10;

    /** The server serves citation pages 1 to 20. */
    public const MAX_CITATION_PAGES = 20;

    /** Maximum claims accepted by `passagesFor` on `get()`. */
    public const MAX_PASSAGES_FOR = 5;

    /**
     * Search court decisions. Costs 1 credit. German legal terms work best.
     *
     * @param non-empty-string $query 2 to 500 characters, German legal-concept phrasing. Longer input is rejected, not cut.
     * @param string|null $court Court name, for example `BGH`. The values are in `corpus->facets('court_name')`.
     * @param Branch|string|null $branch Court branch: ordentlich, verwaltung, sozial, arbeit, finanz, verfassung, patent (Bundespatentgericht and EPO Boards of Appeal) or unbekannt. It names the court jurisdiction, not the legal subject area.
     * @param DocumentType|string|null $documentType Urteil, Beschluss, Verfügung, Sonstige, Gerichtsbescheid or Schlussanträge.
     * @param string|null $citedNorm Decisions whose Normenkette cites this statute. One canonical token, for example `§ 906 BGB`; subdivisions nest.
     * @param list<Statute|string>|null $citedStatutes Any section of these statutes (up to 8 statutes), for example `[Statute::StGB, 'StPO']`.
     * @param DateTimeInterface|string|null $dateFrom Earliest decision date, inclusive, `YYYY-MM-DD`.
     * @param DateTimeInterface|string|null $dateTo Latest decision date, inclusive, `YYYY-MM-DD`, not earlier than `$dateFrom`.
     * @param Mode|string|null $mode keyword, semantic or hybrid. Hybrid is the server default.
     * @param int<1, 20>|null $limit Results per page. 20 is the default and the cap.
     * @param int<1, 10>|null $page 1-based page number, at most 10.
     * @param bool|null $bridge Whether the server may add curated legal-register terms to the query (the default is true).
     * @param string|null $spruchkoerper Chamber or senate filter (Spruchkörper), at most 120 characters, for example `VIII. Zivilsenat` or `2. Senat`.
     * @param string|null $area Legal subject area filter (Rechtsgebiet), at most 120 characters, for example `Mietrecht` or `Arbeitsrecht`.
     * @param DecisionSort|string|null $sort Result ordering: `relevance` (server default) or `most_cited`.
     * @param RequestOptions|null $options Timeout, retries, extra headers and query for this call.
     *
     * @throws ValidationException With code `client_validation`, before any request, for a malformed date, `$dateFrom` after `$dateTo`, or `$spruchkoerper`/`$area` exceeding 120 characters.
     * @throws KlaracaseException On an API error or when no answer arrives.
     */
    public function search(
        string $query,
        ?string $court = null,
        Branch|string|null $branch = null,
        DocumentType|string|null $documentType = null,
        ?string $citedNorm = null,
        ?array $citedStatutes = null,
        DateTimeInterface|string|null $dateFrom = null,
        DateTimeInterface|string|null $dateTo = null,
        Mode|string|null $mode = null,
        ?int $limit = null,
        ?int $page = null,
        ?bool $bridge = null,
        ?string $spruchkoerper = null,
        ?string $area = null,
        DecisionSort|string|null $sort = null,
        ?RequestOptions $options = null,
    ): DecisionSearchResult {
        $from = Params::date($dateFrom, 'dateFrom');
        $to = Params::date($dateTo, 'dateTo');
        Params::dateOrder($from, $to);
        Params::maxLength($spruchkoerper, 120, 'spruchkoerper');
        Params::maxLength($area, 120, 'area');

        $response = $this->call(new Request('GET', '/decisions/search', [
            'query' => $query,
            'court' => $court,
            'branch' => Params::enum($branch),
            'spruchkoerper' => $spruchkoerper,
            'area' => $area,
            'sort' => Params::enum($sort),
            'document_type' => Params::enum($documentType),
            'cited_norm' => $citedNorm,
            'cited_statutes' => Params::enums($citedStatutes),
            'date_from' => $from,
            'date_to' => $to,
            'mode' => Params::enum($mode),
            'limit' => $limit,
            'page' => $page,
            'bridge' => $bridge,
        ]), $options);

        return DecisionSearchResult::fromArray($response->body, $response->meta);
    }

    /**
     * Search and walk the pages, yielding one decision at a time.
     *
     * Paging the same query within a credit period costs no extra credits. A changed query, filter or mode is a
     * new charge. Check `credits` on each response. `$maxPages` is required as a guard against a runaway walk,
     * and is clamped to 10, the last page the server serves. The walk stops at once when a page comes back empty
     * or when the totals say no page follows. Stop reading the generator and no further page is fetched.
     *
     * @param non-empty-string $query 2 to 500 characters, German legal-concept phrasing.
     * @param int<1, max> $maxPages Most pages to fetch, at least 1. Values above 10 count as 10.
     * @param string|null $court Court name, for example `BGH`.
     * @param Branch|string|null $branch Court branch.
     * @param DocumentType|string|null $documentType Urteil, Beschluss, Verfügung, Sonstige, Gerichtsbescheid or Schlussanträge.
     * @param string|null $citedNorm One canonical statute token, for example `§ 906 BGB`.
     * @param list<Statute|string>|null $citedStatutes Any section of these statutes (up to 8 statutes).
     * @param DateTimeInterface|string|null $dateFrom Earliest decision date, `YYYY-MM-DD`.
     * @param DateTimeInterface|string|null $dateTo Latest decision date, `YYYY-MM-DD`.
     * @param Mode|string|null $mode keyword, semantic or hybrid.
     * @param int<1, 20>|null $limit Results per page.
     * @param bool|null $bridge Whether the server may add curated legal-register terms to the query.
     * @param string|null $spruchkoerper Chamber or senate filter (Spruchkörper), at most 120 characters.
     * @param string|null $area Legal subject area filter (Rechtsgebiet), at most 120 characters.
     * @param DecisionSort|string|null $sort Result ordering: `relevance` or `most_cited`.
     * @param RequestOptions|null $options Timeout, retries, extra headers and query for every page.
     * @return Generator<int, DecisionHit>
     *
     * @throws ValidationException With code `client_validation` when `$maxPages` is below 1, or for the checks of `search()`.
     * @throws KlaracaseException On an API error or when no answer arrives.
     */
    public function searchAll(
        string $query,
        int $maxPages,
        ?string $court = null,
        Branch|string|null $branch = null,
        DocumentType|string|null $documentType = null,
        ?string $citedNorm = null,
        ?array $citedStatutes = null,
        DateTimeInterface|string|null $dateFrom = null,
        DateTimeInterface|string|null $dateTo = null,
        Mode|string|null $mode = null,
        ?int $limit = null,
        ?bool $bridge = null,
        ?string $spruchkoerper = null,
        ?string $area = null,
        DecisionSort|string|null $sort = null,
        ?RequestOptions $options = null,
    ): Generator {
        $pages = min(self::requirePages($maxPages), self::MAX_SEARCH_PAGES);
        Params::dateOrder(Params::date($dateFrom, 'dateFrom'), Params::date($dateTo, 'dateTo'));
        Params::maxLength($spruchkoerper, 120, 'spruchkoerper');
        Params::maxLength($area, 120, 'area');

        return $this->searchPages($query, $pages, $court, $branch, $documentType, $citedNorm, $citedStatutes, $dateFrom, $dateTo, $mode, $limit, $bridge, $spruchkoerper, $area, $sort, $options);
    }

    /**
     * @param non-empty-string $query
     * @param int<1, 10> $pages
     * @param list<Statute|string>|null $citedStatutes
     * @param int<1, 20>|null $limit
     * @return Generator<int, DecisionHit>
     */
    private function searchPages(
        string $query,
        int $pages,
        ?string $court,
        Branch|string|null $branch,
        DocumentType|string|null $documentType,
        ?string $citedNorm,
        ?array $citedStatutes,
        DateTimeInterface|string|null $dateFrom,
        DateTimeInterface|string|null $dateTo,
        Mode|string|null $mode,
        ?int $limit,
        ?bool $bridge,
        ?string $spruchkoerper,
        ?string $area,
        DecisionSort|string|null $sort,
        ?RequestOptions $options,
    ): Generator {
        $index = 0;
        for ($page = 1; $page <= $pages; $page++) {
            $result = $this->search($query, $court, $branch, $documentType, $citedNorm, $citedStatutes, $dateFrom, $dateTo, $mode, $limit, $page, $bridge, $spruchkoerper, $area, $sort, $options);
            $hits = $result->results ?? [];
            foreach ($hits as $hit) {
                yield $index++ => $hit;
            }
            if ($hits === [] || ($result->total_available?->value !== null && ! $result->hasMore())) {
                return;
            }
        }
    }

    /**
     * Read one decision. Costs 2 credits.
     *
     * @param string $id A UUID, an Aktenzeichen, an ECLI, or an official reporter citation (`BVerfGE`, corroborated `BGHZ`/`BGHSt`/`BSGE`/`BAGE`/`BFHE`/`BVerwGE`/`BVerfGK`).
     * @param int<500, max>|null $maxChars Characters of text to return. The default is 40,000, the minimum 500.
     * @param int<1, max>|null $rnFrom First Randnummer to return. Whole chunks come back, so the served span is in `returned_range`.
     * @param int<1, max>|null $rnTo Last Randnummer to return, inclusive, not below `$rnFrom`.
     * @param Section|string|null $section One named section instead of the whole text: Tenor, Leitsatz, Tatbestand or Gründe. `available_sections` lists what a decision has.
     * @param string|null $court Disambiguates an Aktenzeichen: the court short form, for example `BGH`. Ignored for a UUID.
     * @param DateTimeInterface|string|null $date Disambiguates an Aktenzeichen: the decision date, `YYYY-MM-DD`.
     * @param list<string>|null $passagesFor Optional 1 to 5 claims (each 5 to 500 characters) to locate top verbatim passages locally inside this decision.
     * @param RequestOptions|null $options Timeout, retries, extra headers and query for this call.
     *
     * @throws ValidationException With code `client_validation`, before any request, for a malformed `$date`, `$rnFrom` above `$rnTo`, or invalid `$passagesFor`.
     * @throws KlaracaseException On an API error or when no answer arrives.
     */
    public function get(
        string $id,
        ?int $maxChars = null,
        ?int $rnFrom = null,
        ?int $rnTo = null,
        Section|string|null $section = null,
        ?string $court = null,
        DateTimeInterface|string|null $date = null,
        ?array $passagesFor = null,
        ?RequestOptions $options = null,
    ): Decision {
        Params::rnOrder($rnFrom, $rnTo);
        $passages = Params::passagesFor($passagesFor);

        $response = $this->call(new Request('GET', '/decisions/' . Path::segment($id), [
            'max_chars' => $maxChars,
            'rn_from' => $rnFrom,
            'rn_to' => $rnTo,
            'section' => Params::enum($section),
            'court' => $court,
            'date' => Params::date($date, 'date'),
            'passages_for' => $passages,
        ]), $options);

        return Decision::fromArray($response->body, $response->meta);
    }

    /**
     * Follow the citations of one decision. Costs 2 credits.
     *
     * @param string $id A UUID, an Aktenzeichen or an ECLI.
     * @param Direction|string|null $direction outgoing (decisions this one cites), incoming (decisions citing this one) or both (the server default).
     * @param int<1, 2>|null $depth 1 (the server default) for direct neighbours, 2 for neighbours of neighbours, a bounded sample.
     * @param string|null $court Disambiguates an Aktenzeichen: the court short form, for example `OLG Hamm`.
     * @param DateTimeInterface|string|null $date Disambiguates an Aktenzeichen: the decision date, `YYYY-MM-DD`.
     * @param int<1, 20>|null $page 1-based page over the neighbour lists, 25 decisions per direction, up to page 20. Depth 1 only.
     * @param RequestOptions|null $options Timeout, retries, extra headers and query for this call.
     *
     * @throws ValidationException With code `client_validation`, before any request, for a malformed `$date`.
     * @throws KlaracaseException On an API error or when no answer arrives.
     */
    public function citations(
        string $id,
        Direction|string|null $direction = null,
        ?int $depth = null,
        ?string $court = null,
        DateTimeInterface|string|null $date = null,
        ?int $page = null,
        ?RequestOptions $options = null,
    ): DecisionCitations {
        $response = $this->call(new Request('GET', '/decisions/' . Path::segment($id) . '/citations', [
            'direction' => Params::enum($direction),
            'depth' => $depth,
            'court' => $court,
            'date' => Params::date($date, 'date'),
            'page' => $page,
        ]), $options);

        return DecisionCitations::fromArray($response->body, $response->meta);
    }

    /**
     * Walk the citation pages of one decision (depth 1), yielding one edge at a time: the outgoing edges of a
     * page, then the incoming ones.
     *
     * Paging the same decision within a credit period costs no extra credits. A changed decision, direction or
     * filter is a new charge. Check `credits` on each response. `$maxPages` is required as a guard against a
     * runaway walk, and is clamped to 20, the last page the server serves. The walk stops when a page has no
     * edges or when `pagination` says no list has more.
     *
     * @param string $id A UUID, an Aktenzeichen or an ECLI.
     * @param int<1, max> $maxPages Most pages to fetch, at least 1. Values above 20 count as 20.
     * @param Direction|string|null $direction outgoing, incoming or both.
     * @param string|null $court Disambiguates an Aktenzeichen.
     * @param DateTimeInterface|string|null $date Disambiguates an Aktenzeichen, `YYYY-MM-DD`.
     * @param RequestOptions|null $options Timeout, retries, extra headers and query for every page.
     * @return Generator<int, CitationEdge>
     *
     * @throws ValidationException With code `client_validation` when `$maxPages` is below 1.
     * @throws KlaracaseException On an API error or when no answer arrives.
     */
    public function citationsAll(
        string $id,
        int $maxPages,
        Direction|string|null $direction = null,
        ?string $court = null,
        DateTimeInterface|string|null $date = null,
        ?RequestOptions $options = null,
    ): Generator {
        $pages = min(self::requirePages($maxPages), self::MAX_CITATION_PAGES);
        Params::date($date, 'date');

        return $this->citationPages($id, $pages, $direction, $court, $date, $options);
    }

    /**
     * @param int<1, 20> $pages
     * @return Generator<int, CitationEdge>
     */
    private function citationPages(
        string $id,
        int $pages,
        Direction|string|null $direction,
        ?string $court,
        DateTimeInterface|string|null $date,
        ?RequestOptions $options,
    ): Generator {
        $index = 0;
        for ($page = 1; $page <= $pages; $page++) {
            $result = $this->citations($id, $direction, 1, $court, $date, $page, $options);
            $edges = [...($result->references ?? []), ...($result->referenced_by ?? [])];
            foreach ($edges as $edge) {
                yield $index++ => $edge;
            }
            $pagination = $result->pagination;
            $more = $pagination !== null && ($pagination->has_more_references === true || $pagination->has_more_referenced_by === true);
            if ($edges === [] || ! $more) {
                return;
            }
        }
    }

    /**
     * @return int<1, max>
     */
    private static function requirePages(int $maxPages): int
    {
        if ($maxPages < 1) {
            throw ValidationException::client('`maxPages` must be 1 or more.');
        }

        return $maxPages;
    }
}
