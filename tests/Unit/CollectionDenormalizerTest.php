<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Symfony\Tests\Unit;

use DateTimeImmutable;
use DomainException;
use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\Symfony\Serializer\CollectionDenormalizer;
use EugeneErg\Collections\Symfony\Tests\Fixture\Cat;
use EugeneErg\Collections\Symfony\Tests\Fixture\Dates;
use EugeneErg\Collections\Symfony\Tests\Fixture\Dog;
use EugeneErg\Collections\Symfony\Tests\Fixture\Pets;
use EugeneErg\Collections\Symfony\Tests\Fixture\Scores;
use EugeneErg\Collections\Symfony\Tests\Fixture\Squads;
use EugeneErg\Collections\Symfony\Tests\Fixture\Status;
use EugeneErg\Collections\Symfony\Tests\Fixture\Statuses;
use EugeneErg\Collections\Symfony\Tests\Fixture\Tags;
use EugeneErg\Collections\Symfony\Tests\Fixture\Team;
use EugeneErg\Collections\Symfony\Tests\Fixture\Teams;
use EugeneErg\Collections\Symfony\Tests\Fixture\User;
use EugeneErg\Collections\Symfony\Tests\Fixture\Users;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\PropertyInfo\Extractor\ReflectionExtractor;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Exception\BadMethodCallException;
use Symfony\Component\Serializer\Exception\MissingConstructorArgumentsException;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Exception\PartialDenormalizationException;
use Symfony\Component\Serializer\Normalizer\ArrayDenormalizer;
use Symfony\Component\Serializer\Normalizer\BackedEnumNormalizer;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;

#[CoversClass(CollectionDenormalizer::class)]
final class CollectionDenormalizerTest extends TestCase
{
    private Serializer $serializer;

    protected function setUp(): void
    {
        $this->serializer = new Serializer(
            [new CollectionDenormalizer(), new BackedEnumNormalizer(), new DateTimeNormalizer(), new ArrayDenormalizer(), new ObjectNormalizer()],
            [new JsonEncoder()],
        );
    }

    public function testList(): void
    {
        $users = $this->serializer->deserialize('[{"name":"Ann"},{"name":"Bob"}]', Users::class, 'json');

        self::assertSameData([new User('Ann'), new User('Bob')], $users->toArray());
    }

    public function testRoundTrip(): void
    {
        $users = Users::of(new User('Ann'));

        self::assertSameData($users, $this->serializer->deserialize($this->serializer->serialize($users, 'json'), Users::class, 'json'));
    }

    public function testScalarMap(): void
    {
        $scores = $this->serializer->deserialize('{"ann":3,"bob":5}', Scores::class, 'json');

        self::assertSame(['ann' => 3, 'bob' => 5], $scores->toArray());
    }

    public function testSetOfEnums(): void
    {
        $statuses = $this->serializer->deserialize('["active","blocked","active"]', Statuses::class, 'json');

        self::assertSame([Status::Active, Status::Blocked], $statuses->toArray());
    }

    public function testElementsGoThroughOtherNormalizers(): void
    {
        $dates = $this->serializer->deserialize('["2026-12-03T10:00:00+00:00"]', Dates::class, 'json');

        self::assertSameData([new DateTimeImmutable('2026-12-03T10:00:00+00:00')], $dates->toArray());
    }

    public function testNestedCollections(): void
    {
        $teams = $this->serializer->deserialize('{"red":[{"name":"Ann"}],"blue":[]}', Teams::class, 'json');

        self::assertSameData(Users::of(new User('Ann')), $teams->get('red'));
        self::assertTrue($teams->get('blue')->isEmpty());
    }

    public function testCollectionInUnion(): void
    {
        $squads = $this->serializer->deserialize('[null,[{"name":"Ann"}]]', Squads::class, 'json');

        self::assertNull($squads->get(0));
        self::assertSameData(Users::of(new User('Ann')), $squads->get(1));
    }

    public function testUnionOfClassesTriesEach(): void
    {
        $pets = $this->serializer->deserialize('[{"meow":"m"},{"woof":"w"}]', Pets::class, 'json', [
            ObjectNormalizer::REQUIRE_ALL_PROPERTIES => true,
        ]);

        self::assertSameData([new Cat('m'), new Dog('w')], $pets->toArray());
    }

    public function testUnionOfClassesFailsWithPath(): void
    {
        try {
            $this->serializer->deserialize('[{"moo":1}]', Pets::class, 'json', [
                'deserialization_path' => 'pets',
            ]);
            self::fail('No exception.');
        } catch (NotNormalizableValueException $exception) {
            self::assertSame('pets[0]', $exception->getPath());
            self::assertSame('pets[0]: none of ' . Cat::class . ', ' . Dog::class . ' could be built from the data.', $exception->getMessage());
            self::assertSame([Cat::class, Dog::class], $exception->getExpectedTypes());
            self::assertNotNull($exception->getPrevious());
            self::assertFalse($exception->canUseMessageForUser());
            self::assertSame(0, $exception->getCode());
        }
    }

    public function testElementPathReachesOtherNormalizers(): void
    {
        try {
            $this->serializer->deserialize('["2026-12-03T10:00:00+00:00","not a date"]', Dates::class, 'json', ['deserialization_path' => 'dates']);
            self::fail('No exception.');
        } catch (NotNormalizableValueException $exception) {
            self::assertSame('dates[1]', $exception->getPath());
        }
    }

    public function testSingleClassFailureIsPassedOn(): void
    {
        $this->expectException(MissingConstructorArgumentsException::class);

        $this->serializer->deserialize('[{}]', Users::class, 'json');
    }

    public function testWrongScalarIsReportedByTheCollection(): void
    {
        try {
            $this->serializer->deserialize('{"ann":"three"}', Scores::class, 'json', ['deserialization_path' => 'scores']);
            self::fail('No exception.');
        } catch (NotNormalizableValueException $exception) {
            self::assertSame('scores', $exception->getPath());
            self::assertStringContainsString('expects int, got string', $exception->getMessage());
            self::assertSame(['array'], $exception->getExpectedTypes());
            self::assertSame('array', $exception->getCurrentType());
            self::assertInstanceOf(InvalidElementType::class, $exception->getPrevious());
            self::assertFalse($exception->canUseMessageForUser());
            self::assertSame(0, $exception->getCode());
        }
    }

    public function testNotIterableData(): void
    {
        try {
            $this->serializer->denormalize('Ann', Users::class);
            self::fail('No exception.');
        } catch (NotNormalizableValueException $exception) {
            self::assertNull($exception->getPath());
            self::assertSame('Hydration expects an array or other iterable to build ' . Users::class . ', got string.', $exception->getMessage());
            self::assertSame('string', $exception->getCurrentType());
        }
    }

    public function testNestedNotIterableDataKeepsPath(): void
    {
        $this->expectException(NotNormalizableValueException::class);
        $this->expectExceptionMessage('[red] expects');

        $this->serializer->deserialize('{"red":5}', Teams::class, 'json');
    }

    public function testInvariantsAreNotHidden(): void
    {
        $this->expectException(DomainException::class);

        $this->serializer->deserialize('["php",""]', Tags::class, 'json');
    }

    public function testCollectionInsideObject(): void
    {
        $team = $this->serializer->deserialize('{"name":"red","members":[{"name":"Ann"}]}', Team::class, 'json');

        self::assertSameData(Users::of(new User('Ann')), $team->members);
    }

    public function testErrorsAreCollectedLikeAnyOtherField(): void
    {
        $serializer = new Serializer([new CollectionDenormalizer(), new ObjectNormalizer(propertyTypeExtractor: new ReflectionExtractor())], [new JsonEncoder()]);

        try {
            $serializer->deserialize('{"name":"red","members":5}', Team::class, 'json', [
                DenormalizerInterface::COLLECT_DENORMALIZATION_ERRORS => true,
            ]);
            self::fail('No exception.');
        } catch (PartialDenormalizationException $exception) {
            self::assertSame(['members'], array_map(static fn(NotNormalizableValueException $error): ?string => $error->getPath(), $exception->getErrors()));
        }
    }

    public function testSupports(): void
    {
        $denormalizer = new CollectionDenormalizer();

        self::assertTrue($denormalizer->supportsDenormalization([], Users::class));
        self::assertTrue($denormalizer->supportsDenormalization('anything', Scores::class));
        self::assertFalse($denormalizer->supportsDenormalization([], User::class));
        self::assertFalse($denormalizer->supportsDenormalization([], stdClass::class));
        self::assertSame(['object' => true], $denormalizer->getSupportedTypes(null));
    }

    public function testNeedsDenormalizer(): void
    {
        $this->expectException(BadMethodCallException::class);

        (new CollectionDenormalizer())->denormalize([], Users::class);
    }

    /**
     * Same classes and values; objects built by the serializer are never the same instances.
     */
    private static function assertSameData(mixed $expected, mixed $actual): void
    {
        self::assertSame(serialize($expected), serialize($actual));
    }
}
