<?php
/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Form\EventSubscriber;

use LogicException;
use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\Context\UploaderContext;
use Smol\UploaderBundle\File\File;
use Smol\UploaderBundle\File\FileInterface;
use Smol\UploaderBundle\File\Metadata\MetadataEncoderInterface;
use Smol\UploaderBundle\File\PersistedObjectFile;
use Smol\UploaderBundle\FileInfo\TemporaryFileInfo;
use Smol\UploaderBundle\FileInfo\UploadedFileInfo;
use Smol\UploaderBundle\Validation\ValidationException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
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

        if ($this->file) {
            if ($this->file->getError()) {
                $message = $this->file->getError();
                $form->addError(new FormError($message));
            }

            if (isset($submittedData['position'])) {
                $position = $submittedData['position'] === '' ? null : (int)$submittedData['position'];
                $this->file->setPosition($position);
            }
        }

        $event->setData([
            'file' => $this->file ? $this->metadataEncoder->encodeToString($this->file->toMetadata()) : null,
            'position' => $this->file?->getPosition(),
        ]);
    }

    public function onSubmit(FormEvent $event): void
    {
        $event->setData($this->file);
    }

    private function handleUploadedFile(UploadedFile|array|null $sfUploadedFile): void
    {
        if (!$sfUploadedFile) {
            return;
        }

        if (is_array($sfUploadedFile)) {
            $uploadedFileInfo = UploadedFileInfo::createFromArray($sfUploadedFile);
        } else {
            $uploadedFileInfo = new UploadedFileInfo($sfUploadedFile);
        }

        $this->file = new File($uploadedFileInfo);

        try {
            $this->storeFileTemporary($this->file);
        } catch (ValidationException $exception) {
            $message = $exception->getMessage();

            $this->file->setError($message);
        }
    }

    /**
     * @throws ValidationException
     */
    private function storeFileTemporary(FileInterface $file): void
    {
        $errorList = $this->validateFile($file);

        if (count($errorList) > 0) {
            $errorMessage = $errorList[0]->getMessage();

            throw new ValidationException($errorMessage);
        }

        $temporaryStorage = $this->uploaderContext->getTemporaryStorage();
        $temporaryFileInfo = $temporaryStorage->store($file->getFileInfo(), $this->uploadableField);
        $this->file = $this->file->withFileInfo($temporaryFileInfo);
    }

    private function validateFile(FileInterface $file): ConstraintViolationListInterface
    {
        $uploadedFile = $file->getFileInfo();

        if (!$uploadedFile instanceof UploadedFileInfo) {
            throw new LogicException(sprintf('File info must be instance of %s', UploadedFileInfo::class));
        }

        return $this->validator->validate($uploadedFile->getUploadedFile(), $this->uploadableField->fileConstraints);
    }

    private function getFileFromInitialOrTemporaryStorage(?string $fileMetadataRaw, FormInterface $form): ?FileInterface
    {
        if (!$fileMetadataRaw) {
            return null;
        }

        $fileMetadata = $this->metadataEncoder->fromEncodedString($fileMetadataRaw);

        $fileInfo = $fileMetadata['fileInfo'] ?? [];
        $type = $fileInfo['type'] ?? null;
        if ($type === TemporaryFileInfo::TYPE) {
            //from temporary storage
            $temporaryStorage = $this->uploaderContext->getTemporaryStorage();

            if (!$temporaryStorage->has($fileInfo)) {
                $form->addError(new FormError('File not found!'));

                return null;
            }

            $temporaryFileInfo = $temporaryStorage->get($fileInfo);

            return new File($temporaryFileInfo);
        }

        if ($this->initialFile) {
            if ($this->initialFile->toMetadata() === $fileMetadata) {
                return $this->initialFile;
            }

            //from object storage
            if ($this->initialFile instanceof PersistedObjectFile) {
                $object = $this->initialFile->getObject();
                $objectStorage = $this->uploaderContext->getObjectStorage();
                $fileUri = $fileInfo['uri'];

                if ($objectStorage->has($object, $fileUri, $this->uploadableField)) {
                    return $objectStorage->get($object, $fileUri, $this->uploadableField);
                }
            }
        }

        //from object storage
        $object = $form->getParent() ? $form->getParent()->getData() : null;
        if ($object) {
            $objectStorage = $this->uploaderContext->getObjectStorage();
            $fileUri = $fileInfo['uri'];

            if ($objectStorage->has($object, $fileUri, $this->uploadableField)) {
                return $objectStorage->get($object, $fileUri, $this->uploadableField);
            }
        }

        return null;
    }
}
