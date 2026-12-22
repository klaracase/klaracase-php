<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * Edition details of an interstate treaty (Staatsvertrag).
 */
final readonly class NormTreatyEdition implements Model
{
    use Wire;

    /**
     * @param list<NormTreatyRelatedInstrument>|null $related_instruments
     * @param list<NormTreatyLand>|null $lands
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?string $key = null,
        public ?string $label = null,
        public ?string $official_title = null,
        public ?NormTreatyInstrument $instrument = null,
        public ?string $in_force_from = null,
        public ?string $in_force_until = null,
        public ?string $lifecycle = null,
        public ?NormTreatyStand $stand = null,
        public ?array $related_instruments = null,
        public ?array $lands = null,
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
            key: $r->string('key'),
            label: $r->string('label'),
            official_title: $r->string('official_title'),
            instrument: $r->object('instrument', NormTreatyInstrument::class),
            in_force_from: $r->string('in_force_from'),
            in_force_until: $r->string('in_force_until'),
            lifecycle: $r->string('lifecycle'),
            stand: $r->object('stand', NormTreatyStand::class),
            related_instruments: $r->listOf('related_instruments', NormTreatyRelatedInstrument::class),
            lands: $r->listOf('lands', NormTreatyLand::class),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
