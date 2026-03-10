<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Form\Type;

use Smol\UploaderBundle\Attribute\AttributeReader;
use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\Context\UploaderContextsManager;
use Smol\UploaderBundle\File\FileInterface;
use Smol\UploaderBundle\File\Metadata\MetadataEncoderInterface;
use Smol\UploaderBundle\Form\EventSubscriber\UploadableFieldSubscriber;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\DataMapperInterface;
use Symfony\Component\Form\Extension\Core\Type\FileType as sfFileType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class UploadableFieldType extends AbstractType implements DataMapperInterface
{
    public function __construct(
        private readonly AttributeReader $attributeReader,
        private readonly MetadataEncoderInterface $metadataEncoder,
        private readonly UploaderContextsManager $uploaderContextsManager,
        private readonly ValidatorInterface $validator,
    ) {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'uploadable_field' => null,
            'single_mode' => true,
        ]);
        $resolver->setAllowedTypes('uploadable_field', [UploadableField::class, 'array', 'null']);
        $resolver->addNormalizer('uploadable_field', function (Options $options, UploadableField|array|null $uploadableField): UploadableField {
            if ($uploadableField instanceof UploadableField) {
                return $uploadableField;
            }

            if (is_array($uploadableField)) {
                return $this->attributeReader->getUploadableField($uploadableField[0], $uploadableField[1]);
            }

            throw new \InvalidArgumentException('UploadableField cannot be resolved. Please set "uploadable_field" option.');
        });
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $uploadableField = $options['uploadable_field'];
        assert($uploadableField instanceof UploadableField);

        $builder->add('file', HiddenType::class);
        $builder->add('position', HiddenType::class);

        if ($options['single_mode']) {
            $builder->add('_upload', sfFileType::class, [
                'label' => false,
                'mapped' => false,
            ]);
        }

        $uploaderContext = $this->uploaderContextsManager->get($uploadableField->context);

        $builder->addEventSubscriber(new UploadableFieldSubscriber(
            $uploadableField,
            $uploaderContext,
            $this->metadataEncoder,
            $this->validator,
        ));
        $builder->setDataMapper($this);
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $uploadableField = $options['uploadable_field'];
        assert($uploadableField instanceof UploadableField);

        $view->vars['file_view'] = $viewOption = $uploadableField->view;

        if ($viewOption) {
            $blockPrefixes = $view->vars['block_prefixes'];
            $defaultBlockPrefix = $this->getBlockPrefix();

            foreach ($blockPrefixes as $idx => $blockPrefix) {
                if ($blockPrefix === $defaultBlockPrefix) {
                    array_splice($blockPrefixes, $idx, 1, [
                        $defaultBlockPrefix,
                        $defaultBlockPrefix . '_' . $viewOption,
                    ]);
                }
            }

            $view->vars['block_prefixes'] = $blockPrefixes;
        }
    }

    public function getBlockPrefix(): string
    {
        return 'smol_uploader_uploadable_field';
    }

    /**
     * @inheritDoc
     */
    public function mapDataToForms(mixed $viewData, iterable $forms): void
    {
        if (!$viewData instanceof FileInterface) {
            return;
        }

        $forms = iterator_to_array($forms);
        $forms['file']->setData($this->metadataEncoder->encodeToString($viewData->toMetadata()));
        $forms['position']->setData($viewData->getPosition());
    }

    /**
     * @inheritDoc
     */
    public function mapFormsToData(iterable $forms, mixed &$viewData): void
    {
        $forms = iterator_to_array($forms);
        $viewData = $forms['file']->getParent()->getData();
    }
}
