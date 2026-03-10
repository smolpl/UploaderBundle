<?php

namespace Smol\UploaderBundle\Tests\Unit\Form;

use org\bovigo\vfs\vfsStream;
use org\bovigo\vfs\vfsStreamDirectory;
use org\bovigo\vfs\vfsStreamFile;
use PHPUnit\Framework\MockObject\MockObject;
use Smol\UploaderBundle\Attribute\AttributeReader;
use Smol\UploaderBundle\Context\UploaderContext;
use Smol\UploaderBundle\Context\UploaderContextsManager;
use Smol\UploaderBundle\File\File;
use Smol\UploaderBundle\File\FileInterface;
use Smol\UploaderBundle\File\Metadata\UrlSafeBase64JsonMetadataEncoder;
use Smol\UploaderBundle\File\Metadata\MetadataEncoderInterface;
use Smol\UploaderBundle\FileInfo\DummyFileInfo;
use Smol\UploaderBundle\FileInfo\FileInfoInterface;
use Smol\UploaderBundle\FileInfo\TemporaryFileInfo;
use Smol\UploaderBundle\FileStorage\ArrayStorage;
use Smol\UploaderBundle\Form\Type\UploadableType;
use Smol\UploaderBundle\Form\Type\UploadableFieldType;
use Smol\UploaderBundle\Form\Type\UploadableCollectionType;
use Smol\UploaderBundle\Namer\IncrementalNamer;
use Smol\UploaderBundle\ObjectStorage\ObjectStorage;
use Smol\UploaderBundle\ObjectStorage\PrefixValueResolver;
use Smol\UploaderBundle\Routing\UrlGeneratorInterface;
use Smol\UploaderBundle\TemporaryStorage\TemporaryStorage;
use Smol\UploaderBundle\Tests\Fixtures\ObjectWithFile;
use Smol\UploaderBundle\Tests\Fixtures\ObjectWithImageFile;
use Smol\UploaderBundle\Tests\Utils\FormTypeAssertionsTrait;
use Smol\UploaderBundle\UriGenerator\UriGenerator;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\PreloadedExtension;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\File\UploadedFile as sfUploadedFile;
use Symfony\Component\Validator\Validation;

class UploadableCollectionTypeTest extends TypeTestCase
{
    use FormTypeAssertionsTrait;

    private UrlGeneratorInterface $urlGenerator;
    private ArrayStorage $objectStorage;
    private ArrayStorage $temporaryStorage;
    private UploaderContextsManager $contextsManager;
    private vfsStreamDirectory $filesystem;
    private MetadataEncoderInterface $metadataEncoder;

    protected function setUp(): void
    {
        $this->filesystem = vfsStream::setup(sys_get_temp_dir());
        $this->filesystem->addChild(new vfsStreamDirectory('tmp'));

        $this->objectStorage = new ArrayStorage();
        $this->temporaryStorage = new ArrayStorage();

        $this->metadataEncoder = new UrlSafeBase64JsonMetadataEncoder();

        $this->contextsManager = new UploaderContextsManager();
        $this->contextsManager->register(
            new UploaderContext(
                'default',
                new ObjectStorage($this->objectStorage, new UriGenerator(new IncrementalNamer('object'))),
                new TemporaryStorage($this->temporaryStorage, new IncrementalNamer('temp')),
                new PrefixValueResolver('/public/'),
            ),
        );

        parent::setUp();
    }

    protected function getExtensions(): array
    {
        $validator = Validation::createValidator();

        $attributeReader = new AttributeReader();

        return [
            new PreloadedExtension([
                new UploadableCollectionType($attributeReader),
                new UploadableFieldType(
                    $attributeReader,
                    $this->metadataEncoder,
                    $this->contextsManager,
                    $validator,
                ),
                new UploadableType(
                    $attributeReader,
                ),
            ], []),
            new ValidatorExtension($validator),
        ];
    }

    /**
     * @dataProvider getFormTestData
     */
    public function testForm(?array $initialData, ?array $submittedData, ?array $exceptedData): void
    {
        $form = $this->createForm($initialData);
        $form->submit($submittedData);

        $this->assertFormSynchronized($form);
        $this->assertFormValid($form);
        $this->assertEquals($exceptedData, $form->getData());

        $view = $form->createView();
        $children = $view->children;

        if($exceptedData)
        {
            $i = 0;
            foreach($exceptedData as $idx => $file)
            {
                $this->assertEquals($file, $children[$idx]->vars['value']);
                $i++;
            }

            self::assertSame(count($exceptedData), $i);
        }
        else
        {
            self::assertEmpty($children);
        }
    }

    public function getFormTestData(): iterable
    {
        yield 'null initial' => [
            NULL,
            NULL,
            [],
        ];

        yield 'null submitted' => [
            [],
            NULL,
            [],
        ];

        yield 'empty submitted with initial' => [
            [
                new ObjectWithFile(file: $this->createFile(new DummyFileInfo('initial.ext', 'text/plain'))),
            ],
            NULL,
            [],
        ];
    }

    public function testReturnInitialFiles(): void
    {
        $initialFile = $this->createFile($this->createFileInfoMock('file.ext'), position: 0);
        $initialObject = new ObjectWithFile(file: $initialFile);

        $initialData = [
            'initial' => $initialObject,
        ];

        $submittedData = [
            'initial' => $this->createSubmitData($initialFile),
        ];

        $exceptedData = $initialData;

        $this->testForm($initialData, $submittedData, $exceptedData);
    }

    public function testReturnUploadedFiles(): void
    {
        $sfUploadedFile = $this->createUploadedFile('temp_name', 'client.txt');
        $submittedData = [
            '_upload' => [
                $sfUploadedFile,
            ],
        ];

        $exceptedData = [
            new ObjectWithFile(file: $this->exceptTemporaryFile('temp1.txt', $sfUploadedFile, position: 0)),
        ];

        $this->testForm(NULL, $submittedData, $exceptedData);
        $this->assertTemporaryFileCreated('temp1.txt');
    }

    public function testReturnInitialAndUploadedFiles(): void
    {
        $initialFile = $this->createFile($this->createFileInfoMock('file.ext'), position: 0);
        $initialObject = new ObjectWithFile(file: $initialFile);
        $initialData = [
            'initial' => $initialObject,
        ];

        $sfUploadedFile = $this->createUploadedFile('temp_name', 'client.txt');
        $submittedData = [
            'initial' => $this->createSubmitData($initialFile),
            '_upload' => [
                $sfUploadedFile,
            ],
        ];

        $exceptedData = [
            'initial' => $initialObject,
            new ObjectWithFile(file: $this->exceptTemporaryFile('temp1.txt', $sfUploadedFile, position: 1)),
        ];

        $this->testForm($initialData, $submittedData, $exceptedData);
        $this->assertTemporaryFileCreated('temp1.txt');
    }

    public function testReturnTemporaryFiles(): void
    {
        $temporaryFile = $this->createTemporaryFile(new DummyFileInfo('foo.ext', 'text/plain'), clientOriginalName: 'foo.ext', position: 0);

        $submittedData = [
            'foo' => $this->createSubmitData($temporaryFile),
        ];

        $exceptedData = [
            'foo' => new ObjectWithFile(file: $temporaryFile),
        ];

        $this->testForm(NULL, $submittedData, $exceptedData);
        $this->assertTemporaryFileCreated('temp1.txt');
    }

    public function testNotReturnUserDeletedInitialFile(): void
    {
        $initialFile = $this->createFile($this->createFileInfoMock('file.ext'), position: 0);
        $initialObject = new ObjectWithFile(file: $initialFile);
        $initialData = [
            'initial' => $initialObject,
        ];

        $sfUploadedFile = $this->createUploadedFile('temp_name', 'client.txt');
        $submittedData = [
            //initial is deleted from DOM
            '_upload' => [
                $sfUploadedFile,
            ],
        ];

        $exceptedData = [
            new ObjectWithFile(file: $this->exceptTemporaryFile('temp1.txt', $sfUploadedFile, position: 0)),
        ];

        $this->testForm($initialData, $submittedData, $exceptedData);
        $this->assertTemporaryFileCreated('temp1.txt');
    }

    public function testAddMoreUploadedFiles(): void
    {
        $temporaryFile = $this->createTemporaryFile(new DummyFileInfo('foo.ext', 'text/plain'), clientOriginalName: 'foo.ext', position: 0);

        $initialData = NULL;

        $sfUploadedFile = $this->createUploadedFile('temp_name', 'client.txt');
        $submittedData = [
            'foo' => $this->createSubmitData($temporaryFile),
            '_upload' => [
                $sfUploadedFile,
            ],
        ];

        $exceptedData = [
            'foo' => new ObjectWithFile(file: $temporaryFile),
            new ObjectWithFile(file: $this->exceptTemporaryFile('temp1.txt', $sfUploadedFile, position: 1)),
        ];

        $this->testForm($initialData, $submittedData, $exceptedData);
    }

    public function testValidateUploadedFiles(): void
    {
        $sfUploadedFile = $this->createUploadedFile('temp_name', 'client.txt');
        $submittedData = [
            '_upload' => [
                $sfUploadedFile,
            ],
        ];

        $form = $this->factory->create(UploadableCollectionType::class, NULL, [
            'entry_options' => [
                'data_class' => ObjectWithImageFile::class,
            ],
        ]);
        $form->submit($submittedData);

        $this->assertFormSynchronized($form);
        self::assertFalse($form->isValid());
        self::assertEquals(<<<TXT
            ERROR: This file is not a valid image.

            TXT, $form->getErrors()->__toString());
    }

    public function testMaxFilesOption(): void
    {
        $sfUploadedFile1 = $this->createUploadedFile('temp_name1', 'uploaded1.foo');
        $sfUploadedFile2 = $this->createUploadedFile('temp_name2', 'uploaded2.foo');

        $submittedData = [
            '_upload' => [
                $sfUploadedFile1,
                $sfUploadedFile2,
            ],
        ];

        $form = $this->createForm(null, [
            'max_files' => 2,
        ]);
        $form->submit($submittedData);

        $this->assertFormSynchronized($form);
        self::assertTrue($form->isValid());
    }

    public function testMaxFilesOptionExceed(): void
    {
        $sfUploadedFile1 = $this->createUploadedFile('temp_name1', 'uploaded1.foo');
        $sfUploadedFile2 = $this->createUploadedFile('temp_name2', 'uploaded2.foo');
        $sfUploadedFile3 = $this->createUploadedFile('temp_name3', 'uploaded3.foo');

        $submittedData = [
            '_upload' => [
                $sfUploadedFile1,
                $sfUploadedFile2,
                $sfUploadedFile3,
            ],
        ];

        $form = $this->createForm(null, [
            'max_files' => 2,
        ]);
        $form->submit($submittedData);

        $this->assertFormSynchronized($form);
        self::assertFalse($form->isValid());
        self::assertEquals(<<<TXT
            ERROR: Max files reached!

            TXT, $form->getErrors()->__toString());
    }

    public function testNoMaxFilesOptionLimitForInitialFiles(): void
    {
        $initialFile1 = $this->createFile($this->createFileInfoMock('file1.ext'));
        $initialFile2 = $this->createFile($this->createFileInfoMock('file2.ext'));
        $initialFile3 = $this->createFile($this->createFileInfoMock('file3.ext'));

        $initialData = [
            'initial1' => new ObjectWithFile(file: $initialFile1),
            'initial2' => new ObjectWithFile(file: $initialFile2),
            'initial3' => new ObjectWithFile(file: $initialFile3),
        ];

        $submittedData = [
            'initial1' => $this->createSubmitData($initialFile1),
            'initial2' => $this->createSubmitData($initialFile2),
            'initial3' => $this->createSubmitData($initialFile3),
        ];

        $form = $this->createForm($initialData, [
            'max_files' => 2,
        ]);
        $form->submit($submittedData);

        $this->assertFormSynchronized($form);
        $this->assertFormValid($form);
    }

    public function testFormViewWhenFilesAreMovedFromTemporaryStorage(): void
    {
        $temporaryFile = $this->createTemporaryFile(new DummyFileInfo('foo.ext', 'text/plain'), clientOriginalName: 'foo.ext', position: 0);

        $submittedData = [
            'foo' => $this->createSubmitData($temporaryFile),
        ];

        $exceptedData = [
            'foo' => new ObjectWithFile(file: $temporaryFile),
        ];

        $form = $this->createForm(NULL);
        $form->submit($submittedData);

        $this->assertFormSynchronized($form);
        $this->assertFormValid($form);
        $this->assertEquals($exceptedData, $form->getData());

        //simulate that temporary file is moved from temporary storage to object storage
        $barFile = new File(new DummyFileInfo('bar.txt', 'text/plain'));
        $form->getData()['foo']->setFile($barFile);

        //create form view
        $view = $form->createView();
        self::assertArrayHasKey('foo', $view->children);
        self::assertSame($barFile, $view->children['foo']->vars['value']->file);
    }

    public function testViewInitialWithoutSubmit(): void
    {
        $initialFile = $this->createFile($this->createFileInfoMock('file.ext'), position: 0);
        $initialObject = new ObjectWithFile(file: $initialFile);
        $initialData = [
            'initial' => $initialObject,
        ];

        $form = $this->createForm($initialData);
        $view = $form->createView();

        self::assertCount(1, $view->children);
        self::assertEquals($initialObject, $view->children['initial']->vars['value']);
    }

    public function testChangeOrder(): void
    {
        $initialFile1 = $this->createFile($this->createFileInfoMock('file1.ext'));
        $initialFile2 = $this->createFile($this->createFileInfoMock('file2.ext'));

        $initialData = [
            'initial1' => new ObjectWithFile(file: $initialFile1),
            'initial2' => new ObjectWithFile(file: $initialFile2),
        ];

        $submittedData = [
            'initial2' => $this->createSubmitData($initialFile2),
            'initial1' => $this->createSubmitData($initialFile1),
        ];

        $exceptedData = [
            'initial2' => new ObjectWithFile(file: $initialFile2),
            'initial1' => new ObjectWithFile(file: $initialFile1),
        ];

        $form = $this->createForm($initialData);
        $form->submit($submittedData);

        $this->assertFormSynchronized($form);
        $this->assertFormValid($form);
        $this->assertEquals($exceptedData, $form->getData());

        $view = $form->createView();
        $children = $view->children;

        self::assertSame(array_keys($exceptedData), array_keys(iterator_to_array($children)));
        self::assertSame(0, $form->getData()['initial2']->file->getPosition());
        self::assertSame(1, $form->getData()['initial1']->file->getPosition());
    }

    private function createForm(?array $initialData, array $options = []): FormInterface
    {
        return $this->factory->create(UploadableCollectionType::class, $initialData, [
            'entry_options' => [
                'data_class' => ObjectWithFile::class,
            ],
            ...$options,
        ]);
    }

    private function createFileInfoMock(string $name): FileInfoInterface&MockObject
    {
        $mock = $this->getMockBuilder(FileInfoInterface::class)
            ->getMock();

        $mock->method('getName')
            ->willReturn($name);

        return $mock;
    }

    private function createTemporaryFile(FileInfoInterface $fileInfo, string $clientOriginalName, ?int $position = NULL): File
    {
        $storedFile = $this->temporaryStorage->store('temp1.txt', $fileInfo);

        return new File(new TemporaryFileInfo($storedFile, $clientOriginalName), position: $position);
    }

    private function exceptTemporaryFile(string $tmpUri, UploadedFile $uploadedFile, ?int $position = NULL): FileInterface
    {
        $temporaryFile = new File(
            new TemporaryFileInfo(new DummyFileInfo($tmpUri, $uploadedFile->getMimeType()), $uploadedFile->getClientOriginalName()),
        );
        $temporaryFile->setPosition($position);

        return $temporaryFile;
    }

    private function createFile(FileInfoInterface $fileInfo, ?int $position = NULL): FileInterface
    {
        return new File($fileInfo, position: $position);
    }

    private function createUploadedFile(
        string $filesystemName,
        string $originalName,
        int $error = UPLOAD_ERR_OK,
    ): sfUploadedFile
    {
        $tmpFile = new vfsStreamFile($filesystemName);
        $tmpFile->setContent('test');
        $this->filesystem->getChild('tmp')->addChild($tmpFile);

        return new sfUploadedFile($tmpFile->url(), $originalName, 'text/plain', $error, true);
    }

    private function createSubmitData(FileInterface $file): array
    {
        return [
            'file' => [
                'file' => $this->metadataEncoder->encodeToString($file->toMetadata()),
                'position' => $file->getPosition(),
            ],
        ];
    }

    private function assertTemporaryFileCreated(string $tempStoredId): void
    {
        $all = $this->temporaryStorage->getAll();

        self::assertTrue(
            $this->temporaryStorage->has($tempStoredId),
            sprintf('Temporary file has been not created for file id "%s". Stored files: %s.', $tempStoredId, implode(', ', array_keys($all))),
        );
    }
}
