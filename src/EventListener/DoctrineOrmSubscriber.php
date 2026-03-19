<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\EventListener;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostLoadEventArgs;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;
use Exception;
use Smol\UploaderBundle\Accessor\UploadablePropertyAccessor;
use Smol\UploaderBundle\Attribute\AttributeReader;
use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\Context\UploaderContextsManager;
use Smol\UploaderBundle\File\FileInterface;
use Symfony\Component\HttpFoundation\File\File;
use UnexpectedValueException;

#[AsDoctrineListener(Events::prePersist)]
#[AsDoctrineListener(Events::postLoad)]
#[AsDoctrineListener(Events::preUpdate)]
#[AsDoctrineListener(Events::postRemove)]
readonly class DoctrineOrmSubscriber
{
    public function __construct(
        private UploadablePropertyAccessor $fileAccessor,
        private AttributeReader $fileUploadableReader,
        private UploaderContextsManager $uploaderContextsManager,
    ) {
    }

    /**
     * @throws Exception
     */
    public function prePersist(PrePersistEventArgs $args): void
    {
        $entity = $args->getObject();
        $fields = $this->fileUploadableReader->getUploadableFields($entity);

        foreach ($fields as $field) {
            $this->uploadFile($entity, $field);
        }
    }

    /**
     * @throws Exception
     */
    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        $fields = $this->fileUploadableReader->getUploadableFields($entity);

        foreach ($fields as $field) {
            $this->uploadFile($entity, $field);
        }
    }

    /**
     * @throws \ReflectionException
     */
    public function postLoad(PostLoadEventArgs $args): void
    {
        $entity = $args->getObject();
        $fields = $this->fileUploadableReader->getUploadableFields($entity);

        foreach ($fields as $field) {
            $this->loadFile($entity, $field);
        }
    }

    /**
     * @throws \ReflectionException
     */
    public function postRemove(PostRemoveEventArgs $args): void
    {
        $entity = $args->getObject();
        $fields = $this->fileUploadableReader->getUploadableFields($entity);

        foreach ($fields as $field) {
            $this->removeFile($entity, $field->propertyPath);
        }
    }

    private function uploadFile(object $entity, UploadableField $uploadableField): void
    {
        $propertyName = $uploadableField->propertyPath;
        $fileObject = $this->fileAccessor->getFile($entity, $propertyName);
        if (!$fileObject) {
            return;
        }

        if (!$fileObject instanceof FileInterface) {
            throw new UnexpectedValueException(
                sprintf(
                    'Invalid value of class property %s::%s. Excepted instance of class %s, given %s.',
                    $entity::class,
                    $propertyName,
                    File::class,
                    get_debug_type($fileObject)
                )
            );
        }

        $uploaderContext = $this->uploaderContextsManager->get($uploadableField->context);

        $objectStorage = $uploaderContext->getObjectStorage();
        $fileObject = $objectStorage->store($entity, $fileObject, $uploadableField);
        $this->fileAccessor->setFile($entity, $propertyName, $fileObject);

        $modelUriTransformer = $uploaderContext->getModelUriTransformer();
        $uriValue = $modelUriTransformer->transform($fileObject->getFileInfo(), $uploadableField, $uploaderContext);
        $this->fileAccessor->setValue($entity, $propertyName, $uriValue);
    }

    private function loadFile(object $entity, UploadableField $uploadableField): void
    {
        $propertyName = $uploadableField->propertyPath;
        $uriValue = $this->fileAccessor->getValue($entity, $propertyName);
        if (!$uriValue) {
            return;
        }

        $uploaderContext = $this->uploaderContextsManager->get($uploadableField->context);

        $modelUriTransformer = $uploaderContext->getModelUriTransformer();
        $fileUri = $modelUriTransformer->reverseTransform($uriValue, $uploadableField, $uploaderContext);

        $objectStorage = $uploaderContext->getObjectStorage();
        $fileObject = $objectStorage->get($entity, $fileUri, $uploadableField);
        $this->fileAccessor->setFile($entity, $propertyName, $fileObject);
    }

    private function removeFile(object $entity, string $propertyName): void
    {
        $this->fileAccessor->setFile($entity, $propertyName, null);
        $this->fileAccessor->setValue($entity, $propertyName, null);
    }
}
