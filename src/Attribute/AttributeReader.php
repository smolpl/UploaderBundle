<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Attribute;

use Doctrine\Persistence\Proxy;
use ReflectionClass;

class AttributeReader
{
    public function assertIsUploadable(string|object $entity): void
    {
        $classRefl = new ReflectionClass($this->getRealClassName($entity));
        $this->assertHasUploadableAttribute($classRefl);
    }

    public function getUploadable(object|string $entity): Uploadable
    {
        $classRefl = new ReflectionClass($this->getRealClassName($entity));
        $this->assertHasUploadableAttribute($classRefl);

        return $classRefl->getAttributes(Uploadable::class)[0]->newInstance();
    }

    public function getUploadableField(object|string $entity, string $propertyName): UploadableField
    {
        $classFqdn = $this->getRealClassName($entity);
        $classRefl = new ReflectionClass($classFqdn);
        $this->assertHasUploadableAttribute($classRefl);

        $field = $this->findClassPropertyField($classRefl, $propertyName);
        if (!$field) {
            throw new \RuntimeException(
                sprintf(
                    'Could not find attribute "%s" for class property "%s::$%s".',
                    UploadableField::class,
                    $classFqdn,
                    $propertyName,
                ),
            );
        }

        return $field;
    }

    /**
     * @return UploadableField[]
     * @throws \ReflectionException
     */
    public function getUploadableFields(object|string $entity): array
    {
        $classRefl = new ReflectionClass($this->getRealClassName($entity));

        $fields = [];
        foreach ($classRefl->getProperties() as $propRefl) {
            $field = $this->initializeField($propRefl);
            if (!$field) {
                continue;
            }

            $fields[] = $field;
        }

        return $fields;
    }

    private function findClassPropertyField(\ReflectionClass $classRefl, string $propertyName): ?UploadableField
    {
        return $this->initializeField($classRefl->getProperty($propertyName));
    }

    private function initializeField(\ReflectionProperty $propRefl): ?UploadableField
    {
        $attrsRefl = $propRefl->getAttributes(UploadableField::class);
        if (count($attrsRefl) === 0) {
            return null;
        }

        $attr = $attrsRefl[0]->newInstance();
        assert($attr instanceof UploadableField);
        $attr->build($propRefl);

        return $attr;
    }

    private function getRealClassName(object|string $object): string
    {
        if (is_string($object)) {
            return $object;
        }

        if ($object instanceof Proxy) {
            return get_parent_class($object);
        }

        return $object::class;
    }

    private function assertHasUploadableAttribute(ReflectionClass $classRefl): void
    {
        if (count($classRefl->getAttributes(Uploadable::class)) === 0) {
            throw new \RuntimeException(
                sprintf('Class "%s" is not marked with "%s" attribute.', $classRefl->getName(), Uploadable::class)
            );
        }
    }
}
