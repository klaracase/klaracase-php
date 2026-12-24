<?php

declare(strict_types=1);

namespace Klaracase\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use Klaracase\Enum\Branch;
use Klaracase\Enum\DecisionSort;
use Klaracase\Enum\Direction;
use Klaracase\Enum\DocumentType;
use Klaracase\Enum\FacetField;
use Klaracase\Enum\Mode;
use Klaracase\Enum\Section;
use Klaracase\Enum\Statute;
use Klaracase\Exception\ValidationException;
use Klaracase\Klaracase;
use Klaracase\Tests\Support\Json;
use Klaracase\Tests\Support\UsesMockClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class ParametersTest extends TestCase
{
    use UsesMockClient;

    protected function setUp(): void
    {
        $this->setUpMockClient();
    }

    /**
     * @return array<string, array{callable(Klaracase): mixed}>
     */
    public static function refusedCalls(): array
    {
        $text = str_repeat('a', 60);

        return [
            'no ids' => [static fn (Klaracase $c) => self::callLoosely($c->datapackages, 'create', [])],
            'eleven ids' => [static fn (Klaracase $c) => $c->datapackages->create(array_fill(0, 11, 'id'))],
            'an empty id' => [static fn (Klaracase $c) => $c->datapackages->create(['ok', ' '])],
            'text and documentId' => [static fn (Klaracase $c) => $c->citationChecks->create(text: $text, documentId: 'd')],
            'neither text nor documentId' => [static fn (Klaracase $c) => $c->citationChecks->create()],
            'referenceDate not a date' => [static fn (Klaracase $c) => $c->citationChecks->create(text: $text, referenceDate: '01.11.2026')],
            'referenceDate not on the calendar' => [static fn (Klaracase $c) => $c->citationChecks->create(text: $text, referenceDate: '2026-02-30')],
            'dateFrom not a date' => [static fn (Klaracase $c) => $c->decisions->search('Untreue', dateFrom: '2026-1-5')],
            'dateTo not a date' => [static fn (Klaracase $c) => $c->search('Untreue', dateTo: 'tomorrow')],
            'dateFrom after dateTo' => [static fn (Klaracase $c) => $c->decisions->search('Untreue', dateFrom: '2020-01-01', dateTo: '2019-12-31')],
            'dateFrom after dateTo, cross-type' => [static fn (Klaracase $c) => $c->search('Untreue', dateFrom: new DateTimeImmutable('2021-01-01'), dateTo: '2020-01-01')],
            'decision date not a date' => [static fn (Klaracase $c) => $c->decisions->get('x', date: '2020/01/01')],
            'citations date not a date' => [static fn (Klaracase $c) => $c->decisions->citations('x', date: '2020/01/01')],
            'rnFrom after rnTo' => [static fn (Klaracase $c) => $c->decisions->get('x', rnFrom: 9, rnTo: 3)],
            'maxPages zero' => [static fn (Klaracase $c) => self::callLoosely($c->decisions, 'searchAll', 'Untreue', 0)],
            'citations maxPages zero' => [static fn (Klaracase $c) => self::callLoosely($c->decisions, 'citationsAll', 'x', 0)],
            'pollInterval zero' => [static fn (Klaracase $c) => $c->citationCheckDocuments->waitUntilReady('d', pollInterval: 0.0)],
            'researchRooms empty question' => [static fn (Klaracase $c) => $c->researchRooms->create('   ')],
            'asOf not a date' => [static fn (Klaracase $c) => $c->norms->get('§ 535 BGB', asOf: '2020-02-30')],
            'tatbestandskatalog search without tbnr or query' => [static fn (Klaracase $c) => $c->referenceValues->searchTatbestandskatalog()],
            'tatbestandskatalog search asOf not a date' => [static fn (Klaracase $c) => $c->referenceValues->searchTatbestandskatalog(query: 'Rotlicht', asOf: '2026-02-30')],
            'tatbestandskatalog get asOf not a date' => [static fn (Klaracase $c) => $c->referenceValues->getTatbestandskatalog('137618', asOf: '16.12.2026')],
            'search spruchkoerper over 120 chars' => [static fn (Klaracase $c) => $c->decisions->search('Untreue', spruchkoerper: str_repeat('a', 121))],
            'search area over 120 chars' => [static fn (Klaracase $c) => $c->decisions->search('Untreue', area: str_repeat('ä', 121))],
            'searchAll spruchkoerper over 120 chars' => [static fn (Klaracase $c) => $c->decisions->searchAll('Untreue', maxPages: 1, spruchkoerper: str_repeat('a', 121))],
            'searchAll area over 120 chars' => [static fn (Klaracase $c) => $c->decisions->searchAll('Untreue', maxPages: 1, area: str_repeat('a', 121))],
            'passagesFor empty array' => [static fn (Klaracase $c) => $c->decisions->get('x', passagesFor: [])],
            'passagesFor more than 5 claims' => [static fn (Klaracase $c) => $c->decisions->get('x', passagesFor: array_fill(0, 6, 'Eigenbedarfskündigung'))],
            'passagesFor claim too short' => [static fn (Klaracase $c) => $c->decisions->get('x', passagesFor: ['kurz'])],
            'passagesFor claim whitespace padded too short' => [static fn (Klaracase $c) => $c->decisions->get('x', passagesFor: ['   ab   '])],
            'passagesFor claim over 500 chars' => [static fn (Klaracase $c) => $c->decisions->get('x', passagesFor: [str_repeat('x', 501)])],
            'coverage cited_norms without facetNorm' => [static fn (Klaracase $c) => $c->corpus->coverage(facetField: FacetField::CitedNorms)],
            'coverage cited_norms with blank facetNorm' => [static fn (Klaracase $c) => $c->corpus->coverage(facetField: 'cited_norms', facetNorm: '   ')],
            'coverage facetNorm over 120 chars' => [static fn (Klaracase $c) => $c->corpus->coverage(facetField: FacetField::CitedNorms, facetNorm: str_repeat('§', 121))],
            'coverage facetPrefix over 120 chars' => [static fn (Klaracase $c) => $c->corpus->coverage(facetField: FacetField::CourtName, facetPrefix: str_repeat('A', 121))],
        ];
    }

    /**
     * Calls a method with arguments its PHPDoc types rule out, the way an untyped caller could.
     */
    private static function callLoosely(object $target, string $method, mixed ...$arguments): mixed
    {
        return (new ReflectionMethod($target, $method))->invokeArgs($target, $arguments);
    }

    /**
     * @param callable(Klaracase): mixed $call
     */
    #[DataProvider('refusedCalls')]
    public function testBadArgumentsAreRefusedBeforeAnyRequest(callable $call): void
    {
        try {
            $call($this->mockedClient());
            $this->fail('expected a ValidationException');
        } catch (ValidationException $e) {
            $this->assertSame('client_validation', $e->errorCode);
            $this->assertNull($e->status);
            $this->assertCount(0, $this->mock->getRequests());
        }
    }

    public function testTheBoundsMayBeEqualAndTenIdsAreAllowed(): void
    {
        $this->queueExample('datapackages.store');
        $this->queueExample('decisions.search');
        $client = $this->mockedClient();

        $client->datapackages->create(array_fill(0, 10, 'id'));
        $client->decisions->search('Untreue', dateFrom: '2020-05-05', dateTo: '2020-05-05', court: 'BGH');

        $this->assertCount(2, $this->mock->getRequests());
    }

    public function testEnumsDatesAndStatutesAreSentAsTheirWireStrings(): void
    {
        $this->queueExample('decisions.search');

        $this->mockedClient()->decisions->search(
            'Untreue',
            branch: Branch::Ordentlich,
            documentType: DocumentType::Beschluss,
            citedStatutes: [Statute::StGB, 'StPO'],
            dateFrom: new DateTimeImmutable('2020-03-04 23:30', new DateTimeZone('Europe/Berlin')),
            dateTo: '2021-01-01',
            mode: Mode::Keyword,
            limit: 5,
            page: 2,
            bridge: false,
        );

        parse_str($this->lastRequest()->getUri()->getQuery(), $query);
        $this->assertSame([
            'query' => 'Untreue',
            'branch' => 'ordentlich',
            'document_type' => 'Beschluss',
            'cited_statutes' => ['StGB', 'StPO'],
            'date_from' => '2020-03-04',
            'date_to' => '2021-01-01',
            'mode' => 'keyword',
            'limit' => '5',
            'page' => '2',
            'bridge' => 'false',
        ], $query);
        $this->assertStringContainsString('cited_statutes%5B%5D=StGB&cited_statutes%5B%5D=StPO', $this->lastRequest()->getUri()->getQuery());
    }

    public function testPlainStringsStillWorkAndAreNotCheckedForMembership(): void
    {
        $this->queueExample('decisions.search');

        $this->mockedClient()->decisions->search('Untreue', branch: 'a_branch_from_the_future', mode: 'quantum');

        parse_str($this->lastRequest()->getUri()->getQuery(), $query);
        $this->assertSame('a_branch_from_the_future', $query['branch']);
        $this->assertSame('quantum', $query['mode']);
    }

    public function testTheOtherEnumsAndDatesReachTheRequest(): void
    {
        $this->queueExample('decisions.show');
        $this->queueExample('decisions.citations');
        $this->queueExample('corpus.facets');
        $this->queueExample('corpus.coverage');
        $this->queueExample('citation-checks.store');
        $client = $this->mockedClient();

        $client->decisions->get('x', section: Section::Gruende, date: new DateTimeImmutable('2019-06-12'));
        $this->assertSame('section=Gr%C3%BCnde&date=2019-06-12', $this->lastRequest()->getUri()->getQuery());

        $client->decisions->citations('x', direction: Direction::Outgoing);
        $this->assertSame('direction=outgoing', $this->lastRequest()->getUri()->getQuery());

        $client->corpus->facets(FacetField::CourtName);
        $this->assertSame('/api/v1/corpus/facets/court_name', $this->lastRequest()->getUri()->getPath());

        $client->corpus->coverage(Branch::Sozial);
        $this->assertSame('branch=sozial', $this->lastRequest()->getUri()->getQuery());

        $client->citationChecks->create(text: str_repeat('a', 60), referenceDate: new DateTimeImmutable('2024-02-29'));
        $this->assertSame('2024-02-29', Json::array(json_decode((string) $this->lastRequest()->getBody(), true))['reference_date']);

        $this->queueExample('norms.show');
        $client->norms->get('§ 535 BGB', asOf: new DateTimeImmutable('2021-05-10'));
        $this->assertSame('as_of=2021-05-10', $this->lastRequest()->getUri()->getQuery());

        $this->queueExample('corpus.facets');
        $client->corpus->facets(FacetField::Issuer);
        $this->assertSame('/api/v1/corpus/facets/issuer', $this->lastRequest()->getUri()->getPath());
    }

    public function testWidenedCitedStatutesEnumAndOpenStrings(): void
    {
        $this->queueExample('decisions.search');
        $this->queueExample('search');
        $client = $this->mockedClient();

        $statutes = [
            Statute::StVG,
            Statute::StVO,
            Statute::FeV,
            Statute::StVZO,
            Statute::FZV,
            Statute::PflVG,
            Statute::BKatV,
            Statute::KfzPflVV,
        ];
        $client->decisions->search('Rotlicht', citedStatutes: $statutes);

        parse_str($this->lastRequest()->getUri()->getQuery(), $query);
        $this->assertSame(
            ['StVG', 'StVO', 'FeV', 'StVZO', 'FZV', 'PflVG', 'BKatV', 'KfzPflVV'],
            $query['cited_statutes'],
        );

        $client->search('Verkehrsrecht', citedStatutes: [Statute::BKatV, 'FutureStatute']);
        parse_str($this->lastRequest()->getUri()->getQuery(), $crossQuery);
        $this->assertSame(['BKatV', 'FutureStatute'], $crossQuery['cited_statutes']);
    }

    public function testDecisionSearchSendsSpruchkoerperAreaAndSort(): void
    {
        $this->queueExample('decisions.search');
        $this->queueExample('decisions.search');
        $client = $this->mockedClient();

        $client->decisions->search(
            'Eigenbedarf',
            spruchkoerper: 'VIII. Zivilsenat',
            area: 'Mietrecht',
            sort: DecisionSort::MostCited,
        );
        parse_str($this->lastRequest()->getUri()->getQuery(), $query);
        $this->assertSame('VIII. Zivilsenat', $query['spruchkoerper']);
        $this->assertSame('Mietrecht', $query['area']);
        $this->assertSame('most_cited', $query['sort']);

        // Open string sort is forwarded without client-side membership check, and searchAll forwards all three.
        iterator_to_array($client->decisions->searchAll(
            'Eigenbedarf',
            maxPages: 1,
            spruchkoerper: '2. Senat',
            area: 'Arbeitsrecht',
            sort: 'future_sort',
        ));
        parse_str($this->lastRequest()->getUri()->getQuery(), $allQuery);
        $this->assertSame('2. Senat', $allQuery['spruchkoerper']);
        $this->assertSame('Arbeitsrecht', $allQuery['area']);
        $this->assertSame('future_sort', $allQuery['sort']);
    }

    public function testDecisionGetPassagesForIsOptionalAndSerializesAsQueryArray(): void
    {
        $this->queueExample('decisions.show');
        $this->queueExample('decisions.show');
        $client = $this->mockedClient();

        // Strictly optional despite Scribe OpenAPI quirk.
        $client->decisions->get('BVerfGE 125, 175');
        $this->assertSame('/api/v1/decisions/BVerfGE%20125%2C%20175', $this->lastRequest()->getUri()->getPath());
        $this->assertSame('', $this->lastRequest()->getUri()->getQuery());

        $client->decisions->get('BGHZ 179, 71', passagesFor: [
            'Vermögensbetreuungspflicht des Geschäftsführers',
            '§ 266 StGB Untreue',
        ]);
        $rawQuery = $this->lastRequest()->getUri()->getQuery();
        $this->assertStringContainsString('passages_for%5B%5D=', $rawQuery);
        parse_str($rawQuery, $query);
        $this->assertSame([
            'Vermögensbetreuungspflicht des Geschäftsführers',
            '§ 266 StGB Untreue',
        ], $query['passages_for']);
    }

    public function testCorpusCoveragePreservesTrailingSpaceOnFacetPrefix(): void
    {
        $this->queueExample('corpus.facets');
        $this->queueExample('corpus.facets');
        $client = $this->mockedClient();

        $client->corpus->coverage(
            facetField: FacetField::CourtName,
            facetType: 'decision',
            facetPrefix: 'AG ',
        );
        $rawQuery = $this->lastRequest()->getUri()->getQuery();
        $this->assertStringContainsString('facet_prefix=AG%20', $rawQuery);
        parse_str($rawQuery, $query);
        $this->assertSame([
            'facet_field' => 'court_name',
            'facet_type' => 'decision',
            'facet_prefix' => 'AG ',
        ], $query);

        $client->corpus->coverage(
            facetField: FacetField::CitedNorms,
            facetNorm: '§ 543 BGB',
        );
        parse_str($this->lastRequest()->getUri()->getQuery(), $normQuery);
        $this->assertSame([
            'facet_field' => 'cited_norms',
            'facet_norm' => '§ 543 BGB',
        ], $normQuery);
    }

    public function testCitationChecksAndResearchRoomsSendSealAndProjectId(): void
    {
        $this->queueExample('citation-checks.store');
        $this->queueExample('research-rooms.store');
        $this->queueExample('norms.show');
        $client = $this->mockedClient();

        $projectId = '0193b0c5-1a2b-7c3d-8e4f-5a6b7c8d9e0f';
        $client->citationChecks->create(
            text: str_repeat('a', 60),
            issueSeal: true,
            projectId: $projectId,
        );
        $checkBody = Json::array(json_decode((string) $this->lastRequest()->getBody(), true));
        $this->assertTrue($checkBody['issue_seal']);
        $this->assertSame($projectId, $checkBody['project_id']);

        $client->researchRooms->create(
            question: 'Kündigung wegen Eigenbedarfs',
            projectId: $projectId,
        );
        $roomBody = Json::array(json_decode((string) $this->lastRequest()->getBody(), true));
        $this->assertSame($projectId, $roomBody['project_id']);

        // Norms REST endpoint takes path reference only, never a query `references` parameter.
        $client->norms->get('§ 535 BGB');
        $this->assertSame('', $this->lastRequest()->getUri()->getQuery());
    }
}
