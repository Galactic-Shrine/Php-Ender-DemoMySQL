<?php
declare(strict_types=1);
namespace App\Module;

use Doctrine\ORM\EntityManagerInterface;
use GalacticShrine\Ender\Application\Configuration;
use GalacticShrine\Ender\Application\ModuleInterface;
use GalacticShrine\Ender\Console\Application;
use GalacticShrine\Ender\DependencyInjection\Container;
use GalacticShrine\Ender\DoctrineConsole\MigrationsCommands;
use GalacticShrine\Ender\DoctrineMigrations\MigrationsFactory;

/** The module's activation and migration namespaces are in the stored configuration. */
final class DoctrineModule implements ModuleInterface
{
    public function Register(Container $Services, Configuration $Configuration): void
    {
        MigrationsCommands::Register($Services->Get(Application::class), static fn () =>
            MigrationsFactory::FromEntityManager($Services->Get(EntityManagerInterface::class), $Configuration->Get('doctrine.migrations')));
    }
}