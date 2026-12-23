<?php

namespace App\Enums;

/** Item groups. Add a case (and its items) to support new kinds of inventory objects. */
enum ItemCategory: string
{
    case Fruit = 'fruit';
}
