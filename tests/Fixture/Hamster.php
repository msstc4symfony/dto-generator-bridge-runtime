<?php

declare(strict_types=1);

namespace Msstc4Symfony\DtoGeneratorBridge\Runtime\Test\Fixture;

use Msstc4Symfony\DtoGeneratorBridge\Runtime\AdditionalProperties;

/**
 * An Animal that its discriminator map does not list: Symfony still writes the map's type key, with a null value.
 */
final class Hamster extends Animal
{
    public string $name = '';

    /**
     * @var array<string, string>
     */
    #[AdditionalProperties]
    public array $additionalProperties = [];
}
