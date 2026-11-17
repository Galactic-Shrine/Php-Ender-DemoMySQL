<?php
declare(strict_types=1);
require dirname(__DIR__) . '/vendor/autoload.php';

use App\Kernel;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use GalacticShrine\Ender\Application\Bootstrap;
use GalacticShrine\Ender\Console\Output\BufferedOutput;
use GalacticShrine\Ender\DoctrineDbal\ConnectionFactory;
use GalacticShrine\Ender\DotEnv\DotEnv;
use GalacticShrine\Ender\HttpFoundation\Request;

$Root = dirname(__DIR__);
$Manifest = json_decode(file_get_contents($Root . '/composer.json'), true, flags: JSON_THROW_ON_ERROR);
$Mysql = $Manifest['extra']['ender']['storage'] === 'mysql';
$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'test';
$_SERVER['ENDER_CONFIG_BACKEND'] = $Mysql ? 'mysql' : 'sqlite';
$_SERVER['ENDER_CONFIG_KEY'] = 'test.application.' . bin2hex(random_bytes(8));
$Directory = sys_get_temp_dir() . '/ender-app-database-' . bin2hex(random_bytes(8));
$SqlitePath = $Directory . '/database.sqlite';
if ($Mysql) {
    $Database = getenv('ENDER_TEST_APP_DATABASE');
    if (!is_string($Database) || preg_match('/\Aender_test_[a-z0-9_]+\z/', $Database) !== 1) {
        throw new RuntimeException('Set ENDER_TEST_APP_DATABASE to a dedicated ender_test_* database.');
    }
    $_SERVER['DB_NAME'] = $Database;
    if (getenv('DB_PASSWORD') === false && is_file($Root . '/.env.local')) {
        $Local = (new DotEnv())->Parse(file_get_contents($Root . '/.env.local'));
        $_SERVER['DB_PASSWORD'] = $Local['DB_PASSWORD'] ?? '';
    }
} else {
    mkdir($Directory, 0700);
    $_SERVER['ENDER_TEST_SQLITE_PATH'] = $SqlitePath;
    $_SERVER['ENDER_CONFIG_PATH'] = $Directory . '/config.sqlite';
}
$Check = static function (bool $Condition, string $Message): void {
    if (!$Condition) { throw new RuntimeException($Message); }
};
$Run = static function (array $Arguments) use ($Root): string {
    $Output = new BufferedOutput();
    if ((new Kernel($Root))->Console($Arguments, $Output) !== 0) {
        throw new RuntimeException('Command failed: ' . implode(' ', $Arguments) . '; ' . $Output->GetStderr());
    }
    return $Output->GetStdout();
};
$Bootstrap = Bootstrap::FromDirectory($Root);
$ConfigConnection = ConnectionFactory::Create($Bootstrap->ConnectionParameters());
if ($Mysql) {
    $Check(!$ConfigConnection->createSchemaManager()->tablesExist(['ender_demo_notes']), 'Test notes table exists; refusing to modify it.');
    $Check(!$ConfigConnection->createSchemaManager()->tablesExist(['ender_migration_versions']), 'Test migration metadata exists; refusing to modify it.');
}
$Initialized = false;
$Probe = null;
try {
    $Run(['config:init', '--file=' . $Root . '/resources/configuration.initial.json', '--execute']);
    $Initialized = true;
    $Check(str_contains($Run(['config:status']), 'Backend: ' . ($Mysql ? 'mysql' : 'sqlite')), 'Wrong configuration backend');
    $Run(['migrations:plan']);
    $Run(['migrations:migrate', '--execute']);
    $Run(['migrations:migrate', '--execute']);
    $Output = $Run(['demo:notes', 'add', '<Luna> database test']);
    $Check(preg_match('/Created: [a-f0-9]{64}/', $Output) === 1, 'Canonical GsId missing');
    $Response = (new Kernel($Root))->Handle(new Request('GET', '/'));
    $Check($Response->StatusCode === 200 && str_contains($Response->Content, '&lt;Luna&gt; database test'), 'ORM/HTTP/escaping failed');
    $Probe = new Kernel($Root);
    $Manager = $Probe->Services()->Get(EntityManagerInterface::class);
    $DbalConfig = $Manager->getConnection()->getConfiguration();
    $PreviousFilter = $DbalConfig->getSchemaAssetsFilter();
    $DbalConfig->setSchemaAssetsFilter(static fn (string $Name): bool => $Name === 'ender_demo_notes');
    try { $Diff = (new SchemaTool($Manager))->getUpdateSchemaSql($Manager->getMetadataFactory()->getAllMetadata()); }
    finally { $DbalConfig->setSchemaAssetsFilter($PreviousFilter); }
    $Check($Diff === [], 'Migration and entity schemas differ: ' . implode('; ', $Diff));
    $Probe->Terminate();
    $Run(['migrations:migrate', '--target=0', '--execute']);
    $Probe = new Kernel($Root);
    $Connection = $Probe->Services()->Get(Connection::class);
    $Check(!$Connection->createSchemaManager()->tablesExist(['ender_demo_notes']), 'Downgrade left the notes table');
    $Check((int) $Connection->fetchOne('SELECT COUNT(*) FROM ender_migration_versions') === 0, 'Downgrade tracking failed');
    echo $Manifest['name'] . ": stored configuration, migration, GsId, ORM, HTTP and downgrade passed.\n";
} finally {
    $Probe?->Terminate();
    if ($Initialized) {
        $Cleanup = new Kernel($Root);
        $Connection = $Cleanup->Services()->Get(Connection::class);
        // The test owns these tables only in its disposable schema/file.
        $Connection->executeStatement('DROP TABLE IF EXISTS ender_demo_notes');
        $Connection->executeStatement('DROP TABLE IF EXISTS ender_migration_versions');
        $Cleanup->Terminate();
        $ConfigConnection->executeStatement('DELETE FROM ender_documents WHERE document_key = ?', [$Bootstrap->Key]);
    }
    $ConfigConnection->close();
    gc_collect_cycles();
    if (!$Mysql) {
        foreach (glob($Directory . '/*') ?: [] as $File) { unlink($File); }
        rmdir($Directory);
    }
}