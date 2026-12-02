<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Symfony\Tests\Unit;

use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use EugeneErg\Collections\ImmutableSet;
use EugeneErg\Collections\Symfony\Tests\Fixture\Scores;
use EugeneErg\Collections\Symfony\Tests\Fixture\Status;
use EugeneErg\Collections\Symfony\Tests\Fixture\Statuses;
use EugeneErg\Collections\Symfony\Tests\Fixture\User;
use EugeneErg\Collections\Symfony\Tests\Fixture\Users;
use EugeneErg\Collections\Symfony\VarDumper\CollectionCaster;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\VarDumper\Cloner\AbstractCloner;
use Symfony\Component\VarDumper\Cloner\Stub;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\CliDumper;

#[CoversClass(CollectionCaster::class)]
final class CollectionCasterTest extends TestCase
{
    public function testRegisteredByAutoloader(): void
    {
        foreach (CollectionCaster::CASTERS as $class => $caster) {
            self::assertSame($caster, AbstractCloner::$defaultCasters[$class] ?? null);
        }
    }

    public function testRegisterPutsCastersFirstAndKeepsOthers(): void
    {
        $before = AbstractCloner::$defaultCasters;
        AbstractCloner::$defaultCasters = ['Foo' => ['Bar', 'baz'], ImmutableList::class => ['Old', 'cast']];

        try {
            CollectionCaster::register();
            $after = self::casters();
        } finally {
            AbstractCloner::$defaultCasters = $before;
        }

        self::assertSame([ImmutableList::class, ImmutableMap::class, ImmutableSet::class, 'Foo'], array_keys($after));
        self::assertSame([CollectionCaster::class, 'cast'], $after[ImmutableList::class] ?? null);
    }

    public function testCast(): void
    {
        self::assertSame(
            ["\0~\0count" => 2, "\0~\0items" => [1, 2]],
            CollectionCaster::cast(ImmutableList::of(1, 2), ['raw' => 'x'], new Stub(), false),
        );
    }

    public function testDumpShowsElementsOnly(): void
    {
        $dump = self::dump(Users::of(new User('Ann')));

        self::assertStringContainsString('count: 1', $dump);
        self::assertStringContainsString('"Ann"', $dump);
        self::assertStringNotContainsString('hashes', $dump);
    }

    public function testDumpMapAndSet(): void
    {
        self::assertStringContainsString('"ann" => 3', self::dump(Scores::fromIterable(['ann' => 3])));
        self::assertStringContainsString('elements: array:1', self::dump(Statuses::of(Status::Active)));
    }

    /**
     * @return array<mixed>
     */
    private static function casters(): array
    {
        return AbstractCloner::$defaultCasters;
    }

    private static function dump(mixed $value): string
    {
        return (string) (new CliDumper())->dump((new VarCloner())->cloneVar($value), true);
    }
}
