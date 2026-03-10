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
     * @return array<array-key, array{name: string, fieldAnnotation: UploadableField}>
     * @throws \ReflectionException
     */
    public function getUploadableFields(object|string $entity): array
    {
        $classRefl = new ReflectionClass($this->getRealClassName($entity));

        $fields = [];
        foreach ($classRefl->getProperties() as $propRefl) {
            $attrsRefl = $propRefl->getAttributes(UploadableField::class);
            if (count($attrsRefl) === 0) {
                continue;
            }

            $fields[] = [
                'name' => $propRefl->getName(),
                'fieldAnnotation' => $attrsRefl[0]->newInstance(),
            ];
        }

        return $fields;
    }

    private function findClassPropertyField(\ReflectionClass $classRefl, string $propertyName): ?UploadableField
    {
        $attrsRefl = $classRefl->getProperty($propertyName)->getAttributes(UploadableField::class);
        if (count($attrsRefl) === 0) {
            return null;
        }

        return $attrsRefl[0]->newInstance();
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
