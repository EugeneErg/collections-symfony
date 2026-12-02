<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Symfony\Serializer;

use EugeneErg\Collections\CollectionShape;
use EugeneErg\Collections\Exception\HydrationFailed;
use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\Hydrator;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use EugeneErg\Collections\ImmutableSet;
use EugeneErg\Collections\Type\InstanceOfType;
use EugeneErg\Collections\Type\Type;
use EugeneErg\Collections\Type\UnionType;
use Symfony\Component\Serializer\Exception\BadMethodCallException;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

/**
 * Builds ImmutableList, ImmutableMap and ImmutableSet subclasses with Symfony Serializer.
 *
 * Elements are denormalized by the serializer into the type the collection declares, nested
 * collections included; the collection is then built through its factory, so its types and
 * invariants are checked. Wrong data becomes a NotNormalizableValueException with the path.
 *
 * Register it before ObjectNormalizer, which would otherwise treat a collection as a plain object.
 */
final class CollectionDenormalizer implements DenormalizerInterface, DenormalizerAwareInterface
{
    use DenormalizerAwareTrait;

    /**
     * @param array<string, mixed> $context
     */
    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return CollectionShape::isCollection($type);
    }

    /**
     * @return array<string, bool>
     */
    public function getSupportedTypes(?string $format): array
    {
        // The answer depends on the class only, so the serializer may cache it.
        return ['object' => true];
    }

    /**
     * @param array<string, mixed> $context
     *
     * @throws ExceptionInterface
     */
    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): mixed
    {
        if (!isset($this->denormalizer)) {
            throw new BadMethodCallException('Please set a denormalizer before calling denormalize()!');
        }

        $path = $context['deserialization_path'] ?? '';
        $path = is_string($path) ? $path : '';

        try {
            /** @var class-string<ImmutableList<mixed>|ImmutableMap<mixed, mixed>|ImmutableSet<mixed>> $type supportsDenormalization() checked it */
            return Hydrator::hydrate(
                $type,
                $data,
                fn(mixed $raw, Type $expected, string $at): mixed => $this->element($raw, $expected, $at, $format, $context),
                $path,
            );
        } catch (HydrationFailed|InvalidElementType $exception) {
            throw NotNormalizableValueException::createForUnexpectedDataType($exception->getMessage(), $data, ['array'], $path === '' ? null : $path, false, 0, $exception);
        }
    }

    /**
     * @param array<string, mixed> $context
     *
     * @throws ExceptionInterface
     */
    private function element(mixed $raw, Type $expected, string $path, ?string $format, array $context): mixed
    {
        if ($expected->accepts($raw)) {
            return $raw;
        }

        $classes = self::classes($expected);

        if ($classes === []) {
            return $raw; // the collection reports the wrong type itself
        }

        $context['deserialization_path'] = $path;
        $last = null;

        foreach ($classes as $class) {
            try {
                return $this->denormalizer->denormalize($raw, $class, $format, $context);
            } catch (ExceptionInterface $exception) {
                $last = $exception;
            }
        }

        if (count($classes) === 1) {
            throw $last;
        }

        throw NotNormalizableValueException::createForUnexpectedDataType(
            sprintf('%s: none of %s could be built from the data.', $path, implode(', ', $classes)),
            $raw,
            $classes,
            $path,
            false,
            0,
            $last,
        );
    }

    /**
     * @return list<class-string>
     */
    private static function classes(Type $type): array
    {
        if ($type instanceof InstanceOfType) {
            return [$type->class];
        }

        if (!$type instanceof UnionType) {
            return [];
        }

        $classes = [];

        foreach ($type->types as $member) {
            array_push($classes, ...self::classes($member));
        }

        return $classes;
    }
}
