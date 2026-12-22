<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * Interstate treaty (Staatsvertrag) work identity.
 */
final readonly class NormTreatyWork implements Model
{
    use Wire;

    /**
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?string $key = null,
        public ?string $title = null,
        public ?string $abbreviation = null,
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
            key: $r->string('key'),
            title: $r->string('title'),
            abbreviation: $r->string('abbreviation'),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
