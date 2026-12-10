<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * Which version of the administrative guidance text was served.
 */
final readonly class GuidanceVersion implements Model
{
    use Wire;

    /**
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?string $id = null,
        public ?string $source_fetched_at = null,
        public ?string $text_held_from = null,
        public ?string $text_held_until = null,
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
            id: $r->string('id'),
            source_fetched_at: $r->string('source_fetched_at'),
            text_held_from: $r->string('text_held_from'),
            text_held_until: $r->string('text_held_until'),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
