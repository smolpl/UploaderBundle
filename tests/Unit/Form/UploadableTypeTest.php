<?php

namespace Form;

use org\bovigo\vfs\vfsStream;
use org\bovigo\vfs\vfsStreamDirectory;
use org\bovigo\vfs\vfsStreamFile;
use PHPUnit\Framework\MockObject\MockObject;
use Smol\UploaderBundle\Attribute\AttributeReader;
use Smol\UploaderBundle\Attribute\Uploadable;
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
use Symfony\Component\Validator\Validation;

class UploadableTypeTest extends TypeTestCase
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

    public function testOnlyForUploadableObject(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(sprintf('Class "stdClass" is not marked with "%s" attribute.', Uploadable::class));
        $this->factory->create(UploadableType::class, new \stdClass());
    }

    /**
     * @dataProvider getFormTestData
     */
    public function testForm(?ObjectWithFile $initialData, ?array $submittedData, ?ObjectWithFile $exceptedData): void
    {
        $form = $this->createForm($initialData);
        $form->submit($submittedData);

        $this->assertFormSynchronized($form);
        $this->assertFormValid($form);
        $this->assertEquals($exceptedData, $form->getData());
    }

    public function getFormTestData(): iterable
    {
        yield 'nulls' => [
            NULL,
            NULL,
            new ObjectWithFile(),
        ];

        yield 'null submitted with initial' => [
            new ObjectWithFile(file: $this->createFile(new DummyFileInfo('initial.ext', 'text/plain'))),
            NULL,
            new ObjectWithFile(),
        ];

        yield 'empty submitted with initial' => [
            new ObjectWithFile(file: $this->createFile(new DummyFileInfo('initial.ext', 'text/plain'))),
            [],
            new ObjectWithFile(),
        ];
    }

    public function testSubmittedInitialFile(): void
    {
        $initialFile = $this->createFile(new DummyFileInfo('initial.ext', 'text/plain'));
        $initialData = new ObjectWithFile(file: $initialFile);
        $submittedData =  $this->createSubmitData($initialFile);
        $exceptedData = $initialData;

        $this->testForm($initialData, $submittedData, $exceptedData);
    }

    public function testSubmittedUploadedFile(): void
    {
        $sfUploadedFile = $this->createUploadedFile('temp_name', 'client.txt');
        $submittedData = $this->createSubmitData(upload: $sfUploadedFile);
        $exceptedData = new ObjectWithFile(file: $this->exceptTemporaryFile('temp1.txt', $sfUploadedFile, position: 0));

        $this->testForm(NULL, $submittedData, $exceptedData);
        $this->assertTemporaryFileCreated('temp1.txt');
    }

    public function testSubmittedUploadedFileOverwritesInitialFile(): void
    {
        $initialFile = $this->createFile($this->createFileInfoMock('file.ext'), position: 0);
        $initialData = new ObjectWithFile(file: $initialFile);
        $sfUploadedFile = $this->createUploadedFile('temp_name', 'client.txt');
        $submittedData = $this->createSubmitData($initialFile, $sfUploadedFile);
        $exceptedData = new ObjectWithFile(file: $this->exceptTemporaryFile('temp1.txt', $sfUploadedFile, position: 0));

        $this->testForm($initialData, $submittedData, $exceptedData);
        $this->assertTemporaryFileCreated('temp1.txt');
    }

    public function testSubmittedTemporaryFile(): void
    {
        $temporaryFile = $this->createTemporaryFile(new DummyFileInfo('foo.ext', 'text/plain'), clientOriginalName: 'foo.ext', position: 0);
        $submittedData = $this->createSubmitData($temporaryFile);
        $exceptedData = new ObjectWithFile(file: $temporaryFile);

        $this->testForm(NULL, $submittedData, $exceptedData);
        $this->assertTemporaryFileCreated('temp1.txt');
    }

    public function testSubmittedFileIsNotInitialOrTemporary(): void
    {
        $someOtherFile = $this->createFile(new DummyFileInfo('other.ext', 'text/plain'));
        $submittedData = $this->createSubmitData($someOtherFile);
        $exceptedData = new ObjectWithFile();

        $this->testForm(NULL, $submittedData, $exceptedData);
    }

    public function testValidateUploadedFile(): void
    {
        $sfUploadedFile = $this->createUploadedFile('temp_name', 'client.txt');
        $submittedData = $this->createSubmitData(upload: $sfUploadedFile);

        $form = $this->factory->create(UploadableType::class, NULL, [
            'data_class' => ObjectWithImageFile::class,
        ]);
        $form->submit($submittedData);

        $this->assertFormSynchronized($form);
        self::assertFalse($form->isValid());
        self::assertEquals(<<<TXT
            ERROR: This file is not a valid image.

            TXT, $form->getErrors()->__toString());
    }

    public function testFormViewWhenFileIsMovedFromTemporaryStorage(): void
    {
        $initialData = new ObjectWithFile();
        $temporaryFile = $this->createTemporaryFile(new DummyFileInfo('foo.ext', 'text/plain'), clientOriginalName: 'foo.ext', position: 0);
        $submittedData = $this->createSubmitData($temporaryFile);
        $exceptedData = new ObjectWithFile(file: $temporaryFile);

        $form = $this->createForm($initialData);
        $form->submit($submittedData);

        $this->assertFormSynchronized($form);
        $this->assertFormValid($form);
        $this->assertEquals($exceptedData, $form->getData());

        //simulate that a temporary file is moved from temporary storage to object storage
        $barFile = new File(new DummyFileInfo('bar.txt', 'text/plain'));
        $form->getData()->setFile($barFile);

        //create form view
        $view = $form->createView();
        self::assertSame($barFile, $view->vars['value']->file);
    }

    public function testViewInitialWithoutSubmit(): void
    {
        $initialFile = $this->createFile($this->createFileInfoMock('file.ext'), position: 0);
        $initialData = new ObjectWithFile(file: $initialFile);

        $form = $this->createForm($initialData);
        $view = $form->createView();

        self::assertEquals($initialData, $view->vars['value']);
    }

    private function createForm(?ObjectWithFile $initialData, array $options = []): FormInterface
    {
        return $this->factory->create(UploadableType::class, $initialData, [
            'data_class' => ObjectWithFile::class,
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
    ): UploadedFile
    {
        $tmpFile = new vfsStreamFile($filesystemName);
        $tmpFile->setContent('test');
        $this->filesystem->getChild('tmp')->addChild($tmpFile);

        return new UploadedFile($tmpFile->url(), $originalName, 'text/plain', $error, true);
    }

    private function createSubmitData(?FileInterface $file = null, ?UploadedFile $upload = null): array
    {
        return [
            'file' => [
                'file' => $file ? $this->metadataEncoder->encodeToString($file->toMetadata()) : null,
                'position' => $file?->getPosition(),
                '_upload' => $upload,
            ],
        ];
    }

    protected function assertTemporaryFileCreated(string $tempStoredId): void
    {
        $all = $this->temporaryStorage->getAll();

        self::assertTrue(
            $this->temporaryStorage->has($tempStoredId),
            sprintf('Temporary file has been not created for file id "%s". Stored files: %s.', $tempStoredId, implode(', ', array_keys($all))),
        );
    }
}
