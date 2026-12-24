<?php

declare(strict_types=1);

/**
 * The README quick start, written the way an application at PHPStan level max would write it.
 * It is never run. `composer analyse` checks that it type-checks, which proves the typed responses work for a
 * consumer: `$hit->court`, `$finding->verdictEnum()` and the generators need no cast and no `@var`.
 */

namespace Klaracase\Tests\Typing;

use Klaracase\Client;
use Klaracase\Enum\Branch;
use Klaracase\Enum\DecisionSort;
use Klaracase\Enum\FacetField;
use Klaracase\Enum\Statute;
use Klaracase\Enum\Verdict;
use Klaracase\Exception\ForbiddenException;
use Klaracase\Exception\InsufficientCreditsException;
use Klaracase\Exception\KlaracaseException;
use Klaracase\Exception\KlaracaseThrowable;
use Klaracase\Exception\NotFoundException;
use Klaracase\Exception\RateLimitException;
use Klaracase\Exception\TokenLimitReachedException;
use Klaracase\Exception\ValidationException;
use Klaracase\Klaracase;
use Klaracase\RequestOptions;
use Klaracase\Response\Finding;

/**
 * @return list<string> The courts of the first page of hits.
 */
function courtsOfTheFirstPage(Client $client): array
{
    $courts = [];
    $result = $client->decisions()->search('Eigenbedarf Kündigung', branch: Branch::Ordentlich, limit: 5);
    foreach ($result->results ?? [] as $hit) {
        if ($hit->court !== null) {
            $courts[] = $hit->court;
        }
        $aktenzeichen = $hit->aktenzeichen ?? 'unknown';
        $courts[] = strtoupper($aktenzeichen);
    }

    return $courts;
}

/**
 * @return list<Finding> The citations the corpus does not know.
 */
function unknownCitations(Klaracase $client, string $brief): array
{
    $run = $client->citationChecks->create(text: $brief, options: RequestOptions::with(timeout: 20.0));
    if (! $run->isComplete()) {
        return [];
    }
    $byVerdict = $run->findingsByVerdict();

    return $byVerdict[Verdict::NotFound->value] ?? [];
}

function quotedSpan(Finding $finding, string $brief): string
{
    return $finding->excerpt($brief);
}

function firstHitOfAnyPage(Klaracase $client): ?string
{
    foreach ($client->decisions->searchAll('Untreue', maxPages: 2) as $hit) {
        return $hit->id;
    }

    return null;
}

function remainingCredits(Klaracase $client): ?int
{
    return $client->corpus->coverage()->credits?->credits_remaining;
}

/**
 * @return int Seconds to wait before the caller tries again, 0 when retrying cannot help.
 */
function secondsToWait(Klaracase $client): int
{
    try {
        $client->norms->get('§ 535 BGB');
    } catch (RateLimitException $e) {
        return $e->isRetryable() ? ($e->retryAfterSeconds ?? 60) : 0;
    } catch (TokenLimitReachedException) {
        return 0; // a key limit: stop and tell your user, a retry cannot help
    } catch (InsufficientCreditsException $e) {
        return ($e->balance ?? 0) > 0 ? 1 : 0;
    } catch (KlaracaseException $e) {
        return $e->isRetryable() ? 1 : 0;
    }

    return 0;
}

/**
 * @return int|null The API budget left in euro cents, null when the organization has none.
 */
function budgetInCents(Klaracase $client): ?int
{
    return $client->decisions->search('Untreue')->credits?->api_budget?->cents;
}

function describe(KlaracaseThrowable $e): string
{
    return $e->getMessage();
}

function guidanceText(Klaracase $client): ?string
{
    $guidance = $client->guidance->get('R 4.5 EStR', section: 'R 4.5');

    return $guidance->text;
}

function researchRoomPreviewCost(Klaracase $client): ?int
{
    $room = $client->researchRooms->create('Kündigung wegen Eigenbedarfs', sources: ['VIII ZR 45/19', '§ 573 BGB']);

    return $room->price?->credits;
}

function searchWithGuidance(Klaracase $client): ?int
{
    $result = $client->search('Umsatzsteuer', types: ['guidance', 'laws']);

    return $result->section_totals?->guidance?->candidate_pool;
}

function tatbestandFine(Client $client): int|float|null
{
    $search = $client->referenceValues()->searchTatbestandskatalog(query: 'Rotlicht', limit: 5);
    $first = $search->entries[0] ?? null;
    if ($first !== null && $first->tbnr !== null) {
        return $client->referenceValues()->getTatbestandskatalog($first->tbnr)->entry?->regelsatz_eur;
    }

    return null;
}

function treatyServedState(Klaracase $client): ?string
{
    try {
        $norm = $client->norms->get('§ 4 GlüStV 2021');
    } catch (ValidationException $e) {
        return $e->errorCode === ValidationException::CODE_EDITION_NOT_IN_FORCE ? 'out_of_force' : null;
    } catch (NotFoundException $e) {
        return $e->detailCode;
    }

    return $norm->treaty?->served_copy?->state_code;
}

function trafficStatuteFilter(Klaracase $client): ?int
{
    $result = $client->decisions->search(
        'Rotlichtverstoß',
        citedStatutes: [Statute::StVO, Statute::FeV, Statute::BKatV, Statute::KfzPflVV],
    );

    return $result->total_available?->value;
}

function decisionSearchWithSortAndChamber(Klaracase $client): ?DecisionSort
{
    $result = $client->decisions->search(
        'Eigenbedarf',
        spruchkoerper: 'VIII. Zivilsenat',
        area: 'Mietrecht',
        sort: DecisionSort::MostCited,
    );

    return $result->sortEnum();
}

function decisionPassagesByReporter(Klaracase $client): ?string
{
    $decision = $client->decisions->get(
        'BVerfGE 125, 175',
        passagesFor: ['Menschenwürdiges Existenzminimum'],
    );

    return $decision->passages_for[0]->matches[0]->excerpt ?? null;
}

function foldedCoverageFacets(Klaracase $client): ?int
{
    $coverage = $client->corpus->coverage(
        facetField: FacetField::CourtName,
        facetType: 'decision',
        facetPrefix: 'AG ',
    );

    return $coverage->total_values;
}

function citationCheckWithSealAndProject(Klaracase $client, string $brief, string $projectId): ?string
{
    try {
        $run = $client->citationChecks->create(text: $brief, issueSeal: true, projectId: $projectId);
    } catch (ForbiddenException $e) {
        if ($e->errorCode === ForbiddenException::CODE_FEATURE_DISABLED_BY_ORGANIZATION) {
            return $e->featureModule;
        }

        return null;
    }

    return $run->verification_seal?->verify_url;
}

function researchRoomLinkedToProject(Klaracase $client, string $projectId): ?string
{
    return $client->researchRooms->create('Eigenbedarf', projectId: $projectId)->room_id;
}
