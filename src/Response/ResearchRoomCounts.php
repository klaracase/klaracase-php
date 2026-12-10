<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * Counts of sources and connections in a research room.
 */
final readonly class ResearchRoomCounts implements Model
{
    use Wire;

    /**
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?int $sources_passed = null,
        public ?int $decisions = null,
        public ?int $norms = null,
        public ?int $guidance = null,
        public ?int $sources_dropped = null,
        public ?int $connections_passed = null,
        public ?int $connections_kept = null,
        public ?int $connections_dropped = null,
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
            sources_passed: $r->int('sources_passed'),
            decisions: $r->int('decisions'),
            norms: $r->int('norms'),
            guidance: $r->int('guidance'),
            sources_dropped: $r->int('sources_dropped'),
            connections_passed: $r->int('connections_passed'),
            connections_kept: $r->int('connections_kept'),
            connections_dropped: $r->int('connections_dropped'),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
