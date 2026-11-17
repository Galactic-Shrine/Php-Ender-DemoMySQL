<?php
declare(strict_types=1);
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use GalacticShrine\Ender\Bridge\GsId\GsIdIdentifier;
use GalacticShrine\Ender\DoctrineGsId\GsIdType;
use GalacticShrine\GsId\GsId;

#[ORM\Entity]
#[ORM\Table(name: 'ender_demo_notes')]
class Note
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', type: GsIdType::NAME)]
    public GsIdIdentifier $Id;

    #[ORM\Column(name: 'title', length: 160)]
    public string $Title;

    public function __construct(string $Title)
    {
        if ($Title === '' || strlen($Title) > 160) { throw new \InvalidArgumentException('A title of 1 to 160 bytes is required.'); }
        $this->Id = new GsIdIdentifier(GsId::newGsId());
        $this->Title = $Title;
    }
}
