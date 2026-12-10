<?php

declare(strict_types=1);

namespace Klaracase\Response;

use Klaracase\Enum\ArtifactType;
use Klaracase\Enum\Confidence;

/**
 * One administrative guidance row in a cross-type search result.
 */
final readonly class GuidanceHit implements Model
{
    use Wire;

    /**
     * @param list<Snippet>|null $snippets
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?string $id = null,
        public ?string $artifact_type = null,
        public ?string $title = null,
        public ?string $snippet = null,
        public ?array $snippets = null,
        public ?string $chunk_title = null,
        public ?string $rn_range = null,
        public ?string $fundstelle = null,
        public ?string $abbreviation = null,
        public ?string $issuer = null,
        public ?string $guidance_kind = null,
        public ?string $subject_area = null,
        public ?string $corpus_url = null,
        public ?string $source_url = null,
        public ?string $confidence = null,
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
            id: $r->string('id'),
            artifact_type: $r->string('artifact_type'),
            title: $r->string('title'),
            snippet: $r->string('snippet'),
            snippets: $r->listOf('snippets', Snippet::class),
            chunk_title: $r->string('chunk_title'),
            rn_range: $r->string('rn_range'),
            fundstelle: $r->string('fundstelle'),
            abbreviation: $r->string('abbreviation'),
            issuer: $r->string('issuer'),
            guidance_kind: $r->string('guidance_kind'),
            subject_area: $r->string('subject_area'),
            corpus_url: $r->string('corpus_url'),
            source_url: $r->string('source_url'),
            confidence: $r->string('confidence'),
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

    /**
     * `$confidence` as an enum: null when absent, Unknown when the value is new to this SDK version. The raw string stays on the property.
     */
    public function confidenceEnum(): ?Confidence
    {
        return Confidence::fromWire($this->confidence);
    }
}
