<?php

declare(strict_types=1);

// Loaded by Composer's autoloader: dump() shows collection elements without any configuration.

use EugeneErg\Collections\Symfony\VarDumper\CollectionCaster;
use Symfony\Component\VarDumper\Cloner\AbstractCloner;

if (class_exists(AbstractCloner::class)) {
    CollectionCaster::register();
}
