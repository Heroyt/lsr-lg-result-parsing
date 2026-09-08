<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Enums;

enum Comparison
{
    case GREATER;
    case LESS;
    case EQUAL;
    case NOT_EQUAL;
    case GREATER_EQUAL;
    case LESS_EQUAL;
}
