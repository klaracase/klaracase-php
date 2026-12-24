# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

#### API release 0.126.0

- Feature-module refusal mapping on `ForbiddenException` (HTTP 403, non-retryable): adds `CODE_FEATURE_DISABLED_BY_ORGANIZATION` (`feature_disabled_by_organization`), `CODE_PLAN_REQUIRED` (`plan_required`), `CODE_RESELLER_TENANT_FORBIDDEN` (`reseller_tenant_forbidden`), and typed `$featureModule` (`feature_module`).
- `Decisions::search()` and `Decisions::searchAll()`: adds optional `spruchkoerper` (max 120 chars), `area` (max 120 chars), and `sort` (`DecisionSort::Relevance` | `DecisionSort::MostCited` | open string), plus `DecisionSearchResult::$sort` and `sortEnum()`.
- `Decisions::get()`: adds optional `passagesFor` (`passages_for`, 1–5 claims of 5–500 characters, serialized as `passages_for[]=...`), documents official reporter citations (`BVerfGE`, corroborated `BGHZ`/`BGHSt`/`BSGE`/`BAGE`/`BFHE`/`BVerwGE`/`BVerfGK`) on `$id`, and models `Decision::$passages_for` (`list<DecisionPassageClaimMatch>` with `DecisionPassageMatch`) and `Decision::$passages_for_note`.
- Procedural-outcome disclosures: models optional `procedural_outcomes` (`list<ProceduralOutcome>` with `ProceduralOutcomeDecidedBy`) and `procedural_outcome_note` on `Decision`, `DecisionHit`, and `MatchedDecision`.
- `Corpus::coverage()`: adds optional folded facet parameters `facetField` (`FacetField|string`), `facetType` (`decision`|`law`), `facetNorm` (max 120 chars, required when `facetField` is `cited_norms`), and `facetPrefix` (max 120 chars, preserving trailing space verbatim), and models the optional folded facet fields on `CorpusCoverage`.
- `CitationChecks::create()` and `CitationChecks::createFromFile()`: adds optional `issueSeal` (`issue_seal`) and `projectId` (`project_id`), and models `CitationCheck::$verification_seal` (`?VerificationSeal`).
- `ResearchRooms::create()`: adds optional `projectId` (`project_id`).
- Synced fixtures and contract snapshots from API contract 0.126.0.

#### API release 0.125.0

- `ReferenceValues` resource (`$client->referenceValues->searchTatbestandskatalog(...)` and `$client->referenceValues->getTatbestandskatalog($tbnr, ...)`): searches and reads KBA Bundeseinheitlicher Tatbestandskatalog (BT-KAT-OWI) entries via `GET /reference-values/tatbestandskatalog` and `GET /reference-values/tatbestandskatalog/{tbnr}` (0 credits). Answers typed `TatbestandskatalogSearchResult`, `TatbestandskatalogEntryResult`, `TatbestandskatalogEntry`, `TatbestandskatalogSource`, and `TatbestandskatalogFilters` DTOs with full `extra` and `nulls` preservation.
- Interstate treaties (Staatsverträge) on `GET /norms/{reference}`: `Norm::$treaty` (`?NormTreaty`) and nested DTOs (`NormTreatyWork`, `NormTreatyEdition`, `NormTreatyInstrument`, `NormTreatyStand`, `NormTreatyRelatedInstrument`, `NormTreatyLand`, `NormTreatyVersion`, `NormTreatyOtherEdition`, `NormTreatyServedCopy`) modeling every field of `norms.show.treaty.json`.
- Treaty error mapping: `ValidationException::CODE_EDITION_NOT_IN_FORCE` (`edition_not_in_force`, HTTP 422, non-retryable) and `NotFoundException::$detailCode` with constants for norm and treaty `not_found` detail codes (`statute_unknown`, `section_unknown`, `state_law_out_of_scope`, `edition_unknown`, `treaty_copy_unavailable`, `treaty_version_not_held`).
- Widened `Statute` enum for `cited_statutes` (up to 8 statutes per search, keeping open string support): adds `FeV`, `StVZO`, `FZV`, `PflVG`, `BKatV`, and `KfzPflVV`.
- Updated `Branch::Patent` docblock to document coverage of the Bundespatentgericht and the EPO Boards of Appeal.
- Added `Fixtures::normTreaty()`, `Fixtures::tatbestandskatalogSearch()`, and `Fixtures::tatbestandskatalogEntry()`, and synced fixtures, contract snapshots, and `corpus.coverage.not_metered.json` from API contract 0.125.0.

#### API release 0.122.0

- `Guidance` resource (`$client->guidance->get($reference, ...)`): reads German administrative guidance texts (such as BMF letters and Richtlinien like EStR or UStAE) via `GET /guidance/{reference}` with optional `section` and `max_chars` parameters. Answers typed `Guidance` response DTO.
- `ResearchRooms` resource (`$client->researchRooms->create(...)`): creates or previews research rooms via `POST /research-rooms` with `question`, optional `sources`, `name`, `connections`, `order`, `groups`, `curate`, and `confirmed`. Answers typed `ResearchRoom` response DTO covering both preview and stored shapes.
- Cross-type search `GET /search`: adds optional `types` parameter (serialized as `types[]=...`, e.g. `laws`, `decisions`, `guidance`) and optional `guidance` section with `GuidanceHit` DTOs.
- `Norms::get`: adds optional `as_of` date parameter (`YYYY-MM-DD` or `DateTimeInterface`) alongside `jurisdiction`.
- `Corpus::facets`: adds `issuer`, `guidance_kind`, and `subject_area` to `FacetField` enum for administrative guidance facets.
- `RateLimitException::CODE_STATUTE_CAP` (`statute_cap`): never retried by `HttpTransport` and `isRetryable()` returns `false`, matching `volume_cap`.
- Updated models: `Norm` (`corpus_url`, `statutes`), `NormVersion` (`as_of`, `text_held_from`, `text_held_until`), `Decision` (`fundstelle`, `corpus_url`, `source_url`), `DecisionHit` (`corpus_url`, `source_url`), `LawHit` (`corpus_url`), `Credits` (`included`, `covered_by`, `refinements_left`), and `ArtifactType::ADMIN_GUIDANCE`.
- Synced fixtures from API contract 0.122.0.

#### 0.1.0

- First version of the Klaracase PHP client (0.1.0), for the Klaracase REST API v1 (API release 0.96.0).
- All twelve operations: `decisions->search`, `search`, `decisions->get`, `decisions->citations`,
  `norms->get`, `datapackages->create`, `citationChecks->create` and `->get`,
  `citationCheckDocuments->upload`, `->get` and `->waitUntilReady`, `corpus->coverage` and `->facets`.
- One exception class per error status, plus transport, timeout, document, response shape and configuration errors.
- Retries on HTTP 429 and 503 with backoff, `Retry-After` support and an injectable sleeper and clock.
- A hook for `Deprecation` and `Sunset` headers.
- PSR-18 and PSR-17 transport, found with `php-http/discovery`.

#### API release 0.96.0 (additive)

- `Credits::$api_budget`: the optional prepaid API budget as an `ApiBudget` value object with `cents`,
  `rate_cents_per_credit` and `credits_at_rate`. It is `null` when the server omits it (the organization has no budget
  and may not load one), never an invented zero. Unknown keys are kept. `cost` counts plan credits and budget together;
  `credits_remaining` stays the plan credits.
- `InsufficientCreditsException::$reason` (open vocabulary: `api_budget_empty`, `api_budget_not_available`, and the
  reserved `plan_credits_exhausted`), `reasonEnum()` with the new `InsufficientCreditsReason` enum (it has an `Unknown`
  case), and `$topUpUrl`. The URL is for a human organization admin. A program or an AI agent must never open it, and
  this client never does. The class is no longer `final`.
- `InsufficientCreditsException::$apiBudget`, the optional `api_budget` member of the 402 problem as an `ApiBudget`, or
  `null` when the problem has none.
- `TokenLimitReachedException` for the 402 `token_limit_reached`: the credit limit of one API key is used up. It extends
  `InsufficientCreditsException`, so an existing catch still sees it, but `cost` and `balance` are `null`. It reads
  `unit`, `cap`, `spent`, `resetsAt` (raw string) and `resetsAtDateTime` (`DateTimeImmutable`), and `settingsUrl`, which
  is also for a human admin. It is never retried and `isRetryable()` is false. Catch it before
  `InsufficientCreditsException`.
- Four new conformance cases (106 in all), a drift guard that covers `api_budget`, and the README section "Credits, API
  budget and limits" with what a program should do for each refusal: stop, and report it to its user.

#### Developer experience round

- Typed responses at every depth: 49 `final readonly` classes (`Finding`, `CitationEdge`, `Count` and so on) and 17
  enums (`Verdict`, `RunStatus`, `Mode`, `Branch`, `Section`, `Statute` and others). Enum accessors such as
  `Finding::verdictEnum()` keep the raw string on the property. Server-extensible enums have an `Unknown` case.
- A reader that never throws on an unexpected key: a new key or a wrong-typed value lands in `extra` at its depth,
  an explicit `null` is recorded in `nulls`, and `toArray()` and `json_encode()` re-emit the body, including `{}`.
- Helpers: `CitationCheck::isComplete()`, `count()` and `findingsByVerdict()`, `Finding::excerpt()` (cuts by code
  point), `DecisionSearchResult::hasMore()` and `nextPage()`.
- Drift guards: the golden example bodies, the conformance bodies and the first JSON block of each contract section
  must round-trip through the models, so a server change that the models miss fails a test.
- `RequestOptions` (per-call timeout, retries, headers and query) on every method, and as client defaults.
- Typed parameters: enums or strings for filters, `DateTimeInterface` or `YYYY-MM-DD` for dates. Wrong arguments the
  client can see (id count, `text` against `documentId`, a bad or inverted date range) throw `ValidationException`
  with the code `client_validation` before any request.
- `Klaracase::client($token)`, `Klaracase::factory()` and an immutable `Factory`, with `withLogger`, `withMiddleware`,
  `withHeader`, `withUserAgentSuffix` and more. `interface Client` is implemented by `Klaracase` and
  `Testing\FakeClient`.
- A `Transport` interface with an `HttpTransport` for PSR-18, a per-request timeout for Guzzle, and timeout detection
  along the exception chain.
- `ResponseMeta` carries response `headers`, `attempts` and `retriedFor`.
- Exceptions carry `headers`, `body`, typed extras (`candidates`, `successor`, `unit`, `cap`, `resetsAt`),
  `isRetryable()` and `toArray()`. The marker interface `KlaracaseThrowable` covers `KlaracaseException` and
  `ConfigurationException`.
- PSR-3 logging of retries and deprecations, with no token, header value or body.
- `decisions->searchAll()` and `decisions->citationsAll()` generators with a required, clamped `maxPages` (10 for
  search, 20 for citations).
- `citationCheckDocuments->upload()` reads a path or an `SplFileInfo`; `uploadBytes()` sends bytes;
  `waitUntilReady()` takes a receipt or an id; `citationChecks->createFromFile()` does upload, wait and check.
- `Testing\FakeClient`, `Testing\Fixtures`, `Testing\RecordingSleeper` and `Testing\FakeClock` for tests of your own
  code.
- Docblocks with `@throws` on every public method, a PHPStan-clean quick start in `tests/typing/consumer.php`
  analysed in CI, an architecture test, and README sections for the factory, request options, pagination, uploads,
  errors, logging, queue jobs, testing and Laravel.
- Tooling: `phpstan-strict-rules`, `phpstan-phpunit` and `phpstan-deprecation-rules`; PHPUnit in random order with
  strictness flags; `.gitattributes` with `export-ignore`; CI runs `composer validate --strict`, `composer audit`, a
  `--prefer-lowest` job and a concurrency group; a `composer check` script.

### Deprecated

- `CoverageRange::$sources` and `CoverageRange::$note` are marked `@deprecated Always empty since API 0.125.0.` in PHPDoc; both properties and their types remain intact.

### Docs

- Docs: credit period wording. Credits renew per credit period: the UTC calendar month for free organizations, the paid billing period for subscribers. Unused credits do not roll over. The docs said "calendar month" for every organization.

### Changed

- `composer.json` requires `psr/log` and a PSR-18 and PSR-17 implementation. The `conflict` entry is gone.
- Response objects no longer expose nested rows as plain arrays. Use the typed properties. `$response['key']` still
  works through `ArrayAccess` and is marked deprecated.
- A string given to `upload()` is a path and is read as a file. It was content before. Use `uploadBytes()` for bytes.
  Stream resources and PSR-7 streams are no longer accepted.
- Paging docs corrected: paging the same query within a credit period costs no extra credits, and a changed query,
  filter or mode is a new charge. `maxPages` stays required as a guard against a runaway walk.

### Deferred

- `DateTimeImmutable` accessors on date fields.
- A separate `klaracase/laravel` package. The README shows the service provider binding instead.

