<?php

declare(strict_types=1);

namespace Msstc4Symfony\DtoGeneratorBridge\Runtime\Test\Fixture;

use Msstc4Symfony\DtoGeneratorBridge\Runtime\AdditionalProperties;

/**
 * Neither map lists it: Symfony writes the type key of the first interface only.
 */
final class Square implements Shape, Coloured
{
    public int $side = 0;

    /**
     * @var array<string, string>
     */
    #[AdditionalProperties]
    public array $additionalProperties = [];
}
