<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Form\EventSubscriber;

use Smol\UploaderBundle\Validation\ValidationException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;

class UploadableCollectionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            FormEvents::PRE_SUBMIT => ['onPreSubmit', 10],
        ];
    }

    public function onPreSubmit(FormEvent $event): void
    {
        $form = $event->getForm();
        $submittedFilesRaw = $event->getData() ?? [];
        $submittedUploadRaw = $submittedFilesRaw['_upload'] ?? null;
        unset($submittedFilesRaw['_upload']);
        $maxFiles = $form->getConfig()->getOption('max_files');
        $filesRawData = [];
        $counter = 0;

        foreach ($submittedFilesRaw as $idx => $fileRawData) {
            $fileRawData['file']['position'] = $counter;
            $filesRawData[$idx] = $fileRawData;
            ++$counter;
        }

        foreach ($form as $f) {
            $form->remove($f->getName());
        }

        if ($submittedUploadRaw) {
            foreach ($submittedUploadRaw as $sfUploadedFile) {
                if (!$sfUploadedFile) {
                    continue;
                }

                try {
                    if ($maxFiles && $counter >= $maxFiles) {
                        throw $this->createMaxFilesException($form);
                    }

                    $filesRawData[] = [
                        'file' => [
                            '_upload' => $sfUploadedFile,
                            'position' => $counter,
                        ],
                    ];

                    ++$counter;
                } catch (ValidationException $exception) {
                    $this->handleValidationException($exception, $form);
                }
            }
        }

        $event->setData($filesRawData);
    }

    private function createMaxFilesException(FormInterface $form): ValidationException
    {
        $maxFilesErrorMessage = $form->getConfig()->getOption('max_files_error');

        return new ValidationException($maxFilesErrorMessage);
    }

    private function handleValidationException(ValidationException $exception, FormInterface $uploaderForm): void
    {
        $uploaderForm->addError(new FormError($exception->getMessage()));
    }
}
