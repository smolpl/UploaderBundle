<?php

/*
 * @author       Kamil Smolak <kamil@smol.pl>
 * @link         https://www.smol.pl
 * @copyright    Copyright (c) 2026 Kamil Smolak
 */

namespace Smol\UploaderBundle\Tests\Functional\TestApp\Entity;

use Doctrine\ORM\Mapping as ORM;
use Smol\UploaderBundle\Attribute\Uploadable;
use Smol\UploaderBundle\Attribute\UploadableField;
use Smol\UploaderBundle\File\FileInterface;

#[Uploadable]
#[ORM\Entity]
class EntityWithFile
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public int $id;

    #[ORM\Column(type: 'datetime_immutable')]
    public \DateTimeInterface $updatedAt;

    public function __construct(
        #[ORM\Column]
        #[UploadableField('entity_prefix', fileProperty: 'file')]
        public ?string $url = null,
        private ?FileInterface $file = null,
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

        //this is needed to trigger the update of the entity
        $this->updatedAt = new \DateTimeImmutable();
    }
}
