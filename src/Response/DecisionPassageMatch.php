<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * One verbatim passage located locally inside a decision for a `passages_for` claim.
 */
final readonly class DecisionPassageMatch implements Model
{
    use Wire;

    /**
     * @param list<string>|null $matched_terms
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?int $rn_start = null,
        public ?int $rn_end = null,
        public ?string $section = null,
        public ?string $excerpt = null,
        public ?array $matched_terms = null,
        public ?string $match_strength = null,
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
            rn_start: $r->int('rn_start'),
            rn_end: $r->int('rn_end'),
            section: $r->string('section'),
            excerpt: $r->string('excerpt'),
            matched_terms: $r->strings('matched_terms'),
            match_strength: $r->string('match_strength'),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
