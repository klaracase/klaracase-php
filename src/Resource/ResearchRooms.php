<?php

declare(strict_types=1);

namespace Klaracase\Resource;

use Klaracase\Exception\KlaracaseException;
use Klaracase\Exception\ValidationException;
use Klaracase\Http\Request;
use Klaracase\RequestOptions;
use Klaracase\Response\ResearchRoom;

/**
 * Maps of decisions, norms and administrative guidance on one question.
 */
final class ResearchRooms extends AbstractResource
{
    /**
     * Create or preview a research room. Send with `$confirmed: false` (or null) for a free preview; `$confirmed: true` stores the room.
     *
     * @param non-empty-string $question The question the room answers (3 to 500 characters).
     * @param list<string>|null $sources 1 to 40 sources of the room (decisions, norms and guidance texts).
     * @param string|null $name Optional title the user typed for the room.
     * @param list<array<string, mixed>>|null $connections At most 120 connections between sources (`from`, `to`, `kind`, optional `reason_code`).
     * @param string|null $order How the room orders its sources (e.g. `time`, `court`, `group`).
     * @param list<array<string, mixed>>|null $groups Lines of case law, at most 12 (`id`, optional `lead`, `members`).
     * @param string|null $curate `passed` (default: you pass connections) or `auto` (Klaracase selects sources).
     * @param bool|null $confirmed false (default) for a free preview that stores nothing; true to store the room.
     * @param string|null $projectId Optional workspace project UUID to link this room to.
     * @param RequestOptions|null $options Timeout, retries, extra headers and query for this call.
     *
     * @throws ValidationException With code `client_validation` when `$question` is empty.
     * @throws KlaracaseException On an API error or when no answer arrives.
     */
    public function create(
        string $question,
        ?array $sources = null,
        ?string $name = null,
        ?array $connections = null,
        ?string $order = null,
        ?array $groups = null,
        ?string $curate = null,
        ?bool $confirmed = null,
        ?string $projectId = null,
        ?RequestOptions $options = null,
    ): ResearchRoom {
        if (trim($question) === '') {
            throw ValidationException::client('`question` must not be empty.');
        }

        $json = ['question' => $question];
        if ($sources !== null) {
            $json['sources'] = array_values($sources);
        }
        if ($name !== null) {
            $json['name'] = $name;
        }
        if ($connections !== null) {
            $json['connections'] = array_values($connections);
        }
        if ($order !== null) {
            $json['order'] = $order;
        }
        if ($groups !== null) {
            $json['groups'] = array_values($groups);
        }
        if ($curate !== null) {
            $json['curate'] = $curate;
        }
        if ($confirmed !== null) {
            $json['confirmed'] = $confirmed;
        }
        if ($projectId !== null) {
            $json['project_id'] = $projectId;
        }

        $response = $this->call(new Request('POST', '/research-rooms', json: $json), $options);

        return ResearchRoom::fromArray($response->body, $response->meta);
    }
}
