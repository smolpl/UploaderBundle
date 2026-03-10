<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\FileStorage;

use OutOfBoundsException;
use RuntimeException;
use Smol\UploaderBundle\FileInfo\FileInfoInterface;
use Smol\UploaderBundle\FileInfo\FilesystemFileInfo;
use Smol\UploaderBundle\FileInfo\TemporaryFileInfo;
use Smol\UploaderBundle\FileInfo\UploadedFileInfo;
use Smol\UploaderBundle\Routing\UrlGeneratorInterface;
use SplFileInfo;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\Finder\Finder;
use UnexpectedValueException;

readonly class FilesystemStorage implements FileStorageInterface, CleanableFileStorageInterface
{
    private string $directory;
    private Filesystem $filesystem;

    public function __construct(
        string $directory,
        private UrlGeneratorInterface $publicUrlGenerator,
        private UrlGeneratorInterface $removeUrlGenerator
    ) {
        if (!is_dir($directory) && !mkdir($directory) && !is_dir($directory)) {
            throw new RuntimeException(sprintf('Directory "%s" was not created', $directory));
        }

        $this->directory = rtrim($directory, '/') . '/';
        $this->filesystem = new Filesystem();
    }

    public function store(string $fileUri, FileInfoInterface $fileInfo): FileInfoInterface
    {
        if ($this->has($fileUri)) {
            return $this->get($fileUri);
        }

        $filePath = $this->makeFilePath($fileUri);
        $this->assertBasePath($filePath);

        if ($fileInfo instanceof UploadedFileInfo) {
            $sfFile = $fileInfo->getUploadedFile()->move(dirname($filePath), basename($filePath));
            return $this->createFileInfoObject($fileUri, $sfFile);
        }

        if ($fileInfo instanceof TemporaryFileInfo) {
            $tmpFileInfo = $fileInfo->getInner();

            if ($tmpFileInfo instanceof FilesystemFileInfo) {
                $this->filesystem->mkdir(dirname($filePath));
                $this->filesystem->rename($tmpFileInfo->getSplFileInfo()->getPathname(), $filePath);
                return $this->createFileInfoObject($fileUri, new SplFileInfo($filePath));
            }

            throw new UnexpectedValueException(
                sprintf('Cannot store temporary file %s in storage %s', $tmpFileInfo::class, self::class)
            );
        }

        throw new UnexpectedValueException(
            sprintf('Cannot store file %s in storage %s', $fileInfo::class, self::class)
        );
    }

    public function remove(string $fileUri): void
    {
        $path = $this->makeFilePath($fileUri);
        $this->assertBasePath($path);
        unlink($path);
    }

    public function get(string $fileUri): ?FileInfoInterface
    {
        $path = $this->makeFilePath($fileUri);
        if (!$this->has($fileUri)) {
            throw new UnexpectedValueException(sprintf('File at path: "%s" not found!', $path));
        }

        return $this->createFileInfoObject($fileUri, new SplFileInfo($path));
    }

    public function has(string $fileUri): bool
    {
        $filePath = $this->makeFilePath($fileUri);

        return Path::isBasePath($this->directory, $filePath) && is_file($filePath);
    }

    public function cleanup(): void
    {
        $finder = (new Finder())
            ->files()
            ->in($this->directory)
            ->date('until yesterday');

        foreach ($finder as $file) {
            @unlink($file->getRealPath());
        }
    }

    private function makeFilePath(string $fileName): string
    {
        return Path::join($this->directory, $fileName);
    }

    private function createFileInfoObject(string $fileUri, SplFileInfo $splFileInfo): FileInfoInterface
    {
        $fileInfo = new FilesystemFileInfo($fileUri, $splFileInfo);
        $fileInfo->setPublicUrl($this->publicUrlGenerator->generate($fileInfo));
        $fileInfo->setDeleteUrl($this->removeUrlGenerator->generate($fileInfo));

        return $fileInfo;
    }

    private function assertBasePath(string $filePath): void
    {
        if (!Path::isBasePath($this->directory, $filePath)) {
            throw new OutOfBoundsException(
                sprintf('Path "%s" is not a base path of "%s".', $this->directory, $filePath)
            );
        }
    }
}
