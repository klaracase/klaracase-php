<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * The Land portal copy from which the served interstate treaty text was read.
 */
final readonly class NormTreatyServedCopy implements Model
{
    use Wire;

    /**
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?string $state_code = null,
        public ?string $pinned_as = null,
        public ?string $source_url = null,
        public ?string $retrieved_at = null,
        public ?string $valid_from = null,
        public ?string $valid_to = null,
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
            state_code: $r->string('state_code'),
            pinned_as: $r->string('pinned_as'),
            source_url: $r->string('source_url'),
            retrieved_at: $r->string('retrieved_at'),
            valid_from: $r->string('valid_from'),
            valid_to: $r->string('valid_to'),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
