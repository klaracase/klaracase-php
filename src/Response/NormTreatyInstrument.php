<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * Publishing or amending instrument of an interstate treaty edition.
 */
final readonly class NormTreatyInstrument implements Model
{
    use Wire;

    /**
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?string $title = null,
        public ?string $signed_on = null,
        public ?string $signed_note = null,
        public ?string $gazette_reference = null,
        public ?string $gazette_note = null,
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
            title: $r->string('title'),
            signed_on: $r->string('signed_on'),
            signed_note: $r->string('signed_note'),
            gazette_reference: $r->string('gazette_reference'),
            gazette_note: $r->string('gazette_note'),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
