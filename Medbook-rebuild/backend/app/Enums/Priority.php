<?php

namespace App\Enums;

/** A higher number is served first. */
enum Priority: int
{
    case Normal = 1;
    case Priority = 2;
    case Emergency = 3;
}
