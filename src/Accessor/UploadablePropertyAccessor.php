<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Accessor;

use Smol\UploaderBundle\Attribute\AttributeReader;
use Smol\UploaderBundle\File\FileInterface;
use Symfony\Component\PropertyAccess\PropertyAccessor;

readonly class UploadablePropertyAccessor
{
    private PropertyAccessor $propertyAccessor;

    public function __construct(
        private AttributeReader $attributeReader,
    ) {
        $this->propertyAccessor = new PropertyAccessor();
    }

    public function getFile(object $object, string $propertyName): ?FileInterface
    {
        $filePropertyName = $this->getFilePropertyName($object, $propertyName);

        return $this->propertyAccessor->getValue($object, $filePropertyName);
    }

    public function setFile(object $object, string $propertyName, ?FileInterface $file): void
    {
        $filePropertyName = $this->getFilePropertyName($object, $propertyName);
        $this->propertyAccessor->setValue($object, $filePropertyName, $file);
    }

    public function getValue(object $object, string $propertyName): ?string
    {
        return $this->propertyAccessor->getValue($object, $propertyName);
    }

    public function setValue(object $object, string $propertyName, ?string $value): void
    {
        $this->propertyAccessor->setValue($object, $propertyName, $value);
    }

    private function getFilePropertyName(object $object, string $propertyName): string
    {
        $fileUploadableField = $this->attributeReader->getUploadableField($object, $propertyName);

        return $fileUploadableField->fileProperty;
    }
}
