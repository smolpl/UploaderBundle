<?php

namespace Smol\UploaderBundle\Tests\Functional\EventSubscriber;

use Doctrine\ORM\EntityManagerInterface;
use org\bovigo\vfs\vfsStream;
use org\bovigo\vfs\vfsStreamDirectory;
use org\bovigo\vfs\visitor\vfsStreamStructureVisitor;
use Smol\UploaderBundle\File\ErrorFile;
use Smol\UploaderBundle\File\FilesystemFile;
use Smol\UploaderBundle\File\TemporaryFile;
use Smol\UploaderBundle\File\UploadedFile;
use Smol\UploaderBundle\Tests\Functional\TestApp\Entity\EntityWithFile;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile as sfUploadedFile;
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

        $storedFile = new FilesystemFile('temp1.txt', new \SplFileInfo($this->filesystem->getChild('temporary/temp1.txt')->url()));
        $temporaryFile = new TemporaryFile($storedFile, 'foo.txt');
        $entity = new EntityWithFile(file: $temporaryFile);

        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();

        self::assertNotNull($entity->id);
        self::assertSame('/upload/entity_prefix/foo.txt', $entity->url);
        $file = $entity->getFile();
        self::assertInstanceOf(FilesystemFile::class, $file);
        self::assertSame('foo.txt', $file->getName());
        self::assertSame('entity_prefix/foo.txt', $file->getUri());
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

        $sfUploadedFile = new sfUploadedFile($this->filesystem->getChild('temporary/temp1.txt')->url(), 'foo.txt', test: true);
        $temporaryFile = new UploadedFile($sfUploadedFile);
        $entity = new EntityWithFile(file: $temporaryFile);

        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();

        self::assertNotNull($entity->id);
        self::assertSame('/upload/entity_prefix/foo.txt', $entity->url);
        $file = $entity->getFile();
        self::assertInstanceOf(FilesystemFile::class, $file);
        self::assertSame('foo.txt', $file->getName());
        self::assertSame('entity_prefix/foo.txt', $file->getUri());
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
        $sfUploadedFile = new sfUploadedFile($this->filesystem->getChild('temporary/temp2.txt')->url(), 'foo2.txt', test: true);
        $temporaryFile = new UploadedFile($sfUploadedFile);
        $entity->setFile($temporaryFile);

        $this->getEntityManager()->flush();

        self::assertNotNull($entity->id);
        self::assertSame('/upload/entity_prefix/foo2.txt', $entity->url);
        $file = $entity->getFile();
        self::assertInstanceOf(FilesystemFile::class, $file);
        self::assertSame('foo2.txt', $file->getName());
        self::assertSame('entity_prefix/foo2.txt', $file->getUri());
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

        self::assertNull($entity->url);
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

        $file = $entity->getFile();
        self::assertInstanceOf(FilesystemFile::class, $file);
        self::assertNull($file->getError());
        self::assertSame('foo.txt', $file->getName());
        self::assertSame('entity_prefix/foo.txt', $file->getUri());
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
        $file = $entity->getFile();
        self::assertInstanceOf(ErrorFile::class, $file);
        self::assertSame('not_exists.txt', $file->getName());
        self::assertNull($file->getUri());
        self::assertSame('File not exists!', $file->getError());
    }

    private function getEntityManager(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
