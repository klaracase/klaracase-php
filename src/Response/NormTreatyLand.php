<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * Participating Land entry for an interstate treaty edition: in-force date, approval law and Land gazette citation.
 */
final readonly class NormTreatyLand implements Model
{
    use Wire;

    /**
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?string $state_code = null,
        public ?string $in_force_from = null,
        public ?string $approval = null,
        public ?string $gazette_reference = null,
        public ?string $notice = null,
        public ?string $status = null,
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
            in_force_from: $r->string('in_force_from'),
            approval: $r->string('approval'),
            gazette_reference: $r->string('gazette_reference'),
            notice: $r->string('notice'),
            status: $r->string('status'),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
