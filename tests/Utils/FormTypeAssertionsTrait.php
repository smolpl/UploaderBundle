<?php


namespace Smol\UploaderBundle\Tests\Utils;


use Symfony\Component\Form\FormInterface;

trait FormTypeAssertionsTrait
{
    protected function assertFormSynchronized(FormInterface $form): void
    {
        self::assertTrue($form->isSynchronized(), sprintf('Form is not synchronized: %s', $form->getTransformationFailure()));
    }

    protected function assertFormValid(FormInterface $form): void
    {
        self::assertTrue($form->isValid(), sprintf('Form has errors: %s', $form->getErrors(true)));
    }
}
