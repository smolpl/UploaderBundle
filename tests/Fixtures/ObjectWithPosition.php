<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Tests\Fixtures;

use Smol\UploaderBundle\Attribute\Uploadable;
use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\File\FileInterface;

#[Uploadable(withPosition: true)]
class ObjectWithPosition
{
    public function __construct(
        public int $id,
        #[UploadableField('entity_prefix', fileProperty: 'file')]
        public ?string $url = null,
        private ?FileInterface $file = null,
        public ?int $position = null,
    ) {
        $this->setFile($file);
    }

    public function getFile(): ?FileInterface
    {
        return $this->file;
    }

    public function setFile(?FileInterface $file): void
    {
        $this->file = $file;
        $this->url = $file?->getValue();
    }
}
