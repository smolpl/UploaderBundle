<?php

namespace Form;

use org\bovigo\vfs\vfsStream;
use org\bovigo\vfs\vfsStreamDirectory;
use org\bovigo\vfs\vfsStreamFile;
use PHPUnit\Framework\MockObject\MockObject;
use Smol\UploaderBundle\Attribute\AttributeReader;
use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\Context\UploaderContext;
use Smol\UploaderBundle\Context\UploaderContextsManager;
use Smol\UploaderBundle\File\DummyFile;
use Smol\UploaderBundle\File\FileInterface;
use Smol\UploaderBundle\File\Metadata\MetadataEncoderInterface;
use Smol\UploaderBundle\File\Metadata\UrlSafeBase64JsonMetadataEncoder;
use Smol\UploaderBundle\File\TemporaryFile;
use Smol\UploaderBundle\FileStorage\DummyStorage;
use Smol\UploaderBundle\Form\Type\UploadableFieldType;
use Smol\UploaderBundle\Namer\IncrementalNamer;
use Smol\UploaderBundle\ObjectStorage\ObjectStorage;
use Smol\UploaderBundle\Routing\UrlGeneratorInterface;
use Smol\UploaderBundle\TemporaryStorage\TemporaryStorage;
use Smol\UploaderBundle\Tests\Fixtures\ObjectWithFile;
use Smol\UploaderBundle\Tests\Utils\FormTypeAssertionsTrait;
use Smol\UploaderBundle\UriValue\Generator\UriGenerator;
use Smol\UploaderBundle\UriValue\Transformer\PrefixUriTransformer;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\PreloadedExtension;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Validation;

class UploadableFieldTypeTest extends TypeTestCase
{
    use FormTypeAssertionsTrait;

    private UrlGeneratorInterface $urlGenerator;
    private DummyStorage $objectStorage;
    private DummyStorage $temporaryStorage;
    private UploaderContextsManager $contextsManager;
    private vfsStreamDirectory $filesystem;
    private MetadataEncoderInterface $metadataEncoder;

    protected function setUp(): void
    {
        $this->filesystem = vfsStream::setup(sys_get_temp_dir());
        $this->filesystem->addChild(new vfsStreamDirectory('tmp'));

        $this->objectStorage = new DummyStorage();
        $this->temporaryStorage = new DummyStorage();

        $this->metadataEncoder = new UrlSafeBase64JsonMetadataEncoder();

        $this->contextsManager = new UploaderContextsManager();
        $this->contextsManager->register(
            new UploaderContext(
                'default',
                new ObjectStorage($this->objectStorage, new UriGenerator(new IncrementalNamer('object'))),
                new TemporaryStorage($this->temporaryStorage, new IncrementalNamer('temp')),
                new PrefixUriTransformer('/public/'),
            ),
        );

        parent::setUp();
    }

    protected function getExtensions(): array
    {
        $validator = Validation::createValidator();

        return [
            new PreloadedExtension([
                new UploadableFieldType(
                    new AttributeReader(),
                    $this->metadataEncoder,
                    $this->contextsManager,
                    $validator,
                ),
            ], []),
            new ValidatorExtension($validator),
        ];
    }

    /**
     * @dataProvider getFormTestData
     */
    public function testForm(?FileInterface $initialData, ?array $submittedData, ?FileInterface $exceptedData): void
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
            null,
        ];

        yield 'null submitted with initial' => [
            new DummyFile('initial.ext', 'text/plain'),
            NULL,
            null,
        ];

        yield 'empty submitted with initial' => [
            new DummyFile('initial.ext', 'text/plain'),
            [],
            null,
        ];
    }

    public function testSubmittedInitialFile(): void
    {
        $initialData = new DummyFile('initial.ext', 'text/plain');
        $submittedData =  $this->createSubmitData($initialData);
        $exceptedData = $initialData;

        $this->testForm($initialData, $submittedData, $exceptedData);
    }

    public function testSubmittedUploadedFile(): void
    {
        $sfUploadedFile = $this->createUploadedFile('temp_name', 'client.txt');
        $submittedData = $this->createSubmitData(upload: $sfUploadedFile);
        $exceptedData = $this->exceptTemporaryFile('temp1.txt', $sfUploadedFile);

        $this->testForm(NULL, $submittedData, $exceptedData);
        $this->assertTemporaryFileCreated('temp1.txt');
    }

    public function testSubmittedUploadedFileOverwritesInitialFile(): void
    {
        $initialData = $this->createFileMock('file.ext');
        $sfUploadedFile = $this->createUploadedFile('temp_name', 'client.txt');
        $submittedData = $this->createSubmitData($initialData, $sfUploadedFile);
        $exceptedData = $this->exceptTemporaryFile('temp1.txt', $sfUploadedFile);

        $this->testForm($initialData, $submittedData, $exceptedData);
        $this->assertTemporaryFileCreated('temp1.txt');
    }

    public function testSubmittedTemporaryFile(): void
    {
        $temporaryFile = $this->createTemporaryFile(new DummyFile('foo.ext', 'text/plain'), clientOriginalName: 'foo.ext');
        $submittedData = $this->createSubmitData($temporaryFile);
        $exceptedData = $temporaryFile;

        $this->testForm(NULL, $submittedData, $exceptedData);
        $this->assertTemporaryFileCreated('temp1.txt');
    }

    public function testSubmittedFileIsNotInitialOrTemporary(): void
    {
        $someOtherFile = new DummyFile('other.ext', 'text/plain');
        $submittedData = $this->createSubmitData($someOtherFile);
        $exceptedData = null;

        $this->testForm(NULL, $submittedData, $exceptedData);
    }

    public function testValidateUploadedFile(): void
    {
        $sfUploadedFile = $this->createUploadedFile('temp_name', 'client.txt');
        $submittedData = $this->createSubmitData(upload: $sfUploadedFile);

        $form = $this->factory->create(UploadableFieldType::class, NULL, [
            'uploadable_field' => new UploadableField('prefix', 'file', fileConstraints: [
                new Image(),
            ]),
        ]);
        $form->submit($submittedData);

        $this->assertFormSynchronized($form);
        self::assertFalse($form->isValid());
        self::assertEquals(<<<TXT
            ERROR: This file is not a valid image.

            TXT, $form->getErrors()->__toString());
    }

    public function testViewInitialWithoutSubmit(): void
    {
        $initialData = $this->createFileMock('file.ext');

        $form = $this->createForm($initialData);
        $view = $form->createView();

        self::assertEquals($initialData, $view->vars['value']);
    }

    public function testViewOptionNotSet(): void
    {
        $initialData = $this->createFileMock('file.ext');

        $form = $this->createForm($initialData);
        $view = $form->createView();

        self::assertEquals([
            'form',
            'smol_uploader_uploadable_field',
            '_smol_uploader_uploadable_field',
        ], $view->vars['block_prefixes']);
    }

    public function testViewOptionSet(): void
    {
        $initialData = $this->createFileMock('file.ext');

        $form = $this->factory->create(UploadableFieldType::class, $initialData, [
            'uploadable_field' => new UploadableField('prefix', 'file', view: 'image'),
        ]);
        $view = $form->createView();

        self::assertEquals([
            'form',
            'smol_uploader_uploadable_field',
            'smol_uploader_uploadable_field_image',
            '_smol_uploader_uploadable_field',
        ], $view->vars['block_prefixes']);
    }

    public function testUploadableFieldOptionFromArray(): void
    {
        $form = $this->factory->create(UploadableFieldType::class, null, [
            'uploadable_field' => [ObjectWithFile::class, 'url'],
        ]);

        $uploadableField = $form->getConfig()->getOption('uploadable_field');
        self::assertInstanceOf(UploadableField::class, $uploadableField);
        self::assertSame('url', $uploadableField->propertyPath);
        self::assertSame('object', $uploadableField->uriPrefix);
        self::assertSame('file', $uploadableField->fileProperty);
    }

    public function testUploadableFieldOptionEmpty(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('UploadableField cannot be resolved. Please set "uploadable_field" option.');

        $this->factory->create(UploadableFieldType::class);
    }

    private function createForm(?FileInterface $initialData, array $options = []): FormInterface
    {
        return $this->factory->create(UploadableFieldType::class, $initialData, [
            'uploadable_field' => new UploadableField('prefix', 'file'),
            ...$options,
        ]);
    }

    private function createFileMock(string $name): FileInterface&MockObject
    {
        $mock = $this->getMockBuilder(FileInterface::class)
            ->getMock();

        $mock->method('getName')
            ->willReturn($name);

        return $mock;
    }

    private function createTemporaryFile(FileInterface $file, string $clientOriginalName): FileInterface
    {
        $storedFile = $this->temporaryStorage->store('temp1.txt', $file);

        return new TemporaryFile($storedFile, $clientOriginalName);
    }

    private function exceptTemporaryFile(string $tmpUri, UploadedFile $uploadedFile): FileInterface
    {
        return new TemporaryFile(
            new DummyFile($tmpUri, $uploadedFile->getMimeType()),
            $uploadedFile->getClientOriginalName()
        );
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
            'file' => $file ? $this->metadataEncoder->encodeToString($file->toMetadata()) : null,
            '_upload' => $upload,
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
