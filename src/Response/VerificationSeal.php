<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * Zero-PII public verification seal attached to a citation check run when `issue_seal` is true.
 */
final readonly class VerificationSeal implements Model
{
    use Wire;

    /**
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?string $seal_id = null,
        public ?string $verify_url = null,
        public ?string $mode = null,
        public ?string $mode_label = null,
        public ?string $document_sha256 = null,
        public ?string $corpus_snapshot_date = null,
        public ?string $issued_at = null,
        public ?int $total_citations = null,
        public ?int $verified_count = null,
        public ?int $not_found_count = null,
        public ?int $flagged_count = null,
        public ?string $scope_disclosure = null,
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
            seal_id: $r->string('seal_id'),
            verify_url: $r->string('verify_url'),
            mode: $r->string('mode'),
            mode_label: $r->string('mode_label'),
            document_sha256: $r->string('document_sha256'),
            corpus_snapshot_date: $r->string('corpus_snapshot_date'),
            issued_at: $r->string('issued_at'),
            total_citations: $r->int('total_citations'),
            verified_count: $r->int('verified_count'),
            not_found_count: $r->int('not_found_count'),
            flagged_count: $r->int('flagged_count'),
            scope_disclosure: $r->string('scope_disclosure'),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
