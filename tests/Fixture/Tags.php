<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Symfony\Tests\Fixture;

use DomainException;
use EugeneErg\Collections\ImmutableList;

/**
 * Non-empty strings; an invariant the serializer must not hide.
 *
 * @extends ImmutableList<string>
 */
final readonly class Tags extends ImmutableList
{
    protected const TYPE = 'string';

    protected function assertInvariants(): void
    {
        if ($this->contains('')) {
            throw new DomainException('Empty tag.');
        }
    }
}
