<?php
declare(strict_types=1);
namespace App\Command;

use App\Service\NoteService;
use GalacticShrine\Ender\Console\Command\CommandInterface;
use GalacticShrine\Ender\Console\Output\OutputInterface;

final readonly class NoteCommand implements CommandInterface
{
    /** @param \Closure():NoteService $Service Lazy: help and list do not connect to SQL. */
    public function __construct(private \Closure $Service) {}
    public function GetName(): string { return 'demo:notes'; }
    public function GetDescription(): string { return 'List notes, or create one with: demo:notes add "Title"'; }
    public function Execute(array $Arguments, OutputInterface $Output): int
    {
        if ($Arguments === []) {
            foreach (($this->Service)()->Rows() as $Row) { $Output->Writeln($Row['id'] . ' ' . $Row['title']); }
            return 0;
        }
        if (count($Arguments) === 2 && $Arguments[0] === 'add') {
            $Output->Writeln('Created: ' . ($this->Service)()->Add($Arguments[1]));
            return 0;
        }
        $Output->Writeln($this->GetDescription(), true);
        return 2;
    }
}
