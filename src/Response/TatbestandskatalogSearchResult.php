<?php

declare(strict_types=1);

namespace Klaracase\Response;

use ArrayAccess;

/**
 * Answer of GET /reference-values/tatbestandskatalog: KBA Tatbestandskatalog search results. Free (0 credits).
 *
 * @implements ArrayAccess<string, mixed>
 */
final readonly class TatbestandskatalogSearchResult implements Model, ArrayAccess
{
    use Wire;
    use ReadsAsArray;

    /**
     * @return list<string>
     */
    private static function mapKeys(): array
    {
        return ['ignored_parameters'];
    }

    /**
     * @param list<TatbestandskatalogEntry>|null $entries
     * @param array<string, mixed>|null $ignored_parameters
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?array $entries = null,
        public ?int $total_returned = null,
        public ?bool $has_more = null,
        public ?string $as_of = null,
        public ?TatbestandskatalogFilters $filters_applied = null,
        public ?TatbestandskatalogSource $source = null,
        public ?string $api_version = null,
        public ?string $changelog_url = null,
        public ?Credits $credits = null,
        public ?array $ignored_parameters = null,
        public ResponseMeta $meta = new ResponseMeta(200, null, 0.0),
        public array $extra = [],
        public array $nulls = [],
    ) {
    }

    /**
     * @param array<array-key, mixed> $data A decoded JSON object.
     */
    public static function fromArray(array $data, ?ResponseMeta $meta = null): self
    {
        $r = new Reader($data);

        return new self(
            entries: $r->listOf('entries', TatbestandskatalogEntry::class),
            total_returned: $r->int('total_returned'),
            has_more: $r->bool('has_more'),
            as_of: $r->string('as_of'),
            filters_applied: $r->object('filters_applied', TatbestandskatalogFilters::class),
            source: $r->object('source', TatbestandskatalogSource::class),
            api_version: $r->string('api_version'),
            changelog_url: $r->string('changelog_url'),
            credits: $r->object('credits', Credits::class),
            ignored_parameters: $r->map('ignored_parameters'),
            meta: $meta ?? new ResponseMeta(200, null, 0.0),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
