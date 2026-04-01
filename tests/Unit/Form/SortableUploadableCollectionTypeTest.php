<?php

namespace Form;

use org\bovigo\vfs\vfsStream;
use org\bovigo\vfs\vfsStreamDirectory;
use Smol\UploaderBundle\Attribute\AttributeReader;
use Smol\UploaderBundle\Context\UploaderContext;
use Smol\UploaderBundle\Context\UploaderContextsManager;
use Smol\UploaderBundle\File\DummyFile;
use Smol\UploaderBundle\File\FileInterface;
use Smol\UploaderBundle\File\Metadata\MetadataEncoderInterface;
use Smol\UploaderBundle\File\Metadata\UrlSafeBase64JsonMetadataEncoder;
use Smol\UploaderBundle\FileStorage\DummyStorage;
use Smol\UploaderBundle\Form\Type\UploadableCollectionType;
use Smol\UploaderBundle\Form\Type\UploadableFieldType;
use Smol\UploaderBundle\Form\Type\UploadableType;
use Smol\UploaderBundle\Namer\IncrementalNamer;
use Smol\UploaderBundle\ObjectStorage\ObjectStorage;
use Smol\UploaderBundle\Routing\UrlGeneratorInterface;
use Smol\UploaderBundle\TemporaryStorage\TemporaryStorage;
use Smol\UploaderBundle\Tests\Fixtures\ObjectWithPosition;
use Smol\UploaderBundle\Tests\Utils\FormTypeAssertionsTrait;
use Smol\UploaderBundle\UriValue\Generator\UriGenerator;
use Smol\UploaderBundle\UriValue\Transformer\PrefixUriTransformer;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\PreloadedExtension;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\Validator\Validation;

class SortableUploadableCollectionTypeTest extends TypeTestCase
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

    public function testChangeOrderInSubmit(): void
    {
        $initialObject1 = new ObjectWithPosition(1, file: $this->createFile(new DummyFile('file1.ext')), position: 0);
        $initialObject2 = new ObjectWithPosition(2, file: $this->createFile(new DummyFile('file2.ext')), position: 1);
        $initialObject3 = new ObjectWithPosition(3, file: $this->createFile(new DummyFile('file3.ext')), position: 2);

        $initialData = [
            0 => $initialObject1,
            1 => $initialObject2,
            2 => $initialObject3,
        ];

        $submittedData = [
            2 => $this->createSubmitData($initialObject3->getFile(), 0),
            1 => $this->createSubmitData($initialObject2->getFile(), 1),
        ];

        $form = $this->createForm($initialData);
        $form->submit($submittedData);

        $this->assertFormSynchronized($form);
        $this->assertFormValid($form);

        $formData = $form->getData();
        $this->assertCount(2, $formData);

        $this->assertSame(3, $formData[2]->id);
        $this->assertSame('file3.ext', $formData[2]->getFile()->getUri());
        $this->assertSame(0, $formData[2]->position);

        $this->assertSame(2, $formData[1]->id);
        $this->assertSame('file2.ext', $formData[1]->getFile()->getUri());
        $this->assertSame(1, $formData[1]->position);

        $view = $form->createView();
        $children = $view->children;
        $this->assertCount(2, $children);

        $this->assertSame(3, $children[0]->vars['data']->id);
        $this->assertSame('file3.ext', $children[0]->vars['data']->getFile()->getUri());
        $this->assertSame(0, $children[0]->vars['data']->position);

        $this->assertSame(2, $children[1]->vars['data']->id);
        $this->assertSame('file2.ext', $children[1]->vars['data']->getFile()->getUri());
        $this->assertSame(1, $children[1]->vars['data']->position);
    }

    public function testViewOrdering(): void
    {
        $initialObject1 = new ObjectWithPosition(1, file: $this->createFile(new DummyFile('file1.ext')), position: 0);
        $initialObject2 = new ObjectWithPosition(2, file: $this->createFile(new DummyFile('file2.ext')), position: 1);
        $initialObject3 = new ObjectWithPosition(3, file: $this->createFile(new DummyFile('file3.ext')), position: 2);

        $initialData = [
            0 => $initialObject2,
            1 => $initialObject3,
            2 => $initialObject1,
        ];

        $form = $this->createForm($initialData);

        $view = $form->createView();
        $children = $view->children;
        $this->assertCount(3, $children);

        $this->assertSame(1, $children[0]->vars['data']->id);
        $this->assertSame('file1.ext', $children[0]->vars['data']->getFile()->getUri());
        $this->assertSame(0, $children[0]->vars['data']->position);

        $this->assertSame(2, $children[1]->vars['data']->id);
        $this->assertSame('file2.ext', $children[1]->vars['data']->getFile()->getUri());
        $this->assertSame(1, $children[1]->vars['data']->position);

        $this->assertSame(3, $children[2]->vars['data']->id);
        $this->assertSame('file3.ext', $children[2]->vars['data']->getFile()->getUri());
        $this->assertSame(2, $children[2]->vars['data']->position);
    }

    private function createForm(?array $initialData, array $options = []): FormInterface
    {
        return $this->factory->create(UploadableCollectionType::class, $initialData, [
            'entry_options' => [
                'data_class' => ObjectWithPosition::class,
            ],
            ...$options,
        ]);
    }

    private function createFile(FileInterface $file): FileInterface
    {
        return $this->objectStorage->store($file->getUri(), $file);
    }

    private function createSubmitData(FileInterface $file, int $position): array
    {
        return [
            'file' => [
                'file' => $this->metadataEncoder->encodeToString($file->toMetadata()),
            ],
            'position' => $position,
        ];
    }
}
