<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Symfony\Tests\Fixture;

final readonly class User
{
    public function __construct(public string $name) {}
}
