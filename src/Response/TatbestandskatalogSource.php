<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * Source metadata and attribution for the KBA Tatbestandskatalog.
 */
final readonly class TatbestandskatalogSource implements Model
{
    use Wire;

    /**
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?string $name = null,
        public ?string $catalogue = null,
        public ?string $edition = null,
        public ?string $as_of = null,
        public ?string $attribution = null,
        public ?string $url = null,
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
            name: $r->string('name'),
            catalogue: $r->string('catalogue'),
            edition: $r->string('edition'),
            as_of: $r->string('as_of'),
            attribution: $r->string('attribution'),
            url: $r->string('url'),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
