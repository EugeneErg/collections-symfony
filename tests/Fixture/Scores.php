<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Symfony\Tests\Fixture;

use EugeneErg\Collections\ImmutableMap;

/**
 * @extends ImmutableMap<string, int>
 */
final readonly class Scores extends ImmutableMap
{
    protected const KEY_TYPE = 'string';
    protected const VALUE_TYPE = 'int';
}
