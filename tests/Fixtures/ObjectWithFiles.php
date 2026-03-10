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
class ObjectWithFiles
{
    public function __construct(
        #[UploadableField('object', 'firstFile')]
        public ?string $first = null,
        public ?FileInterface $firstFile = null,

        #[UploadableField('object', 'secondFile')]
        public ?string $second = null,
        public ?FileInterface $secondFile = null,
    ) {
    }
}
