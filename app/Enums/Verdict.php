<?php

namespace App\Enums;

enum Verdict: string
{
    case Confirmed = 'confirmed';
    case Inconclusive = 'inconclusive';
    case FalsePositive = 'false_positive';
}
