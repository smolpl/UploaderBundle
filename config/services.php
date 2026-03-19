<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Smol\UploaderBundle\Accessor\UploadablePropertyAccessor;
use Smol\UploaderBundle\Attribute\AttributeReader;
use Smol\UploaderBundle\Context\UploaderContextsManager;
use Smol\UploaderBundle\EventListener\DoctrineOrmSubscriber;
use Smol\UploaderBundle\File\Metadata\MetadataEncoderInterface;
use Smol\UploaderBundle\File\Metadata\UrlSafeBase64JsonMetadataEncoder;
use Smol\UploaderBundle\Form\Type\UploadableCollectionType;
use Smol\UploaderBundle\Form\Type\UploadableFieldType;
use Smol\UploaderBundle\Form\Type\UploadableType;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    // Forms
    $services->set(UploadableCollectionType::class);
    $services->set(UploadableType::class);
    $services->set(UploadableFieldType::class);

    // Helpers
    $services->set(AttributeReader::class);

    // Metadata
    $services->set('smol_uploader.metadata_encoder.url_safe_base64_json', UrlSafeBase64JsonMetadataEncoder::class);
    $services->alias(MetadataEncoderInterface::class, 'smol_uploader.metadata_encoder.url_safe_base64_json');

    // Accessors
    $services->set(UploadablePropertyAccessor::class);

    // Contexts
    $services->set('smol_uploader.contexts_manager', UploaderContextsManager::class);
    $services->alias(UploaderContextsManager::class, 'smol_uploader.contexts_manager');

    // Event subscribers
    $services->set(DoctrineOrmSubscriber::class)
        ->tag('doctrine.event_subscriber');
};
