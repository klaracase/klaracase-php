<?php

declare(strict_types=1);

namespace Klaracase\Response;

use ArrayAccess;
use Klaracase\Exception\ResponseShapeException;

/**
 * Answer of POST /research-rooms: a research room preview or stored room.
 *
 * @implements ArrayAccess<string, mixed>
 */
final readonly class ResearchRoom implements Model, ArrayAccess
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
     * @param list<ResearchRoomDroppedConnection>|null $dropped_connections
     * @param list<string>|null $unknown_sources
     * @param list<string>|null $not_room_sources
     * @param array<string, mixed>|null $ignored_parameters
     * @param array<string, mixed> $extra Keys this class does not model; kept so they survive a round trip.
     * @param list<string> $nulls Modelled keys that arrived as an explicit JSON null.
     */
    public function __construct(
        public string $status,
        public ?ResearchRoomOrganization $organization = null,
        public ?string $question = null,
        public ?string $name = null,
        public ?ResearchRoomCounts $counts = null,
        public ?array $dropped_connections = null,
        public ?array $unknown_sources = null,
        public ?array $not_room_sources = null,
        public ?ResearchRoomPrice $price = null,
        public ?string $next_step = null,
        public ?string $room_url = null,
        public ?string $room_id = null,
        public ?bool $created = null,
        public ?string $paid_with = null,
        public ?ResearchRoomAllowance $allowance = null,
        public ?string $failure = null,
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
        $status = $r->string('status');
        if ($status === null) {
            throw ResponseShapeException::missing(self::class, 'status', $meta);
        }

        return new self(
            status: $status,
            organization: $r->object('organization', ResearchRoomOrganization::class),
            question: $r->string('question'),
            name: $r->string('name'),
            counts: $r->object('counts', ResearchRoomCounts::class),
            dropped_connections: $r->listOf('dropped_connections', ResearchRoomDroppedConnection::class),
            unknown_sources: $r->strings('unknown_sources'),
            not_room_sources: $r->strings('not_room_sources'),
            price: $r->object('price', ResearchRoomPrice::class),
            next_step: $r->string('next_step'),
            room_url: $r->string('room_url'),
            room_id: $r->string('room_id'),
            created: $r->bool('created'),
            paid_with: $r->string('paid_with'),
            allowance: $r->object('allowance', ResearchRoomAllowance::class),
            failure: $r->string('failure'),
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
     * Whether this answer is a free preview.
     */
    public function isPreview(): bool
    {
        return $this->status === 'preview';
    }

    /**
     * Whether this room is stored and ready to view.
     */
    public function isReady(): bool
    {
        return $this->status === 'ready';
    }
}
