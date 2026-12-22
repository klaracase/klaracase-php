<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * Another edition of the same interstate treaty work.
 */
final readonly class NormTreatyOtherEdition implements Model
{
    use Wire;

    /**
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?string $edition = null,
        public ?string $label = null,
        public ?string $in_force_from = null,
        public ?string $in_force_until = null,
        public ?string $lifecycle = null,
        public ?bool $holds_provision = null,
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
            edition: $r->string('edition'),
            label: $r->string('label'),
            in_force_from: $r->string('in_force_from'),
            in_force_until: $r->string('in_force_until'),
            lifecycle: $r->string('lifecycle'),
            holds_provision: $r->bool('holds_provision'),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
