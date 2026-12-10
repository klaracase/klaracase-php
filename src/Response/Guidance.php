<?php

declare(strict_types=1);

namespace Klaracase\Response;

use ArrayAccess;
use Klaracase\Enum\ArtifactType;
use Klaracase\Exception\ResponseShapeException;

/**
 * Answer of GET /guidance/{reference}: one German administrative guidance text. Costs 1 credit.
 *
 * @implements ArrayAccess<string, mixed>
 */
final readonly class Guidance implements Model, ArrayAccess
{
    use Wire;
    use ReadsAsArray;

    /**
     * @return list<string>
     */
    private static function mapKeys(): array
    {
        return ['ignored_parameters'];
    }

    /**
     * @param array<string, mixed>|null $ignored_parameters
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public string $id,
        public ?string $artifact_type = null,
        public ?string $requested_reference = null,
        public ?string $fundstelle = null,
        public ?string $title = null,
        public ?string $abbreviation = null,
        public ?string $issuer = null,
        public ?string $guidance_kind = null,
        public ?string $issued_at = null,
        public ?string $reference_number = null,
        public ?string $gazette_cite = null,
        public ?string $subject_area = null,
        public ?string $subject_area_label = null,
        public ?string $valid_from = null,
        public ?string $lifecycle = null,
        public ?string $lifecycle_basis = null,
        public ?string $supersedes = null,
        public ?string $superseded_by = null,
        public ?string $source_url = null,
        public ?string $corpus_url = null,
        public ?string $attribution = null,
        public ?string $scope = null,
        public ?GuidanceSection $section = null,
        public ?string $text = null,
        public ?int $text_length = null,
        public ?bool $truncated = null,
        public ?GuidanceVersion $version = null,
        public ?GuidanceLinks $links = null,
        public ?string $api_version = null,
        public ?string $changelog_url = null,
        public ?Credits $credits = null,
        public ?array $ignored_parameters = null,
        public ResponseMeta $meta = new ResponseMeta(200, null, 0.0),
        public array $extra = [],
        public array $nulls = [],
    ) {
    }

    /**
     * @param array<array-key, mixed> $data A decoded JSON object.
     */
    public static function fromArray(array $data, ?ResponseMeta $meta = null): self
    {
        $r = new Reader($data);
        $id = $r->string('id');
        if ($id === null) {
            throw ResponseShapeException::missing(self::class, 'id', $meta);
        }

        return new self(
            id: $id,
            artifact_type: $r->string('artifact_type'),
            requested_reference: $r->string('requested_reference'),
            fundstelle: $r->string('fundstelle'),
            title: $r->string('title'),
            abbreviation: $r->string('abbreviation'),
            issuer: $r->string('issuer'),
            guidance_kind: $r->string('guidance_kind'),
            issued_at: $r->string('issued_at'),
            reference_number: $r->string('reference_number'),
            gazette_cite: $r->string('gazette_cite'),
            subject_area: $r->string('subject_area'),
            subject_area_label: $r->string('subject_area_label'),
            valid_from: $r->string('valid_from'),
            lifecycle: $r->string('lifecycle'),
            lifecycle_basis: $r->string('lifecycle_basis'),
            supersedes: $r->string('supersedes'),
            superseded_by: $r->string('superseded_by'),
            source_url: $r->string('source_url'),
            corpus_url: $r->string('corpus_url'),
            attribution: $r->string('attribution'),
            scope: $r->string('scope'),
            section: $r->object('section', GuidanceSection::class),
            text: $r->string('text'),
            text_length: $r->int('text_length'),
            truncated: $r->bool('truncated'),
            version: $r->object('version', GuidanceVersion::class),
            links: $r->object('links', GuidanceLinks::class),
            api_version: $r->string('api_version'),
            changelog_url: $r->string('changelog_url'),
            credits: $r->object('credits', Credits::class),
            ignored_parameters: $r->map('ignored_parameters'),
            meta: $meta ?? new ResponseMeta(200, null, 0.0),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }

    /**
     * `$artifact_type` as an enum: null when absent, Unknown when the value is new to this SDK version. The raw string stays on the property.
     */
    public function artifactTypeEnum(): ?ArtifactType
    {
        return ArtifactType::fromWire($this->artifact_type);
    }
}
