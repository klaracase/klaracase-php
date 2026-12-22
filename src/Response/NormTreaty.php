<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * Interstate treaty (Staatsvertrag) disclosure block on GET /norms/{reference}. Absent on federal and EU norms.
 */
final readonly class NormTreaty implements Model
{
    use Wire;

    /**
     * @param list<NormTreatyOtherEdition>|null $other_editions
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?string $key = null,
        public ?string $version_key = null,
        public ?NormTreatyWork $work = null,
        public ?NormTreatyEdition $edition = null,
        public ?string $edition_selected_by = null,
        public ?string $date_used = null,
        public ?NormTreatyVersion $version = null,
        public ?array $other_editions = null,
        public ?NormTreatyServedCopy $served_copy = null,
        public ?string $reading = null,
        public ?string $reading_notice = null,
        public ?string $implementing_laws_note = null,
        public ?bool $wording_uncertain = null,
        public ?string $wording_note = null,
        public ?string $provision_note = null,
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
            version_key: $r->string('version_key'),
            work: $r->object('work', NormTreatyWork::class),
            edition: $r->object('edition', NormTreatyEdition::class),
            edition_selected_by: $r->string('edition_selected_by'),
            date_used: $r->string('date_used'),
            version: $r->object('version', NormTreatyVersion::class),
            other_editions: $r->listOf('other_editions', NormTreatyOtherEdition::class),
            served_copy: $r->object('served_copy', NormTreatyServedCopy::class),
            reading: $r->string('reading'),
            reading_notice: $r->string('reading_notice'),
            implementing_laws_note: $r->string('implementing_laws_note'),
            wording_uncertain: $r->bool('wording_uncertain'),
            wording_note: $r->string('wording_note'),
            provision_note: $r->string('provision_note'),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
