<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * Filters applied to a KBA Tatbestandskatalog search.
 */
final readonly class TatbestandskatalogFilters implements Model
{
    use Wire;

    /**
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?string $tbnr = null,
        public ?string $query = null,
        public ?string $as_of = null,
        public ?int $limit = null,
        public array $extra = [],
        public array $nulls = [],
    ) {
    }

    /**
     * @param array<array-key, mixed> $data A decoded JSON object.
     */
    public static function fromArray(array $data): self
    {
        $r = new Reader($data);

        return new self(
            tbnr: $r->string('tbnr'),
            query: $r->string('query'),
            as_of: $r->string('as_of'),
            limit: $r->int('limit'),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
