<?php

namespace Smol\UploaderBundle\Tests\Functional\EventSubscriber;

use Doctrine\ORM\EntityManagerInterface;
use org\bovigo\vfs\vfsStream;
use org\bovigo\vfs\vfsStreamDirectory;
use org\bovigo\vfs\visitor\vfsStreamStructureVisitor;
use Smol\UploaderBundle\File\File;
use Smol\UploaderBundle\File\PersistedObjectFile;
use Smol\UploaderBundle\FileInfo\DummyFileInfo;
use Smol\UploaderBundle\FileInfo\FilesystemFileInfo;
use Smol\UploaderBundle\FileInfo\TemporaryFileInfo;
use Smol\UploaderBundle\FileInfo\UploadedFileInfo;
use Smol\UploaderBundle\Tests\Functional\TestApp\Entity\EntityWithFile;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Zenstruck\Foundry\Test\ResetDatabase;

class DoctrineOrmSubscriberTest extends KernelTestCase {

    use ResetDatabase;

    protected vfsStreamDirectory $filesystem;

    protected function setUp(): void
    {
        $this->filesystem = vfsStream::setup(sys_get_temp_dir(), null, [
            'object' => [],
            'temporary' => [
                'temp1.txt' => 'temp1',
                'temp2.txt' => 'temp2',
            ],
        ]);
        $_ENV['STORAGE_DIR'] = $this->filesystem->url();

        parent::setUp();
    }

    public function testPersistTemporaryFile(): void
    {
        self::bootKernel();

        $storedFile = new FilesystemFileInfo('temp1.txt', new \SplFileInfo($this->filesystem->getChild('temporary/temp1.txt')->url()));
        $temporaryFile = new File(new TemporaryFileInfo($storedFile, 'foo.txt'));
        $entity = new EntityWithFile(file: $temporaryFile);

        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();

        self::assertNotNull($entity->id);
        self::assertSame('/upload/entity_prefix/foo.txt', $entity->url);
        self::assertInstanceOf(PersistedObjectFile::class, $entity->getFile());
        self::assertSame($entity, $entity->getFile()->getObject());
        self::assertInstanceOf(FilesystemFileInfo::class, $entity->getFile()->getFileInfo());
        self::assertSame('foo.txt', $entity->getFile()->getFileInfo()->getName());
        self::assertSame('entity_prefix/foo.txt', $entity->getFile()->getFileInfo()->getUri());
        $this->assertEquals([
            'tmp' => [
                'object' => [
                    'entity_prefix' => [
                        'foo.txt' => 'temp1',
                    ],
                ],
                'temporary' => [
                    'temp2.txt' => 'temp2',
                ],
            ],
        ], vfsStream::inspect(new vfsStreamStructureVisitor())->getStructure());
    }

    public function testPersistUploadedFile(): void
    {
        self::bootKernel();

        $sfUploadedFile = new UploadedFile($this->filesystem->getChild('temporary/temp1.txt')->url(), 'foo.txt', test: true);
        $temporaryFile = new File(new UploadedFileInfo($sfUploadedFile));
        $entity = new EntityWithFile(file: $temporaryFile);

        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();

        self::assertNotNull($entity->id);
        self::assertSame('/upload/entity_prefix/foo.txt', $entity->url);
        self::assertInstanceOf(PersistedObjectFile::class, $entity->getFile());
        self::assertSame($entity, $entity->getFile()->getObject());
        self::assertInstanceOf(FilesystemFileInfo::class, $entity->getFile()->getFileInfo());
        self::assertSame('foo.txt', $entity->getFile()->getFileInfo()->getName());
        self::assertSame('entity_prefix/foo.txt', $entity->getFile()->getFileInfo()->getUri());
        $this->assertEquals([
            'tmp' => [
                'object' => [
                    'entity_prefix' => [
                        'foo.txt' => 'temp1',
                    ],
                ],
                'temporary' => [
                    'temp2.txt' => 'temp2',
                ],
            ],
        ], vfsStream::inspect(new vfsStreamStructureVisitor())->getStructure());
    }

    public function testUpdate(): void
    {
        $this->testPersistTemporaryFile();

        $entity = $this->getEntityManager()->getRepository(EntityWithFile::class)->findOneBy([]);
        $sfUploadedFile = new UploadedFile($this->filesystem->getChild('temporary/temp2.txt')->url(), 'foo2.txt', test: true);
        $temporaryFile = new File(new UploadedFileInfo($sfUploadedFile));
        $entity->setFile($temporaryFile);

        $this->getEntityManager()->flush();

        self::assertNotNull($entity->id);
        self::assertSame('/upload/entity_prefix/foo2.txt', $entity->url);
        self::assertInstanceOf(PersistedObjectFile::class, $entity->getFile());
        self::assertSame($entity, $entity->getFile()->getObject());
        self::assertInstanceOf(FilesystemFileInfo::class, $entity->getFile()->getFileInfo());
        self::assertSame('foo2.txt', $entity->getFile()->getFileInfo()->getName());
        self::assertSame('entity_prefix/foo2.txt', $entity->getFile()->getFileInfo()->getUri());
        $this->assertEquals([
            'tmp' => [
                'object' => [
                    'entity_prefix' => [
                        'foo.txt' => 'temp1',
                        'foo2.txt' => 'temp2',
                    ],
                ],
                'temporary' => [
                ],
            ],
        ], vfsStream::inspect(new vfsStreamStructureVisitor())->getStructure());
    }

    public function testRemove(): void
    {
        $this->testPersistTemporaryFile();

        $entity = $this->getEntityManager()->getRepository(EntityWithFile::class)->findOneBy([]);
        $this->getEntityManager()->remove($entity);
        $this->getEntityManager()->flush();

        self::assertSame('/upload/entity_prefix/foo.txt', $entity->url);
        self::assertNull($entity->getFile());
        $this->assertEquals([
            'tmp' => [
                'object' => [
                    'entity_prefix' => [
                        'foo.txt' => 'temp1',
                    ],
                ],
                'temporary' => [
                    'temp2.txt' => 'temp2',
                ],
            ],
        ], vfsStream::inspect(new vfsStreamStructureVisitor())->getStructure());
    }

    public function testLoad(): void
    {
        $this->testPersistTemporaryFile();
        $this->getEntityManager()->clear();

        $entity = $this->getEntityManager()->getRepository(EntityWithFile::class)->findOneBy([]);
        self::assertNotNull($entity->id);
        self::assertSame('/upload/entity_prefix/foo.txt', $entity->url);
        self::assertInstanceOf(PersistedObjectFile::class, $entity->getFile());
        self::assertSame($entity, $entity->getFile()->getObject());
        self::assertInstanceOf(FilesystemFileInfo::class, $entity->getFile()->getFileInfo());
        self::assertSame('foo.txt', $entity->getFile()->getFileInfo()->getName());
        self::assertSame('entity_prefix/foo.txt', $entity->getFile()->getFileInfo()->getUri());
        $this->assertEquals([
            'tmp' => [
                'object' => [
                    'entity_prefix' => [
                        'foo.txt' => 'temp1',
                    ],
                ],
                'temporary' => [
                    'temp2.txt' => 'temp2',
                ],
            ],
        ], vfsStream::inspect(new vfsStreamStructureVisitor())->getStructure());
    }

    public function testLoadFileNotExists(): void
    {
        self::bootKernel();

        $entity = new EntityWithFile(url: '/upload/entity_prefix/not_exists.txt');

        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();
        $this->getEntityManager()->clear();

        $entity = $this->getEntityManager()->find(EntityWithFile::class, $entity->id);
        self::assertNotNull($entity->id);
        self::assertSame('/upload/entity_prefix/not_exists.txt', $entity->url);
        self::assertInstanceOf(PersistedObjectFile::class, $entity->getFile());
        self::assertSame($entity, $entity->getFile()->getObject());
        self::assertSame('File not exists!', $entity->getFile()->getError());
        self::assertInstanceOf(DummyFileInfo::class, $entity->getFile()->getFileInfo());
        self::assertSame('dummy', $entity->getFile()->getFileInfo()->getName());
        self::assertSame('entity_prefix/not_exists.txt', $entity->getFile()->getFileInfo()->getUri());
    }

    private function getEntityManager(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
