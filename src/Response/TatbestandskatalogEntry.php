<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * One entry of the KBA Bundeseinheitlicher Tatbestandskatalog (BT-KAT-OWI).
 */
final readonly class TatbestandskatalogEntry implements Model
{
    use Wire;

    /**
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?string $tbnr = null,
        public ?string $text = null,
        public int|float|null $regelsatz_eur = null,
        public ?string $unit = null,
        public ?string $points = null,
        public ?string $driving_ban = null,
        public ?string $probation_category = null,
        public ?string $norms = null,
        public ?string $bkat = null,
        public ?string $table = null,
        public ?string $qualifier = null,
        public ?string $valid_from = null,
        public ?string $valid_to = null,
        public ?string $attribution = null,
        public ?string $source_url = null,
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
            tbnr: $r->string('tbnr'),
            text: $r->string('text'),
            regelsatz_eur: $r->number('regelsatz_eur'),
            unit: $r->string('unit'),
            points: $r->string('points'),
            driving_ban: $r->string('driving_ban'),
            probation_category: $r->string('probation_category'),
            norms: $r->string('norms'),
            bkat: $r->string('bkat'),
            table: $r->string('table'),
            qualifier: $r->string('qualifier'),
            valid_from: $r->string('valid_from'),
            valid_to: $r->string('valid_to'),
            attribution: $r->string('attribution'),
            source_url: $r->string('source_url'),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
