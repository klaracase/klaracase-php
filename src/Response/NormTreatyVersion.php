<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * Date slice of the served interstate treaty version.
 */
final readonly class NormTreatyVersion implements Model
{
    use Wire;

    /**
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?string $from = null,
        public ?string $until = null,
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
            from: $r->string('from'),
            until: $r->string('until'),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
