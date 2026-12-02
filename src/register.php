<?php

declare(strict_types=1);

// Loaded by Composer's autoloader: dump() shows collection elements without any configuration.
// The same list as CollectionCaster::CASTERS, written out so that the caster class itself is only
// loaded when something is dumped (CollectionCasterTest checks the two lists match).

use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use EugeneErg\Collections\ImmutableSet;
use EugeneErg\Collections\Symfony\VarDumper\CollectionCaster;
use Symfony\Component\VarDumper\Cloner\AbstractCloner;

if (class_exists(AbstractCloner::class)) {
    AbstractCloner::$defaultCasters = [
        ImmutableList::class => [CollectionCaster::class, 'cast'],
        ImmutableMap::class => [CollectionCaster::class, 'cast'],
        ImmutableSet::class => [CollectionCaster::class, 'cast'],
    ] + AbstractCloner::$defaultCasters;
}
