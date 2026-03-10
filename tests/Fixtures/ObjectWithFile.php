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

#[Uploadable]
class ObjectWithFile
{
    public function __construct(
        #[UploadableField('object', fileProperty: 'file')]
        public ?string $url = null,
        public ?FileInterface $file = null,
    ) {
        $this->setFile($file);
    }

    public function setFile(?FileInterface $file): void
    {
        $this->file = $file;
    }
}
