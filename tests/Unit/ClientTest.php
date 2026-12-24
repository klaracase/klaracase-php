<?php

declare(strict_types=1);

namespace Klaracase\Tests\Unit;

use BadMethodCallException;
use DateTimeImmutable;
use Http\Mock\Client as MockClient;
use Klaracase\Enum\DecisionSort;
use Klaracase\Enum\FacetField;
use Klaracase\Enum\RunStatus;
use Klaracase\Enum\Verdict;
use Klaracase\Exception\ApiException;
use Klaracase\Exception\AuthenticationException;
use Klaracase\Exception\ConfigurationException;
use Klaracase\Exception\ConflictException;
use Klaracase\Exception\DocumentFailedException;
use Klaracase\Exception\DocumentTimeoutException;
use Klaracase\Exception\ForbiddenException;
use Klaracase\Exception\InsufficientCreditsException;
use Klaracase\Exception\KlaracaseException;
use Klaracase\Exception\NotFoundException;
use Klaracase\Exception\RateLimitException;
use Klaracase\Exception\ServiceUnavailableException;
use Klaracase\Exception\TimeoutException;
use Klaracase\Exception\TransportException;
use Klaracase\Exception\ValidationException;
use Klaracase\Klaracase;
use Klaracase\Tests\Support\Canonical;
use Klaracase\Tests\Support\Json;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use ReflectionClass;
use RuntimeException;
use SplFileInfo;

final class ClientTest extends TestCase
{
    private Psr17Factory $factory;

    private MockClient $mock;

    protected function setUp(): void
    {
        $this->factory = new Psr17Factory();
        $this->mock = new MockClient($this->factory);
        putenv(Klaracase::TOKEN_ENV_VAR);
        Klaracase::resetDeprecationWarnings();
    }

    protected function tearDown(): void
    {
        putenv(Klaracase::TOKEN_ENV_VAR);
    }

    private function client(?string $token = 'klc_test_token'): Klaracase
    {
        return new Klaracase(
            token: $token,
            baseUrl: 'https://example.invalid/api/v1/',
            httpClient: $this->mock,
            requestFactory: $this->factory,
            streamFactory: $this->factory,
        );
    }

    private function queue(int $status, string $body, string $contentType = 'application/json'): void
    {
        $this->mock->addResponse(
            $this->factory->createResponse($status)
                ->withHeader('Content-Type', $contentType)
                ->withHeader('X-Klaracase-Api-Release', '0.95.0')
                ->withBody($this->factory->createStream($body)),
        );
    }

    private function lastRequest(): RequestInterface
    {
        $request = $this->mock->getLastRequest();
        $this->assertInstanceOf(RequestInterface::class, $request);

        return $request;
    }

    private function example(string $name): string
    {
        $contents = file_get_contents(__DIR__ . '/../fixtures/examples/' . $name . '.json');
        $this->assertIsString($contents);

        return $contents;
    }

    public function testFromEnvReadsTheTokenVariable(): void
    {
        putenv(Klaracase::TOKEN_ENV_VAR . '=klc_from_env');
        $client = Klaracase::fromEnv(
            baseUrl: 'https://example.invalid/api/v1',
            httpClient: $this->mock,
            requestFactory: $this->factory,
            streamFactory: $this->factory,
        );
        $this->queue(200, $this->example('corpus.coverage'));

        $client->corpus->coverage();

        $this->assertSame('Bearer klc_from_env', $this->lastRequest()->getHeaderLine('Authorization'));
    }

    public function testFromEnvWithoutTheVariableIsAConfigurationError(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('KLARACASE_API_TOKEN');

        Klaracase::fromEnv(httpClient: $this->mock, requestFactory: $this->factory, streamFactory: $this->factory);
    }

    #[DataProvider('badBaseUrls')]
    public function testABadBaseUrlIsAConfigurationError(string $url): void
    {
        $this->expectException(ConfigurationException::class);

        new Klaracase(token: 'x', baseUrl: $url, httpClient: $this->mock, requestFactory: $this->factory, streamFactory: $this->factory);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function badBaseUrls(): array
    {
        return ['no scheme' => ['klaracase.de/api/v1'], 'ftp' => ['ftp://klaracase.de'], 'empty' => ['']];
    }

    public function testNegativeRetriesAreRefused(): void
    {
        $this->expectException(ConfigurationException::class);

        new Klaracase(token: 'x', maxRetries: -1, httpClient: $this->mock, requestFactory: $this->factory, streamFactory: $this->factory);
    }

    public function testTheDefaultUserAgentNamesTheSdkAndPhp(): void
    {
        $this->queue(200, $this->example('corpus.coverage'));

        $this->client()->corpus->coverage();

        $this->assertSame('klaracase-php/0.1.0 PHP/' . PHP_VERSION, $this->lastRequest()->getHeaderLine('User-Agent'));
    }

    public function testTheTokenNeverAppearsInAnExceptionMessage(): void
    {
        $this->queue(401, '{"type":"t","title":"Unauthorized","status":401,"detail":"Authentication is required.","code":"unauthenticated"}', 'application/problem+json');

        try {
            $this->client('klc_secret_value')->corpus->coverage();
            $this->fail('expected an exception');
        } catch (AuthenticationException $e) {
            $this->assertStringNotContainsString('klc_secret_value', $e->getMessage() . $e->getTraceAsString());
            $this->assertSame('Authentication is required.', $e->getMessage());
        }
    }

    public function testResponsesKeepUnknownKeysAndAreImmutable(): void
    {
        $body = Json::decodeFile(__DIR__ . '/../fixtures/examples/corpus.facets.json');
        $body['brand_new_key'] = ['a' => 1];
        $this->queue(200, json_encode($body, JSON_THROW_ON_ERROR));

        $facets = $this->client()->corpus->facets('court_name');

        $this->assertSame(['brand_new_key' => ['a' => 1]], $facets->extra);
        $this->assertSame(['a' => 1], $facets['brand_new_key']);
        $this->assertSame(Canonical::sortKeys($body), Canonical::sortKeys($facets->toArray()));
        $this->assertSame(Canonical::sortKeys($body), Canonical::sortKeys(json_decode(json_encode($facets, JSON_THROW_ON_ERROR), true)));
        $this->assertSame('court_name', $facets->field);
        $this->assertSame(3, $facets->total_values);
        $this->assertSame(0, $facets->credits?->cost);

        $this->expectException(BadMethodCallException::class);
        $facets['field'] = 'x';
    }

    public function testAnUnknownEnumValueIsNeverRejected(): void
    {
        $body = Json::decodeFile(__DIR__ . '/../fixtures/examples/citation-checks.show.json');
        $body['status'] = 'a_status_from_the_future';
        $findings = Json::array($body['findings']);
        $finding = Json::array($findings[0]);
        $finding['verdict'] = 'a_verdict_from_the_future';
        $body['findings'] = [$finding];
        $this->queue(200, json_encode($body, JSON_THROW_ON_ERROR));

        $run = $this->client()->citationChecks->get('0193b0c5-1a2b-7c3d-8e4f-5a6b7c8d9e0f');

        $this->assertSame('a_status_from_the_future', $run->status);
        $this->assertSame(RunStatus::Unknown, $run->statusEnum());
        $this->assertNotNull($run->findings);
        $this->assertSame('a_verdict_from_the_future', $run->findings[0]->verdict);
        $this->assertSame(Verdict::Unknown, $run->findings[0]->verdictEnum());
    }

    public function testAKeyWithTheWrongJsonTypeReadsAsNullAndStaysInTheRawBody(): void
    {
        $this->queue(200, '{"id":"d1","filename":123,"status":"ready"}');

        $document = $this->client()->citationCheckDocuments->get('x');

        $this->assertNull($document->filename);
        $this->assertSame(123, $document['filename']);
        $this->assertSame(123, $document->extra['filename']);
    }

    public function testTheDefaultDeprecationHookRaisesOneUserDeprecation(): void
    {
        $raised = [];
        set_error_handler(static function (int $level, string $message) use (&$raised): bool {
            $raised[] = [$level, $message];

            return true;
        });
        foreach ([1, 2] as $_) {
            $this->mock->addResponse(
                $this->factory->createResponse(200)
                    ->withHeader('Sunset', 'Sat, 01 Aug 2026 00:00:00 GMT')
                    ->withBody($this->factory->createStream($this->example('corpus.coverage'))),
            );
        }
        $client = $this->client();

        try {
            $client->corpus->coverage();
            $client->corpus->coverage();
        } finally {
            restore_error_handler();
        }

        $this->assertCount(1, $raised);
        $this->assertSame(E_USER_DEPRECATED, $raised[0][0]);
        $this->assertStringContainsString('/corpus/coverage', $raised[0][1]);
        $this->assertStringContainsString('Sunset: Sat, 01 Aug 2026', $raised[0][1]);
    }

    #[DataProvider('statusClasses')]
    public function testEachStatusMapsToItsExceptionClass(int $status, string $class): void
    {
        $this->queue($status, '{"type":"t","title":"T","status":' . $status . ',"detail":"d","code":"some_code"}', 'application/problem+json');
        $client = new Klaracase(token: 'x', maxRetries: 0, baseUrl: 'https://example.invalid/api/v1', httpClient: $this->mock, requestFactory: $this->factory, streamFactory: $this->factory);

        try {
            $client->corpus->coverage();
            $this->fail('expected an exception');
        } catch (KlaracaseException $e) {
            $this->assertSame($class, $e::class);
            $this->assertSame($status, $e->status);
            $this->assertSame($status, $e->getCode());
            $this->assertSame('some_code', $e->errorCode);
        }
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function statusClasses(): array
    {
        return [
            'unauthenticated' => [401, AuthenticationException::class],
            'insufficient credits' => [402, InsufficientCreditsException::class],
            'forbidden' => [403, ForbiddenException::class],
            'not found' => [404, NotFoundException::class],
            'conflict' => [409, ConflictException::class],
            'validation' => [422, ValidationException::class],
            'rate limit' => [429, RateLimitException::class],
            'unavailable' => [503, ServiceUnavailableException::class],
            'bad request' => [400, ApiException::class],
            'server error' => [500, ApiException::class],
        ];
    }

    public function testEveryApiErrorExtendsTheBaseAndConfigurationDoesNot(): void
    {
        $classes = [
            AuthenticationException::class, ForbiddenException::class, NotFoundException::class, ConflictException::class,
            ValidationException::class, InsufficientCreditsException::class, RateLimitException::class,
            ServiceUnavailableException::class, ApiException::class, TransportException::class, TimeoutException::class,
            DocumentFailedException::class, DocumentTimeoutException::class,
        ];
        foreach ($classes as $class) {
            $this->assertTrue((new ReflectionClass($class))->isSubclassOf(KlaracaseException::class), $class);
        }
        $this->assertTrue((new ReflectionClass(TimeoutException::class))->isSubclassOf(TransportException::class));
        $this->assertTrue((new ReflectionClass(KlaracaseException::class))->isSubclassOf(RuntimeException::class));
    }

    public function testUploadBytesSendsTheBytesAndEscapesTheFilename(): void
    {
        $bytes = "%PDF-1.4\n\xFF\x00binary\n";
        $this->queue(202, $this->example('citation-check-documents.store'));

        $this->client()->citationCheckDocuments->uploadBytes($bytes, 'a "quoted"\r\nname.pdf', 'application/pdf');

        $request = $this->lastRequest();
        $body = (string) $request->getBody();
        $this->assertStringContainsString($bytes, $body);
        $this->assertStringContainsString('filename="a %22quoted%22\r\nname.pdf"', $body);
        $this->assertStringStartsWith('multipart/form-data; boundary=', $request->getHeaderLine('Content-Type'));
    }

    public function testUploadReadsAPathAndTakesNameAndTypeFromIt(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'klc');
        $this->assertIsString($path);
        $pdf = $path . '.pdf';
        rename($path, $pdf);
        file_put_contents($pdf, '%PDF-1.4 brief');
        try {
            foreach ([$pdf, new SplFileInfo($pdf)] as $source) {
                $this->queue(202, $this->example('citation-check-documents.store'));
                $this->client()->citationCheckDocuments->upload($source);

                $body = (string) $this->lastRequest()->getBody();
                $this->assertStringContainsString('%PDF-1.4 brief', $body);
                $this->assertStringContainsString('filename="' . basename($pdf) . '"', $body);
                $this->assertStringContainsString("Content-Type: application/pdf\r\n", $body);
            }
        } finally {
            unlink($pdf);
        }
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function extensions(): array
    {
        return [
            'pdf' => ['a.pdf', 'application/pdf'],
            'docx' => ['a.DOCX', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'md' => ['a.md', 'text/markdown'],
            'txt' => ['a.txt', 'text/plain'],
        ];
    }

    #[DataProvider('extensions')]
    public function testUploadBytesInfersTheContentTypeFromTheFilename(string $filename, string $expected): void
    {
        $this->queue(202, $this->example('citation-check-documents.store'));

        $this->client()->citationCheckDocuments->uploadBytes('x', $filename);

        $this->assertStringContainsString('Content-Type: ' . $expected . "\r\n", (string) $this->lastRequest()->getBody());
    }

    public function testAPathThatDoesNotExistIsRefusedBeforeAnyRequestAndPointsAtUploadBytes(): void
    {
        foreach (['/no/such/brief.pdf', "%PDF-1.4\nbytes passed by mistake"] as $notAPath) {
            try {
                $this->client()->citationCheckDocuments->upload($notAPath);
                $this->fail('expected an exception');
            } catch (ValidationException $e) {
                $this->assertSame('client_validation', $e->errorCode);
                $this->assertStringContainsString('uploadBytes', $e->getMessage());
            }
        }
        $this->assertCount(0, $this->mock->getRequests());
    }

    public function testAMultiFieldValidationProblemFillsTheErrorsMap(): void
    {
        $problem = file_get_contents(__DIR__ . '/../fixtures/conformance/problems/validation_failed.multiple.json');
        $this->assertIsString($problem);
        $this->queue(422, $problem, 'application/problem+json');
        $client = new Klaracase(token: 'x', maxRetries: 0, baseUrl: 'https://example.invalid/api/v1', httpClient: $this->mock, requestFactory: $this->factory, streamFactory: $this->factory);

        try {
            $client->decisions->search('Untreue', limit: 5);
            $this->fail('expected an exception');
        } catch (ValidationException $e) {
            $this->assertSame(['The date to field must be a date after or equal to date from.'], $e->errors['date_to']);
            $this->assertSame(['The limit field must be an integer.'], $e->errors['limit']);
        }
    }

    public function testAnUnreadableJsonBodyIsAnErrorNotAFatal(): void
    {
        $this->queue(200, 'not json');

        try {
            $this->client()->corpus->coverage();
            $this->fail('expected an exception');
        } catch (ApiException $e) {
            $this->assertSame('invalid_response', $e->errorCode);
            $this->assertSame(200, $e->status);
        }
    }

    public function testInvalidUtf8InTheTextIsAClientValidationError(): void
    {
        try {
            $this->client()->citationChecks->create(text: "bad \xB1 byte");
            $this->fail('expected an exception');
        } catch (ValidationException $e) {
            $this->assertSame('client_validation', $e->errorCode);
            $this->assertCount(0, $this->mock->getRequests());
        }
    }

    public function testTheValidationErrorsMapIsTyped(): void
    {
        $this->queue(422, '{"type":"t","title":"U","status":422,"detail":"d","code":"validation_failed","errors":{"query":["too short"]}}', 'application/problem+json');
        $client = new Klaracase(token: 'x', maxRetries: 0, baseUrl: 'https://example.invalid/api/v1', httpClient: $this->mock, requestFactory: $this->factory, streamFactory: $this->factory);

        try {
            $client->decisions->search('x');
            $this->fail('expected an exception');
        } catch (ValidationException $e) {
            $this->assertSame(['query' => ['too short']], $e->errors);
        }
    }

    public function testGuidanceGetSendsEncodedPathAndQueryParams(): void
    {
        $this->queue(200, $this->example('guidance.show'));

        $guidance = $this->client()->guidance->get('R 4.5 EStR', section: 'R 4.5', maxChars: 10000);

        $this->assertSame('/api/v1/guidance/R%204.5%20EStR', $this->lastRequest()->getUri()->getPath());
        parse_str($this->lastRequest()->getUri()->getQuery(), $query);
        $this->assertSame('R 4.5', $query['section']);
        $this->assertSame('10000', $query['max_chars']);
        $this->assertSame('01a1af08-3e92-7003-a911-da35965dec12', $guidance->id);
        $this->assertSame('R 4.5 EStR', $guidance->fundstelle);
        $this->assertSame('BMF', $guidance->issuer);
        $this->assertSame('directive', $guidance->guidance_kind);
        $this->assertSame('R 4.5', $guidance->section?->anchor);
        $this->assertSame(386, $guidance->text_length);
    }

    public function testResearchRoomsCreateSendsJsonBody(): void
    {
        $this->queue(200, $this->example('research-rooms.store'));

        $room = $this->client()->researchRooms->create(
            question: 'Wann darf der Vermieter wegen Eigenbedarfs kündigen?',
            sources: ['VIII ZR 45/19', '§ 573 BGB'],
            connections: [['from' => 'VIII ZR 45/19', 'to' => '§ 573 BGB', 'kind' => 'applies_norm']],
            confirmed: false,
        );

        $this->assertSame('/api/v1/research-rooms', $this->lastRequest()->getUri()->getPath());
        $this->assertSame('POST', $this->lastRequest()->getMethod());
        $body = Json::array(json_decode((string) $this->lastRequest()->getBody(), true));
        $this->assertSame('Wann darf der Vermieter wegen Eigenbedarfs kündigen?', $body['question']);
        $this->assertSame(['VIII ZR 45/19', '§ 573 BGB'], $body['sources']);
        $this->assertFalse($body['confirmed']);
        $this->assertTrue($room->isPreview());
        $this->assertSame('Beispiel Kanzlei', $room->organization?->name);
        $this->assertSame(3, $room->counts?->sources_passed);
        $this->assertSame(0, $room->price?->credits);
        $this->assertTrue($room->price->covered_by_plan);
    }

    public function testSearchSendsTypesArrayQuery(): void
    {
        $this->queue(200, $this->example('search'));

        $result = $this->client()->search('Datenschutz', types: ['laws', 'guidance']);

        $this->assertSame('/api/v1/search', $this->lastRequest()->getUri()->getPath());
        $queryString = $this->lastRequest()->getUri()->getQuery();
        $this->assertStringContainsString('types%5B%5D=laws&types%5B%5D=guidance', $queryString);
        parse_str($queryString, $query);
        $this->assertSame(['laws', 'guidance'], $query['types']);
        $this->assertNotNull($result->sections);
    }

    public function testNormsGetSendsAsOfQueryParam(): void
    {
        $this->queue(200, $this->example('norms.show'));

        $norm = $this->client()->norms->get('§ 535 BGB', asOf: '2020-01-01');

        $this->assertSame('/api/v1/norms/%C2%A7%20535%20BGB', $this->lastRequest()->getUri()->getPath());
        parse_str($this->lastRequest()->getUri()->getQuery(), $query);
        $this->assertSame('2020-01-01', $query['as_of']);
        $this->assertSame('§ 535 BGB', $norm->reference);
    }

    public function testCorpusFacetsSupportsNewGuidanceFacetFields(): void
    {
        $this->queue(200, $this->example('corpus.facets'));

        $this->client()->corpus->facets(FacetField::Issuer);
        $this->assertSame('/api/v1/corpus/facets/issuer', $this->lastRequest()->getUri()->getPath());

        $this->queue(200, $this->example('corpus.facets'));
        $this->client()->corpus->facets(FacetField::GuidanceKind);
        $this->assertSame('/api/v1/corpus/facets/guidance_kind', $this->lastRequest()->getUri()->getPath());

        $this->queue(200, $this->example('corpus.facets'));
        $this->client()->corpus->facets(FacetField::SubjectArea);
        $this->assertSame('/api/v1/corpus/facets/subject_area', $this->lastRequest()->getUri()->getPath());
    }

    public function testReferenceValuesSearchTatbestandskatalogSendsQueryParams(): void
    {
        $this->queue(200, $this->example('reference-values.tatbestandskatalog'));

        $result = $this->client()->referenceValues->searchTatbestandskatalog(
            query: 'Rotlicht',
            asOf: new DateTimeImmutable('2026-12-16'),
            limit: 10,
        );

        $this->assertSame('GET', $this->lastRequest()->getMethod());
        $this->assertSame('/api/v1/reference-values/tatbestandskatalog', $this->lastRequest()->getUri()->getPath());
        parse_str($this->lastRequest()->getUri()->getQuery(), $query);
        $this->assertSame([
            'query' => 'Rotlicht',
            'as_of' => '2026-12-16',
            'limit' => '10',
        ], $query);
        $this->assertSame(1, $result->total_returned);
        $this->assertFalse($result->has_more);
        $this->assertSame('2026-12-16', $result->as_of);
        $this->assertSame('Rotlicht', $result->filters_applied?->query);
        $this->assertSame(10, $result->filters_applied->limit);
        $this->assertSame('15.1 Auflage', $result->source?->edition);
        $this->assertNotEmpty($result->entries);
        $entry = $result->entries[0];
        $this->assertSame('137618', $entry->tbnr);
        $this->assertSame(200, $entry->regelsatz_eur);
        $this->assertSame('EUR', $entry->unit);
        $this->assertSame('2', $entry->points);
        $this->assertSame('1 Monat', $entry->driving_ban);
        $this->assertSame('A', $entry->probation_category);
        $this->assertSame('132.3', $entry->bkat);
        $this->assertSame(0, $result->credits?->cost);
    }

    public function testReferenceValuesSearchTatbestandskatalogByTbnr(): void
    {
        $this->queue(200, $this->example('reference-values.tatbestandskatalog'));

        $this->client()->referenceValues->searchTatbestandskatalog(tbnr: '137618');

        $this->assertSame('/api/v1/reference-values/tatbestandskatalog', $this->lastRequest()->getUri()->getPath());
        parse_str($this->lastRequest()->getUri()->getQuery(), $query);
        $this->assertSame(['tbnr' => '137618'], $query);
    }

    public function testReferenceValuesGetTatbestandskatalogEncodesSegmentAndAsOf(): void
    {
        $this->queue(200, $this->example('reference-values.tatbestandskatalog.show'));

        $result = $this->client()->referenceValues->getTatbestandskatalog('137618/1', asOf: '2026-12-16');

        $this->assertSame('GET', $this->lastRequest()->getMethod());
        $this->assertSame('/api/v1/reference-values/tatbestandskatalog/137618%2F1', $this->lastRequest()->getUri()->getPath());
        parse_str($this->lastRequest()->getUri()->getQuery(), $query);
        $this->assertSame(['as_of' => '2026-12-16'], $query);
        $this->assertSame('137618', $result->entry?->tbnr);
        $this->assertSame(200, $result->entry->regelsatz_eur);
        $this->assertSame('Kraftfahrt-Bundesamt (KBA)', $result->source?->name);
        $this->assertSame('2026-12-16', $result->as_of);
    }

    public function testNormsGetParsesInterstateTreatyDisclosureBlock(): void
    {
        $this->queue(200, $this->example('norms.show.treaty'));

        $norm = $this->client()->norms->get('§ 4 GlüStV 2021', asOf: '2026-10-05');

        $this->assertSame('/api/v1/norms/%C2%A7%204%20Gl%C3%BCStV%202021', $this->lastRequest()->getUri()->getPath());
        parse_str($this->lastRequest()->getUri()->getQuery(), $query);
        $this->assertSame(['as_of' => '2026-10-05'], $query);
        $this->assertSame('§ 4 GlüStV 2021', $norm->reference);
        $this->assertSame('DE-SH', $norm->law?->jurisdiction);
        $this->assertSame('LAND', $norm->law->law_level);
        $this->assertSame('GlüStV', $norm->law->source_abbreviation);
        $this->assertSame('glustv/2021/§4', $norm->treaty?->key);
        $this->assertSame('citation', $norm->treaty->edition_selected_by);
        $this->assertSame('2026-10-05', $norm->treaty->date_used);
        $this->assertSame('2021-07-01', $norm->treaty->version?->from);
        $this->assertNull($norm->treaty->version->until);
        $this->assertSame('2012', $norm->treaty->other_editions[0]->edition ?? null);
        $this->assertTrue($norm->treaty->other_editions[0]->holds_provision ?? false);
        $this->assertSame('SH', $norm->treaty->served_copy?->state_code);
        $this->assertSame('unofficial_consolidated_reading', $norm->treaty->reading);
        $this->assertSame('2023-01-01', $norm->treaty->edition?->stand?->in_force_from);
        $this->assertSame('BB', $norm->treaty->edition->lands[0]->state_code ?? null);
    }

    public function testCorpusCoverageReturnsEmptyDeprecatedSourcesAndNote(): void
    {
        $this->queue(200, $this->example('corpus.coverage'));

        $coverage = $this->client()->corpus->coverage();

        $this->assertNotEmpty($coverage->coverage_ranges?->ranges);
        $range = $coverage->coverage_ranges->ranges[0];
        /** @phpstan-ignore property.deprecated */
        $this->assertSame([], $range->sources);
        /** @phpstan-ignore property.deprecated */
        $this->assertSame('', $range->note);
    }

    public function testDecisionGetParsesPassagesForAndProceduralOutcomes(): void
    {
        $body = Json::decodeFile(__DIR__ . '/../fixtures/examples/decisions.show.json');
        $body['passages_for'] = [
            [
                'claim' => 'Vermögensbetreuungspflicht des Geschäftsführers',
                'matches' => [
                    [
                        'rn_start' => 21,
                        'rn_end' => 23,
                        'section' => 'Gründe',
                        'excerpt' => 'Die Vermögensbetreuungspflicht des Geschäftsführers folgt aus § 266 StGB.',
                        'matched_terms' => ['vermögensbetreuungspflicht', 'geschäftsführers'],
                        'match_strength' => 'strong',
                    ],
                ],
            ],
        ];
        $body['passages_for_note'] = 'Passages are located locally by deterministic lexical matching.';
        $body['procedural_outcomes'] = [
            [
                'state' => 'rechtsmittel_entschieden',
                'pointer_de' => 'Rechtsmittel entschieden – siehe BGH, 1 StR 185/01',
                'rechtsmittel_outcome' => 'zurueckgewiesen',
                'outcome_source' => 'tenor_pattern',
                'outcome_evidence' => 'Die Revision wird verworfen.',
                'decided_by' => [
                    'artifact_id' => '0193b0c4-5f1e-7a2b-9c3d-4e5f6a7b8c9d',
                    'court' => 'BGH',
                    'date' => '2001-11-15',
                    'aktenzeichen' => '1 StR 185/01',
                ],
            ],
        ];
        $body['procedural_outcome_note'] = 'Procedural fact pointer.';
        $this->queue(200, json_encode($body, JSON_THROW_ON_ERROR));

        $decision = $this->client()->decisions->get('BVerfGE 125, 175', passagesFor: ['Vermögensbetreuungspflicht des Geschäftsführers']);

        $this->assertSame('/api/v1/decisions/BVerfGE%20125%2C%20175', $this->lastRequest()->getUri()->getPath());
        $this->assertNotEmpty($decision->passages_for);
        $this->assertSame('Vermögensbetreuungspflicht des Geschäftsführers', $decision->passages_for[0]->claim);
        $match = $decision->passages_for[0]->matches[0] ?? null;
        $this->assertNotNull($match);
        $this->assertSame(21, $match->rn_start);
        $this->assertSame(23, $match->rn_end);
        $this->assertSame('Gründe', $match->section);
        $this->assertSame(['vermögensbetreuungspflicht', 'geschäftsführers'], $match->matched_terms);
        $this->assertSame('strong', $match->match_strength);
        $this->assertSame('Passages are located locally by deterministic lexical matching.', $decision->passages_for_note);
        $this->assertNotEmpty($decision->procedural_outcomes);
        $this->assertSame('rechtsmittel_entschieden', $decision->procedural_outcomes[0]->state);
        $this->assertSame('BGH', $decision->procedural_outcomes[0]->decided_by?->court);
        $this->assertSame('Procedural fact pointer.', $decision->procedural_outcome_note);
    }

    public function testDecisionSearchParsesSortAndProceduralOutcomes(): void
    {
        $body = Json::decodeFile(__DIR__ . '/../fixtures/examples/decisions.search.json');
        $body['sort'] = 'most_cited';
        $results = Json::array($body['results']);
        $hit = Json::array($results[0]);
        $hit['procedural_outcomes'] = [
            [
                'state' => 'rechtsmittel_entschieden',
                'pointer_de' => 'Rechtsmittel entschieden – siehe BGH, VIII ZR 123/20',
                'rechtsmittel_outcome' => 'aufgehoben',
                'outcome_source' => 'tenor_pattern',
                'outcome_evidence' => 'Das Urteil wird aufgehoben.',
                'decided_by' => [
                    'artifact_id' => '0193b0c4-5f1e-7a2b-9c3d-4e5f6a7b8c9d',
                    'court' => 'BGH',
                    'date' => '2021-06-15',
                    'aktenzeichen' => 'VIII ZR 123/20',
                ],
            ],
        ];
        $hit['procedural_outcome_note'] = 'Procedural fact pointer.';
        $body['results'] = [$hit];
        $this->queue(200, json_encode($body, JSON_THROW_ON_ERROR));

        $search = $this->client()->decisions->search('Untreue', sort: DecisionSort::MostCited);

        $this->assertSame('most_cited', $search->sort);
        $this->assertSame(DecisionSort::MostCited, $search->sortEnum());
        $this->assertSame('aufgehoben', $search->results[0]->procedural_outcomes[0]->rechtsmittel_outcome ?? null);
        $this->assertSame('Procedural fact pointer.', $search->results[0]->procedural_outcome_note ?? null);
    }

    public function testCorpusCoverageParsesFoldedFacetResponse(): void
    {
        $this->queue(200, $this->example('corpus.facets'));

        $coverage = $this->client()->corpus->coverage(
            facetField: FacetField::CourtName,
            facetType: 'decision',
            facetPrefix: 'BG',
        );

        $this->assertSame('court_name', $coverage->field);
        $this->assertSame('DECISION', $coverage->applies_to);
        $this->assertNotNull($coverage->values);
        $this->assertSame(3, $coverage->total_values);
        $this->assertFalse($coverage->truncated);
        $this->assertSame([], $coverage->extra);
    }

    public function testCitationChecksCreateParsesVerificationSealAndMatchedDecisionOutcomes(): void
    {
        $body = Json::decodeFile(__DIR__ . '/../fixtures/examples/citation-checks.store.json');
        $body['verification_seal'] = [
            'seal_id' => '0193b0c7-4d5e-7f60-9a71-8c9d0e1f2a3b',
            'verify_url' => 'https://verify.klaracase.de/0193b0c7-4d5e-7f60-9a71-8c9d0e1f2a3b',
            'mode' => 'citation_check',
            'mode_label' => 'Citation Check',
            'document_sha256' => str_repeat('a', 64),
            'corpus_snapshot_date' => '2026-12-24',
            'issued_at' => '2026-12-24T12:00:00+00:00',
            'total_citations' => 2,
            'verified_count' => 1,
            'not_found_count' => 1,
            'flagged_count' => 0,
            'scope_disclosure' => 'Citation check attestation (zero-PII SHA-256 verification seal).',
        ];
        $findings = Json::array($body['findings']);
        $finding = Json::array($findings[0]);
        $matched = Json::array($finding['matched_decision']);
        $matched['procedural_outcomes'] = [
            [
                'state' => 'rechtsmittel_entschieden',
                'pointer_de' => 'Rechtsmittel entschieden – siehe BGH, 1 StR 185/01',
                'rechtsmittel_outcome' => 'unparsed',
                'outcome_source' => 'tenor_pattern',
                'outcome_evidence' => null,
                'decided_by' => [
                    'artifact_id' => '0193b0c4-5f1e-7a2b-9c3d-4e5f6a7b8c9d',
                    'court' => 'BGH',
                    'date' => '2001-11-15',
                    'aktenzeichen' => '1 StR 185/01',
                ],
            ],
        ];
        $matched['procedural_outcome_note'] = 'Procedural fact pointer.';
        $finding['matched_decision'] = $matched;
        $body['findings'] = [$finding];
        $this->queue(200, json_encode($body, JSON_THROW_ON_ERROR));

        $run = $this->client()->citationChecks->create(
            text: str_repeat('a', 60),
            issueSeal: true,
            projectId: '0193b0c5-1a2b-7c3d-8e4f-5a6b7c8d9e0f',
        );

        $seal = $run->verification_seal;
        $this->assertNotNull($seal);
        $this->assertSame('0193b0c7-4d5e-7f60-9a71-8c9d0e1f2a3b', $seal->seal_id);
        $this->assertSame('https://verify.klaracase.de/0193b0c7-4d5e-7f60-9a71-8c9d0e1f2a3b', $seal->verify_url);
        $this->assertSame('citation_check', $seal->mode);
        $this->assertSame('Citation Check', $seal->mode_label);
        $this->assertSame(str_repeat('a', 64), $seal->document_sha256);
        $this->assertSame('2026-12-24', $seal->corpus_snapshot_date);
        $this->assertSame('2026-12-24T12:00:00+00:00', $seal->issued_at);
        $this->assertSame(2, $seal->total_citations);
        $this->assertSame(1, $seal->verified_count);
        $this->assertSame(1, $seal->not_found_count);
        $this->assertSame(0, $seal->flagged_count);
        $this->assertSame('Citation check attestation (zero-PII SHA-256 verification seal).', $seal->scope_disclosure);
        $this->assertNotEmpty($run->findings);
        $matchedDecision = $run->findings[0]->matched_decision;
        $this->assertNotNull($matchedDecision);
        $this->assertNotEmpty($matchedDecision->procedural_outcomes);
        $this->assertSame('unparsed', $matchedDecision->procedural_outcomes[0]->rechtsmittel_outcome);
        $this->assertSame('Procedural fact pointer.', $matchedDecision->procedural_outcome_note);
    }
}
