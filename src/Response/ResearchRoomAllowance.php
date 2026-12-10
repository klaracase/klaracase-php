<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * Plan room allowance for research rooms.
 */
final readonly class ResearchRoomAllowance implements Model
{
    use Wire;

    /**
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?int $included = null,
        public ?int $used = null,
        public ?int $left = null,
        public ?string $period = null,
        public ?int $next_room_credits = null,
        public ?int $price_after = null,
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
            included: $r->int('included'),
            used: $r->int('used'),
            left: $r->int('left'),
            period: $r->string('period'),
            next_room_credits: $r->int('next_room_credits'),
            price_after: $r->int('price_after'),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
