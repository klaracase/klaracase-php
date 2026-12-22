<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * Amending treaty associated with an interstate treaty edition.
 */
final readonly class NormTreatyRelatedInstrument implements Model
{
    use Wire;

    /**
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?string $title = null,
        public ?string $signed = null,
        public ?string $in_force_from = null,
        public ?string $note = null,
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
            signed: $r->string('signed'),
            in_force_from: $r->string('in_force_from'),
            note: $r->string('note'),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
