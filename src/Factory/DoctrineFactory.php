<?php
declare(strict_types=1);
namespace App\Factory;

use Doctrine\DBAL\Configuration as DbalConfiguration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\TypeRegistry;
use Doctrine\ORM\EntityManagerInterface;
use GalacticShrine\Ender\Application\Configuration;
use GalacticShrine\Ender\DoctrineDbal\ConnectionFactory;
use GalacticShrine\Ender\DoctrineGsId\GsIdTypes;
use GalacticShrine\Ender\DoctrineOrm\EntityManagerFactory;
use GalacticShrine\Ender\Runtime\Runtime;

/** Implementation only: connection and mapping settings are supplied by the stored configuration. */
final class DoctrineFactory
{
    public static function Connection(Configuration $Configuration, Runtime $Runtime): Connection
    {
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
        $DbalConfig = (new DbalConfiguration())->setTypeProvider($Registry);
        $Middlewares = [];
        foreach ($Configuration->Get('doctrine.middlewares', []) as $Id) {
            if ($Runtime->Services()->Has($Id)) { $Middlewares[] = $Runtime->Services()->Get($Id); }
        }
        $DbalConfig->setMiddlewares($Middlewares);
        $Connection = ConnectionFactory::Create($Parameters, $DbalConfig);
        $Runtime->OnTerminate(static fn () => $Connection->close());
        return $Connection;
    }
    public static function EntityManager(Connection $Connection, Configuration $Configuration): EntityManagerInterface
    {
        return EntityManagerFactory::Create($Connection, $Configuration->Get('doctrine.entity_paths'));
    }
}