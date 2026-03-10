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
use Smol\UploaderBundle\Attribute\AttributeReader;
use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\File\FileInterface;
use Smol\UploaderBundle\FileUploadableFieldAccessor;
use Smol\UploaderBundle\Context\UploaderContextsManager;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use UnexpectedValueException;

#[AsDoctrineListener(Events::prePersist)]
#[AsDoctrineListener(Events::postLoad)]
#[AsDoctrineListener(Events::preUpdate)]
#[AsDoctrineListener(Events::postRemove)]
readonly class DoctrineOrmSubscriber
{
    private PropertyAccessor $propertyAccessor;

    public function __construct(
        private FileUploadableFieldAccessor $fileAccessor,
        private AttributeReader $fileUploadableReader,
        private UploaderContextsManager $uploaderContextsManager,
    ) {
        $this->propertyAccessor = new PropertyAccessor();
    }

    /**
     * @throws Exception
     */
    public function prePersist(PrePersistEventArgs $args): void
    {
        $entity = $args->getObject();
        $fields = $this->fileUploadableReader->getUploadableFields($entity);

        foreach ($fields as $field) {
            $this->uploadFile($entity, $field['name'], $field['fieldAnnotation']);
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
            $this->uploadFile($entity, $field['name'], $field['fieldAnnotation']);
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
            $this->loadFile($entity, $field['name'], $field['fieldAnnotation']);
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
            $this->removeFile($entity, $field['name']);
        }
    }

    private function uploadFile(object $entity, string $propertyName, UploadableField $fileUploadableField): void
    {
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

        $uploaderContext = $this->uploaderContextsManager->get($fileUploadableField->context);
        $objectStorage = $uploaderContext->getObjectStorage();
        $fileObject = $objectStorage->store($entity, $fileObject, $fileUploadableField);
        $this->fileAccessor->setFile($entity, $propertyName, $fileObject);

        $propertyValueResolver = $uploaderContext->getPropertyValueResolver();
        $value = $propertyValueResolver->create($fileObject->getFileInfo(), $fileUploadableField, $uploaderContext);
        $this->propertyAccessor->setValue($entity, $propertyName, $value);
    }

    private function loadFile(object $entity, string $propertyName, UploadableField $fileUploadableField): void
    {
        $propertyValue = $this->propertyAccessor->getValue($entity, $propertyName);
        if (!$propertyValue) {
            return;
        }

        $uploaderContext = $this->uploaderContextsManager->get($fileUploadableField->context);
        $objectStorage = $uploaderContext->getObjectStorage();
        $propertyValueResolver = $uploaderContext->getPropertyValueResolver();
        $fileUri = $propertyValueResolver->resolve($propertyValue, $fileUploadableField, $uploaderContext);
        $fileObject = $objectStorage->get($entity, $fileUri, $fileUploadableField);

        $uploadable = $this->fileUploadableReader->getUploadable($entity);
        if ($uploadable->withPosition) {
            $fileObject->setPosition($this->propertyAccessor->getValue($entity, 'position'));
        }

        $this->fileAccessor->setFile($entity, $propertyName, $fileObject);
    }

    private function removeFile(object $entity, string $propertyName): void
    {
        $this->fileAccessor->setFile($entity, $propertyName, null);
    }
}
