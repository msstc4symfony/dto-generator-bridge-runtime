<?php

declare(strict_types=1);

namespace Msstc4Symfony\DtoGeneratorBridge\Runtime\Test\Fixture;

use Symfony\Component\Serializer\Attribute as Serializer;

/**
 * A second discriminator of Cat, which a Serializer without getDiscriminatorTypes() does not write: its parent's comes
 * first.
 */
#[Serializer\DiscriminatorMap(typeProperty: 'tag', mapping: ['cat' => Cat::class])]
interface Tagged
{
}
