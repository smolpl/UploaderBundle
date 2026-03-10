<?php
/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace ObjectStorage;

use org\bovigo\vfs\vfsStream;
use org\bovigo\vfs\vfsStreamDirectory;
use org\bovigo\vfs\visitor\vfsStreamStructureVisitor;
use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\File\File;
use Smol\UploaderBundle\File\PersistedObjectFile;
use Smol\UploaderBundle\FileInfo\FilesystemFileInfo;
use Smol\UploaderBundle\FileInfo\TemporaryFileInfo;
use Smol\UploaderBundle\FileStorage\FilesystemStorage;
use Smol\UploaderBundle\Namer\IncrementalNamer;
use Smol\UploaderBundle\ObjectStorage\ObjectStorage;
use Smol\UploaderBundle\Routing\PathUrlGenerator;
use Smol\UploaderBundle\UriGenerator\UriGenerator;
use Symfony\Component\Form\Test\TypeTestCase;

class ObjectStorageTest extends TypeTestCase
{
    private vfsStreamDirectory $filesystem;
    private ObjectStorage $objectStorage;

    protected function setUp(): void
    {
        $this->filesystem = vfsStream::setup(sys_get_temp_dir(), null, [
            'objects' => [],
            'temporaries' => [],
        ]);

        $fileStorage = new FilesystemStorage(
            $this->filesystem->getChild('objects')->url(),
            new PathUrlGenerator('http://localhost/public-objects/'),
            new PathUrlGenerator('http://localhost/remove-objects/'),
        );
        $this->objectStorage = new ObjectStorage($fileStorage, new UriGenerator(new IncrementalNamer('object')));

        parent::setUp();
    }

    public function testStore(): void
    {
        vfsStream::create([
            'temporaries' => [
                'temp1.txt' => 'temp1'
            ],
        ], $this->filesystem);
        $file = new File(new TemporaryFileInfo(new FilesystemFileInfo('temp1.txt', new \SplFileInfo($this->filesystem->getChild('temporaries/temp1.txt')->url())), 'client.txt'));
        $object = new \stdClass();

        $storedFile = $this->objectStorage->store($object, $file, new UploadableField('foo', 'fileProp'));

        self::assertInstanceOf(PersistedObjectFile::class, $storedFile);
        self::assertEquals($object, $storedFile->getObject());
        self::assertEquals(null, $storedFile->getError());
        self::assertEquals('foo/object1.txt', $storedFile->getValue());
        self::assertEquals(null, $storedFile->getPosition());
        $fileInfo = $storedFile->getFileInfo();
        self::assertInstanceOf(FilesystemFileInfo::class, $fileInfo);
        self::assertEquals('foo/object1.txt', $fileInfo->getUri());
        self::assertEquals('object1.txt', $fileInfo->getName());
        self::assertEquals('http://localhost/public-objects/foo/object1.txt', $fileInfo->getPublicUrl());
        self::assertEquals('http://localhost/remove-objects/foo/object1.txt', $fileInfo->getDeleteUrl());
        self::assertEquals(new \SplFileInfo($this->filesystem->getChild('objects/foo/object1.txt')->url()), $fileInfo->getSplFileInfo());
        $this->assertEquals([
            'tmp' => [
                'objects' => [
                    'foo' => [
                        'object1.txt' => 'temp1',
                    ],
                ],
                'temporaries' => [],
            ],
        ], vfsStream::inspect(new vfsStreamStructureVisitor())->getStructure());
    }

    public function testGet(): void
    {
        vfsStream::create([
            'objects' => [
                'foo' => [
                    'object1.txt' => 'object1'
                ],
            ],
        ], $this->filesystem);
        $object = new \stdClass();

        $storedFile = $this->objectStorage->get($object, 'foo/object1.txt', new UploadableField('foo', 'fileProp'));

        self::assertInstanceOf(PersistedObjectFile::class, $storedFile);
        self::assertEquals($object, $storedFile->getObject());
        self::assertEquals(null, $storedFile->getError());
        self::assertEquals('foo/object1.txt', $storedFile->getValue());
        self::assertEquals(null, $storedFile->getPosition());
        $fileInfo = $storedFile->getFileInfo();
        self::assertInstanceOf(FilesystemFileInfo::class, $fileInfo);
        self::assertEquals('foo/object1.txt', $fileInfo->getUri());
        self::assertEquals('object1.txt', $fileInfo->getName());
        self::assertEquals('http://localhost/public-objects/foo/object1.txt', $fileInfo->getPublicUrl());
        self::assertEquals('http://localhost/remove-objects/foo/object1.txt', $fileInfo->getDeleteUrl());
        self::assertEquals(new \SplFileInfo($this->filesystem->getChild('objects/foo/object1.txt')->url()), $fileInfo->getSplFileInfo());
        $this->assertEquals([
            'tmp' => [
                'objects' => [
                    'foo' => [
                        'object1.txt' => 'object1',
                    ],
                ],
                'temporaries' => [],
            ],
        ], vfsStream::inspect(new vfsStreamStructureVisitor())->getStructure());
    }

    public function testHas(): void
    {
        vfsStream::create([
            'objects' => [
                'foo' => [
                    'object1.txt' => 'object1'
                ],
            ],
        ], $this->filesystem);
        $object = new \stdClass();

        $result = $this->objectStorage->has($object, 'foo/object1.txt', new UploadableField('foo', 'fileProp'));

        self::assertTrue($result);
    }

    public function testRemove(): void
    {
        vfsStream::create([
            'objects' => [
                'foo' => [
                    'object1.txt' => 'object1'
                ],
            ],
        ], $this->filesystem);
        $object = new \stdClass();

        $this->objectStorage->remove($object, 'foo/object1.txt', new UploadableField('foo', 'fileProp'));

        $this->assertEquals([
            'tmp' => [
                'objects' => [
                    'foo' => [],
                ],
                'temporaries' => [],
            ],
        ], vfsStream::inspect(new vfsStreamStructureVisitor())->getStructure());
    }
}
