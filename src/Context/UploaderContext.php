<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Context;

use Smol\UploaderBundle\ObjectStorage\ObjectStorageInterface;
use Smol\UploaderBundle\ObjectStorage\PropertyValueResolverInterface;
use Smol\UploaderBundle\TemporaryStorage\TemporaryStorageInterface;

readonly class UploaderContext
{
    public function __construct(
        private string $name,
        private ObjectStorageInterface $objectStorage,
        private TemporaryStorageInterface $temporaryStorage,
        private PropertyValueResolverInterface $propertyValueResolver,
    ) {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getObjectStorage(): ObjectStorageInterface
    {
        return $this->objectStorage;
    }

    public function getTemporaryStorage(): TemporaryStorageInterface
    {
        return $this->temporaryStorage;
    }

    public function getPropertyValueResolver(): PropertyValueResolverInterface
    {
        return $this->propertyValueResolver;
    }
}
