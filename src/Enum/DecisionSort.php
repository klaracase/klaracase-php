<?php

declare(strict_types=1);

namespace Klaracase\Enum;

/**
 * Result ordering for decision searches.
 */
enum DecisionSort: string
{
    case Relevance = 'relevance';
    case MostCited = 'most_cited';

    /**
     * Null when absent or not known to this SDK version. The raw string stays on the property.
     */
    public static function fromWire(?string $value): ?self
    {
        return $value === null ? null : self::tryFrom($value);
    }
}
