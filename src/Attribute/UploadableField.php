<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Attribute;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\File;

#[\Attribute(\Attribute::TARGET_METHOD | \Attribute::TARGET_PROPERTY)]
class UploadableField
{
    public string $propertyPath;

    /**
     * @param Constraint[] $fileConstraints
     */
    public function __construct(
        public string $uriPrefix,
        public string $fileProperty,
        public array $fileConstraints = [
            new File(),
        ],
        public ?string $view = null,
        public string $context = 'default',
    ) {
    }

    public function build(\ReflectionProperty $propRefl): void
    {
        $this->propertyPath = $propRefl->getName();
    }
}
