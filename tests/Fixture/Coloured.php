<?php

declare(strict_types=1);

namespace Msstc4Symfony\DtoGeneratorBridge\Runtime\Test\Fixture;

use Symfony\Component\Serializer\Attribute as Serializer;

/**
 * Declared after Shape on Circle: a Serializer without getDiscriminatorTypes() writes Shape's discriminator only.
 */
#[Serializer\DiscriminatorMap(typeProperty: 'colour', mapping: ['circle' => Circle::class])]
interface Coloured
{
}
