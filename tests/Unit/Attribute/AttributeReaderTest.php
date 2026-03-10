<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Tests\Unit\Attribute;

use PHPUnit\Framework\TestCase;
use Smol\UploaderBundle\Attribute\AttributeReader;
use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\Tests\Fixtures\ObjectWithFiles;

class AttributeReaderTest extends TestCase
{
    public function testGetForObjectProperty(): void
    {
        $object = new ObjectWithFiles();

        $reader = new AttributeReader();
        $firstField = $reader->getUploadableField($object, 'first');
        $secondField = $reader->getUploadableField($object, 'second');

        self::assertInstanceOf(UploadableField::class, $firstField);
        self::assertInstanceOf(UploadableField::class, $secondField);
    }

    public function testGetForClassProperty(): void
    {
        $reader = new AttributeReader();
        $firstField = $reader->getUploadableField(ObjectWithFiles::class, 'first');
        $secondField = $reader->getUploadableField(ObjectWithFiles::class, 'second');

        self::assertInstanceOf(UploadableField::class, $firstField);
        self::assertInstanceOf(UploadableField::class, $secondField);
    }

    public function testGetFields(): void
    {
        $object = new ObjectWithFiles();

        $reader = new AttributeReader();
        $fields = $reader->getUploadableFields($object);

        self::assertCount(2, $fields);
        self::assertEquals('first', $fields[0]['name']);
        self::assertInstanceOf(UploadableField::class, $fields[0]['fieldAnnotation']);
        self::assertEquals('second', $fields[1]['name']);
        self::assertInstanceOf(UploadableField::class, $fields[1]['fieldAnnotation']);
    }

    public function testGetFieldsOnObjectWithout(): void
    {
        $reader = new AttributeReader();
        $fields = $reader->getUploadableFields(new class {});

        self::assertCount(0, $fields);
    }
}
