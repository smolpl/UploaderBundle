<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Form\Type;

use Smol\UploaderBundle\Attribute\AttributeReader;
use Smol\UploaderBundle\Form\EventSubscriber\UploadableCollectionSubscriber;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\FileType as sfFileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

class UploadableCollectionType extends AbstractType
{
    public function __construct(
        private readonly AttributeReader $attributeReader,
    ) {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'required' => false,
            'error_bubbling' => false,
            'max_files' => null,
            'max_files_error' => 'Max files reached!',
            'by_reference' => false,
            'entry_type' => UploadableType::class,
            'allow_delete' => true,
            'allow_add' => true,
            'allow_file_upload' => true,
            'sortable' => null,
        ]);

        $resolver->addNormalizer('sortable', function (Options $options, ?bool $sortable) {
            if (null === $sortable) {
                $dataClass = $options['entry_options']['data_class'];
                if ($dataClass) {
                    return $this->attributeReader->getUploadable($dataClass)->withPosition;
                }
            }

            return $sortable;
        });
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $uploadField = $builder->create('_upload', sfFileType::class, [
            'required' => $options['required'],
            'label' => $options['label'],
            'attr' => $options['attr'],
            'multiple' => true,
            'mapped' => false,
        ])->getForm();
        $builder->setAttribute('upload_field', $uploadField);

        $builder->addEventSubscriber(new UploadableCollectionSubscriber());
    }

    public function getParent(): string
    {
        return CollectionType::class;
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['max_files'] = $options['max_files'];
        $view->vars['sortable'] = $options['sortable'] ?? false;

        $prototype = $form->getConfig()->getAttribute('upload_field');
        $view->vars['upload_field'] = $prototype->setParent($form)->createView($view);
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['multipart'] = true;

        if ($options['sortable']) {
            usort(
                $view->children,
                static function (FormView $a, FormView $b) {
                    $aPos = $a->children['position']->vars['value'];
                    $bPos = $b->children['position']->vars['value'];

                    if ($aPos === $bPos) {
                        return 0;
                    }

                    return ($aPos < $bPos) ? -1 : 1;
                }
            );
        }
    }

    public function getBlockPrefix(): string
    {
        return 'smol_uploader_uploadable_collection';
    }
}
