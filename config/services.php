<?php
declare(strict_types=1);

use App\Command\NoteCommand;
use App\Controller\HomeController;
use App\Repository\NoteRepository;
use App\Service\NoteService;
use Doctrine\ORM\EntityManagerInterface;
use GalacticShrine\Ender\Application\Configuration;
use GalacticShrine\Ender\Console\Application;
use GalacticShrine\Ender\DependencyInjection\Container;
use GalacticShrine\Ender\WebAppBundle\WebApplication;

return static function (Container $Services, Configuration $Configuration): void {
    $Services->Factory(NoteRepository::class, static fn (Container $C) => new NoteRepository($C->Get(EntityManagerInterface::class)));
    $Services->Factory(NoteService::class, static fn (Container $C) => new NoteService($C->Get(NoteRepository::class)));
    $Services->Factory(HomeController::class, static fn (Container $C) =>
        new HomeController($C->Get(WebApplication::class), $C->Get(NoteService::class), $Configuration));
    $Services->Get(Application::class)->Add(new NoteCommand(static fn () => $Services->Get(NoteService::class)));
};
