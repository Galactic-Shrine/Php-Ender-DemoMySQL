<?php
declare(strict_types=1);
namespace App\Service;

use App\Repository\NoteRepository;

final readonly class NoteService
{
    public function __construct(private NoteRepository $Notes) {}
    public function Rows(): array
    {
        return array_map(static fn ($Note): array => ['id' => $Note->Id->ToStorageString(), 'title' => $Note->Title], $this->Notes->All());
    }
    public function Add(string $Title): string { return $this->Notes->Add($Title)->Id->ToStorageString(); }
}
