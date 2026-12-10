<?php

declare(strict_types=1);

namespace Klaracase\Enum;

/**
 * Section to search in a cross-type search.
 */
enum SearchType: string
{
    case Laws = 'laws';
    case Decisions = 'decisions';
    case Guidance = 'guidance';
}
