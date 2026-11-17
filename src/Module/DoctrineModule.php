<?php
declare(strict_types=1);
namespace App\Module;

use Doctrine\DBAL\Configuration as DbalConfiguration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\TypeRegistry;
use Doctrine\ORM\EntityManagerInterface;
use GalacticShrine\Ender\Application\Configuration;
use GalacticShrine\Ender\Application\ModuleInterface;
use GalacticShrine\Ender\Console\Application;
use GalacticShrine\Ender\DependencyInjection\Container;
use GalacticShrine\Ender\DoctrineConsole\MigrationsCommands;
use GalacticShrine\Ender\DoctrineDbal\ConnectionFactory;
use GalacticShrine\Ender\DoctrineGsId\GsIdTypes;
use GalacticShrine\Ender\DoctrineMigrations\MigrationsFactory;
use GalacticShrine\Ender\DoctrineOrm\EntityManagerFactory;
use GalacticShrine\Ender\Runtime\Runtime;

final class DoctrineModule implements ModuleInterface
{
    public function Register(Container $Services, Configuration $Configuration): void
    {
        $Services->Factory(Connection::class, static function (Container $C) use ($Configuration): Connection {
            $Registry = new TypeRegistry();
            GsIdTypes::Register($Registry);
            $Parameters = $Configuration->Get('doctrine.connection');
            if (isset($Parameters['port'])) { $Parameters['port'] = (int) $Parameters['port']; }
            if (($Parameters['driver'] ?? null) === 'pdo_sqlite' && isset($Parameters['path'])) {
                $Directory = dirname($Parameters['path']);
                if (!is_dir($Directory) && !mkdir($Directory, 0700, true) && !is_dir($Directory)) {
                    throw new \RuntimeException('Cannot create SQLite data directory.');
                }
            }
            $Connection = ConnectionFactory::Create($Parameters, (new DbalConfiguration())->setTypeProvider($Registry));
            $C->Get(Runtime::class)->OnTerminate(static fn () => $Connection->close());
            return $Connection;
        });
        $Services->Factory(EntityManagerInterface::class, static fn (Container $C) => EntityManagerFactory::Create(
            $C->Get(Connection::class), [$Configuration->ProjectDirectory . '/src/Entity']));
        MigrationsCommands::Register($Services->Get(Application::class), static fn () =>
            MigrationsFactory::FromEntityManager($Services->Get(EntityManagerInterface::class),
                ['App\Migrations' => $Configuration->ProjectDirectory . '/migrations']));
    }
}
