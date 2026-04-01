<?php
/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Form\EventSubscriber;

use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\Context\UploaderContext;
use Smol\UploaderBundle\File\ErrorFile;
use Smol\UploaderBundle\File\FileInterface;
use Smol\UploaderBundle\File\Metadata\MetadataEncoderInterface;
use Smol\UploaderBundle\File\TemporaryFile;
use Smol\UploaderBundle\File\UploadedFile;
use Smol\UploaderBundle\Validation\ValidationException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile as sfUploadedFile;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class UploadableFieldSubscriber implements EventSubscriberInterface
{
    private ?FileInterface $initialFile = null;
    private ?FileInterface $file = null;

    public function __construct(
        private readonly UploadableField $uploadableField,
        private readonly UploaderContext $uploaderContext,
        private readonly MetadataEncoderInterface $metadataEncoder,
        private readonly ValidatorInterface $validator,
    ) {
    }

    public function getFile(): ?FileInterface
    {
        return $this->file;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            FormEvents::PRE_SET_DATA => 'onPreSetData',
            FormEvents::PRE_SUBMIT => 'onPreSubmit',
            FormEvents::SUBMIT => 'onSubmit',
        ];
    }

    public function onPreSetData(FormEvent $event): void
    {
        $this->initialFile = $this->file = $event->getData();
    }

    public function onPreSubmit(FormEvent $event): void
    {
        $form = $event->getForm();
        $submittedData = $event->getData();

        $fileMetadataRaw = $submittedData['file'] ?? null;
        $this->file = $this->getFileFromInitialOrTemporaryStorage($fileMetadataRaw, $form);

        //handle uploaded file
        $sfUploadedFile = $submittedData['_upload'] ?? null;
        $this->handleUploadedFile($sfUploadedFile);

        if ($this->file?->getError()) {
            $message = $this->file->getError();
            $form->addError(new FormError($message));
        }

        $event->setData([
            'file' => $this->file ? $this->metadataEncoder->encodeToString($this->file->toMetadata()) : null,
        ]);
    }

    public function onSubmit(FormEvent $event): void
    {
        $event->setData($this->file);
    }

    private function handleUploadedFile(sfUploadedFile|array|null $sfUploadedFile): void
    {
        if (!$sfUploadedFile) {
            return;
        }

        if (is_array($sfUploadedFile)) {
            $uploadedFile = UploadedFile::createFromArray($sfUploadedFile);
        } else {
            $uploadedFile = new UploadedFile($sfUploadedFile);
        }

        $this->file = $uploadedFile;

        try {
            $this->storeFileTemporary($this->file);
        } catch (ValidationException $exception) {
            $message = $exception->getMessage();

            $this->file = new ErrorFile(error: $message);
        }
    }

    /**
     * @throws ValidationException
     */
    private function storeFileTemporary(UploadedFile $file): void
    {
        $errorList = $this->validateFile($file);

        if (count($errorList) > 0) {
            $errorMessage = $errorList[0]->getMessage();

            throw new ValidationException($errorMessage);
        }

        $temporaryStorage = $this->uploaderContext->getTemporaryStorage();
        $this->file = $temporaryStorage->store($file, $this->uploadableField);
    }

    private function validateFile(UploadedFile $uploadedFile): ConstraintViolationListInterface
    {
        return $this->validator->validate($uploadedFile->getUploadedFile(), $this->uploadableField->fileConstraints);
    }

    private function getFileFromInitialOrTemporaryStorage(?string $fileMetadataRaw, FormInterface $form): ?FileInterface
    {
        if (!$fileMetadataRaw) {
            return null;
        }

        $fileMetadata = $this->metadataEncoder->fromEncodedString($fileMetadataRaw);
        $type = $fileMetadata['type'] ?? null;
        if ($type === TemporaryFile::TYPE) {
            //from temporary storage
            $temporaryStorage = $this->uploaderContext->getTemporaryStorage();

            if (!$temporaryStorage->has($fileMetadata)) {
                $form->addError(new FormError('File not found!'));

                return null;
            }

            return $temporaryStorage->get($fileMetadata);
        }

        if ($this->initialFile && $this->initialFile->toMetadata() === $fileMetadata) {
            return $this->initialFile;
        }

        return null;
    }
}
