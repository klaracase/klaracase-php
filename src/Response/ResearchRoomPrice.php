<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * Price details of creating or previewing a research room.
 */
final readonly class ResearchRoomPrice implements Model
{
    use Wire;

    /**
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?int $credits = null,
        public ?bool $covered_by_plan = null,
        public ?bool $already_held = null,
        public ?bool $sources_included = null,
        public ?ResearchRoomAllowance $allowance = null,
        public ?string $says = null,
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
            credits: $r->int('credits'),
            covered_by_plan: $r->bool('covered_by_plan'),
            already_held: $r->bool('already_held'),
            sources_included: $r->bool('sources_included'),
            allowance: $r->object('allowance', ResearchRoomAllowance::class),
            says: $r->string('says'),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
