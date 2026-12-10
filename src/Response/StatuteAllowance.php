<?php

declare(strict_types=1);

namespace Klaracase\Response;

/**
 * Daily statute read allowance status.
 */
final readonly class StatuteAllowance implements Model
{
    use Wire;

    /**
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public ?int $remaining = null,
        public ?int $cap = null,
        public ?string $resets_at = null,
        public ?string $scope = null,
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
            remaining: $r->int('remaining'),
            cap: $r->int('cap'),
            resets_at: $r->string('resets_at'),
            scope: $r->string('scope'),
            extra: $r->rest(),
            nulls: $r->nulls(),
        );
    }
}
