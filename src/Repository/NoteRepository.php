<?php
declare(strict_types=1);
namespace App\Repository;

use App\Entity\Note;
use Doctrine\ORM\EntityManagerInterface;

final readonly class NoteRepository
{
    public function __construct(private EntityManagerInterface $Manager) {}
    /** @return list<Note> */
    public function All(): array { return $this->Manager->getRepository(Note::class)->findBy([], ['Title' => 'ASC'], 100); }
    public function Add(string $Title): Note
    {
        $Note = new Note($Title);
        $this->Manager->persist($Note);
        $this->Manager->flush();
        return $Note;
    }
}
