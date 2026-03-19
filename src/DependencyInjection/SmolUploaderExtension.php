<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\DependencyInjection;

use RuntimeException;
use Smol\UploaderBundle\Context\UploaderContext;
use Smol\UploaderBundle\FileStorage\FilesystemStorage;
use Smol\UploaderBundle\Namer\ClientFilenameNamer;
use Smol\UploaderBundle\Namer\UidNamer;
use Smol\UploaderBundle\ObjectStorage\ObjectStorage;
use Smol\UploaderBundle\Routing\NullUrlGenerator;
use Smol\UploaderBundle\Routing\PathUrlGenerator;
use Smol\UploaderBundle\TemporaryStorage\TemporaryStorage;
use Smol\UploaderBundle\UriValue\Transformer\PrefixUriTransformer;
use Smol\UploaderBundle\UriValue\Generator\UriGenerator;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\DependencyInjection\Extension;

/**
 * This is the class that loads and manages your bundle configuration.
 *
 * @see http://symfony.com/doc/current/cookbook/bundles/extension.html
 */
class SmolUploaderExtension extends Extension implements PrependExtensionInterface
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $loader = new PhpFileLoader($container, new FileLocator(__DIR__ . '/../../config'));
        $loader->load('services.php');

        foreach ($config['storages'] as $name => $storageConfig) {
            $container->setDefinition('smol_uploader.storages.' . $name, $this->getStorageDefinition($storageConfig));
        }

        $def = $container->getDefinition('smol_uploader.contexts_manager');
        foreach ($config['contexts'] as $name => $context) {
            $def->addMethodCall('register', [$this->getContextDefinition($name, $context)]);
        }
    }

    public function prepend(ContainerBuilder $container): void
    {
        $container->prependExtensionConfig('twig', [
            'form_themes' => [
                '@SmolUploader/Form/form_theme.html.twig',
            ],
        ]);
    }

    private function getStorageDefinition(array $storageConfig): Definition
    {
        return new Definition(FilesystemStorage::class, [
            $storageConfig['directory'],
            $this->getUrlGeneratorDefinition('public', $storageConfig['public'] ?? []),
            $this->getUrlGeneratorDefinition('remove', $storageConfig['remove'] ?? []),
        ]);
    }

    private function getUrlGeneratorDefinition(string $action, array $options): Definition
    {
        $type = $options['type'] ?? 'null';
        return match ($type) {
            'path' => new Definition(PathUrlGenerator::class, [
                $options['path_prefix'],
            ]),
            'null' => new Definition(NullUrlGenerator::class),
            default => throw new RuntimeException(sprintf('Invalid url generator type %s for %s action', $type, $action)),
        };
    }

    private function getContextDefinition(string $name, array $contextConfig): Definition
    {
        return new Definition(UploaderContext::class, [
            $name,
            new Definition(ObjectStorage::class, [
                new Reference('smol_uploader.storages.' . $contextConfig['object_storage']),
                $this->getUriGeneratorDefinition($contextConfig['uri_generator'] ?? null),
            ]),
            new Definition(TemporaryStorage::class, [
                new Reference('smol_uploader.storages.' . $contextConfig['temporary_storage']),
                new Definition(UidNamer::class),
            ]),
            new Definition(PrefixUriTransformer::class, [
                $contextConfig['value_prefix'],
            ]),
        ]);
    }

    private function getUriGeneratorDefinition(?string $type): Definition
    {
        return match ($type) {
            'client_filename' => new Definition(UriGenerator::class, [
                new Definition(ClientFilenameNamer::class),
            ]),
            default => new Definition(UriGenerator::class, [
                new Definition(UidNamer::class),
            ]),
        };
    }
}
