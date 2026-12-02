<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Symfony\Tests\Fixture;

use DateTimeImmutable;
use EugeneErg\Collections\ImmutableList;

/**
 * @extends ImmutableList<DateTimeImmutable>
 */
final readonly class Dates extends ImmutableList
{
    protected const TYPE = DateTimeImmutable::class;
}
