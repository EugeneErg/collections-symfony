<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Symfony\Tests\Fixture;

use EugeneErg\Collections\ImmutableList;

/**
 * @extends ImmutableList<Users|null>
 */
final readonly class Squads extends ImmutableList
{
    protected const TYPE = [Users::class, 'null'];
}
