<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * A pointer-only procedural-outcome disclosure for a decision whose Rechtsmittel was decided in a later corpus decision.
 */
final readonly class ProceduralOutcome implements Model
{
    use Wire;

    /**
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?string $state = null,
        public ?string $pointer_de = null,
        public ?string $rechtsmittel_outcome = null,
        public ?string $outcome_source = null,
        public ?string $outcome_evidence = null,
        public ?ProceduralOutcomeDecidedBy $decided_by = null,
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
            state: $r->string('state'),
            pointer_de: $r->string('pointer_de'),
            rechtsmittel_outcome: $r->string('rechtsmittel_outcome'),
            outcome_source: $r->string('outcome_source'),
            outcome_evidence: $r->string('outcome_evidence'),
            decided_by: $r->object('decided_by', ProceduralOutcomeDecidedBy::class),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
