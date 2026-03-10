<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle;

use Smol\UploaderBundle\Attribute\AttributeReader;
use Smol\UploaderBundle\File\FileInterface;
use Symfony\Component\PropertyAccess\PropertyAccessor;

readonly class FileUploadableFieldAccessor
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

    private function getFilePropertyName(object $object, string $propertyName): string
    {
        $fileUploadableField = $this->attributeReader->getUploadableField($object, $propertyName);

        return $fileUploadableField->fileProperty ?: $propertyName;
    }
}
