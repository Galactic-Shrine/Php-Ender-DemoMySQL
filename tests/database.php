<?php
declare(strict_types=1);
require dirname(__DIR__) . '/vendor/autoload.php';

use App\Kernel;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use GalacticShrine\Ender\Console\Output\BufferedOutput;
use GalacticShrine\Ender\DotEnv\DotEnv;
use GalacticShrine\Ender\HttpFoundation\Request;

$Root = dirname(__DIR__);
$Manifest = json_decode(file_get_contents($Root . '/composer.json'), true, flags: JSON_THROW_ON_ERROR);
$Mysql = $Manifest['extra']['ender']['storage'] === 'mysql';
$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'test';
$SqlitePath = sys_get_temp_dir() . '/ender-app-sqlite-' . bin2hex(random_bytes(8)) . '/database.sqlite';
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
    $_SERVER['ENDER_TEST_SQLITE_PATH'] = $SqlitePath;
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
$Probe = new Kernel($Root);
$Connection = $Probe->Services()->Get(Connection::class);
$Check(!$Connection->createSchemaManager()->tablesExist(['ender_demo_notes']), 'Test notes table already exists; refusing to modify it.');
$Check(!$Connection->createSchemaManager()->tablesExist(['ender_migration_versions']), 'Test metadata table already exists; refusing to modify it.');
$Probe->Terminate();
try {
    $Run(['migrations:plan']);
    $Run(['migrations:migrate', '--execute']);
    $Run(['migrations:migrate', '--execute']);
    $Output = $Run(['demo:notes', 'add', '<Luna> database test']);
    $Check(preg_match('/Created: [a-f0-9]{64}/', $Output) === 1, 'Canonical GsId missing');
    $Response = (new Kernel($Root))->Handle(new Request('GET', '/'));
    $Check($Response->StatusCode === 200 && str_contains($Response->Content, '&lt;Luna&gt; database test'), 'ORM/HTTP/escaping check failed');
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
    echo $Manifest['name'] . ": database migration, GsId, ORM, HTTP and downgrade passed.\n";
} finally {
    $Probe?->Terminate();
    $Cleanup = new Kernel($Root);
    $Connection = $Cleanup->Services()->Get(Connection::class);
    // Both table names were asserted absent before this test took ownership.
    $Connection->executeStatement('DROP TABLE IF EXISTS ender_demo_notes');
    $Connection->executeStatement('DROP TABLE IF EXISTS ender_migration_versions');
    $Cleanup->Terminate();
    if (!$Mysql && is_file($SqlitePath)) { unlink($SqlitePath); rmdir(dirname($SqlitePath)); }
}
