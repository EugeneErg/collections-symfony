<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Symfony\VarDumper;

use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use EugeneErg\Collections\ImmutableSet;
use Symfony\Component\VarDumper\Caster\Caster;
use Symfony\Component\VarDumper\Cloner\AbstractCloner;
use Symfony\Component\VarDumper\Cloner\Stub;

/**
 * Makes dump(), the profiler and the debug toolbar show a collection's elements instead of its internals.
 *
 * Registered automatically when the package is installed (see register.php); call register() or pass
 * CASTERS to VarCloner::addCasters() if you build cloners yourself before the autoloader runs.
 */
final class CollectionCaster
{
    public const CASTERS = [
        ImmutableList::class => [self::class, 'cast'],
        ImmutableMap::class => [self::class, 'cast'],
        ImmutableSet::class => [self::class, 'cast'],
    ];

    private function __construct() {}

    /**
     * Adds the casters to every cloner created afterwards.
     */
    public static function register(): void
    {
        AbstractCloner::$defaultCasters = self::CASTERS + AbstractCloner::$defaultCasters;
    }

    /**
     * @param ImmutableList<covariant mixed>|ImmutableMap<covariant mixed, covariant mixed>|ImmutableSet<covariant mixed> $collection
     * @param array<array-key, mixed> $a the object's raw properties, replaced entirely
     *
     * @return array<string, mixed>
     */
    public static function cast(ImmutableList|ImmutableMap|ImmutableSet $collection, array $a, Stub $stub, bool $isNested): array
    {
        $cast = [];

        foreach ($collection->__debugInfo() as $key => $value) {
            $cast[Caster::PREFIX_VIRTUAL . $key] = $value;
        }

        return $cast;
    }
}
