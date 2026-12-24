<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * Local lexical passage matches for one claim passed in `passages_for` on GET /decisions/{id}.
 */
final readonly class DecisionPassageClaimMatch implements Model
{
    use Wire;

    /**
     * @param list<DecisionPassageMatch>|null $matches
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?string $claim = null,
        public ?array $matches = null,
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
            claim: $r->string('claim'),
            matches: $r->listOf('matches', DecisionPassageMatch::class),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
