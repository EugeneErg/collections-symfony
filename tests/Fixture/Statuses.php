<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Symfony\Tests\Fixture;

use EugeneErg\Collections\ImmutableSet;

/**
 * @extends ImmutableSet<Status>
 */
final readonly class Statuses extends ImmutableSet
{
    protected const TYPE = Status::class;
}
