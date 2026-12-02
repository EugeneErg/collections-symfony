<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Symfony\Tests\Fixture;

enum Status: string
{
    case Active = 'active';
    case Blocked = 'blocked';
}
