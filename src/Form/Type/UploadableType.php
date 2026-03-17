<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Form\Type;

use Smol\UploaderBundle\Attribute\AttributeReader;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

class UploadableType extends AbstractType
{
    public function __construct(
        private readonly AttributeReader $fileUploadableReader,
    ) {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('data_class');
        $resolver->addNormalizer('data_class', function (Options $options, string $class) {
            $this->fileUploadableReader->assertIsUploadable($class);

            return $class;
        });
    }

    /**
     * @throws \ReflectionException
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $dataClass = $options['data_class'];
        $uploadableFields = $this->fileUploadableReader->getUploadableFields($dataClass);

        foreach ($uploadableFields as $uploadableField) {
            $builder->add($uploadableField->fileProperty, UploadableFieldType::class, [
                'uploadable_field' => $uploadableField,
                'single_mode' => false,
            ]);
        }

        $uploadable = $this->fileUploadableReader->getUploadable($dataClass);
        if ($uploadable->withPosition) {
            $builder->add('position', HiddenType::class);
        }
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $dataClass = $options['data_class'];
        $uploadableFields = $this->fileUploadableReader->getUploadableFields($dataClass);
        $fileFields = [];

        foreach ($uploadableFields as $uploadableField) {
            $fileFields[] = $uploadableField->fileProperty;
        }

        $view->vars['file_fields'] = $fileFields;
    }

    public function getBlockPrefix(): string
    {
        return 'smol_uploader_uploadable';
    }
}
