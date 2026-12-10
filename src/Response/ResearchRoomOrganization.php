<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * Organization that holds a research room.
 */
final readonly class ResearchRoomOrganization implements Model
{
    use Wire;

    /**
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?string $name = null,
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
            name: $r->string('name'),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
