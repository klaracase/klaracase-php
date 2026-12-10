<?php

declare(strict_types=1);

namespace Klaracase\Resource;

use Klaracase\Exception\KlaracaseException;
use Klaracase\Http\Path;
use Klaracase\Http\Request;
use Klaracase\RequestOptions;
use Klaracase\Response\Guidance as GuidanceResponse;

/**
 * German administrative guidance texts (BMF letters, Richtlinien like EStR, UStAE).
 */
final class Guidance extends AbstractResource
{
    /**
     * Read one German administrative guidance text. Costs 1 credit (set index without section is free).
     *
     * @param string $reference Guidance citation, for example `R 4.5 EStR` or a BMF letter citation.
     * @param string|null $section Optional anchor inside a set the reference names whole, for example `R 4.5`.
     * @param int<500, max>|null $maxChars Maximum characters of text to return (default 40,000, minimum 500).
     * @param RequestOptions|null $options Timeout, retries, extra headers and query for this call.
     *
     * @throws KlaracaseException On an API error or when no answer arrives.
     */
    public function get(
        string $reference,
        ?string $section = null,
        ?int $maxChars = null,
        ?RequestOptions $options = null,
    ): GuidanceResponse {
        $response = $this->call(new Request('GET', '/guidance/' . Path::segment($reference), [
            'section' => $section,
            'max_chars' => $maxChars,
        ]), $options);

        return GuidanceResponse::fromArray($response->body, $response->meta);
    }
}
