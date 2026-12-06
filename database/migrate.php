<?php
declare(strict_types=1);

// Usage (from the project root):
//   php database/migrate.php           applies every .sql file in database/migrations once
// Requires DB_* values in .env.

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$pdo = Database::pdo();
$pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
    filename VARCHAR(255) PRIMARY KEY,
    applied_at DATETIME NOT NULL
) ENGINE=InnoDB');

$done = $pdo->query('SELECT filename FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
$files = glob(BASE_PATH . '/database/migrations/*.sql') ?: [];
sort($files);

foreach ($files as $file) {
    $name = basename($file);
    if (in_array($name, $done, true)) {
        continue;
    }
    echo "Applying $name ... ";
    // MySQL DDL auto-commits, so there is no transaction to roll back if a statement fails.
    $pdo->exec(file_get_contents($file));
    $pdo->prepare('INSERT INTO schema_migrations (filename, applied_at) VALUES (?, NOW())')->execute([$name]);
    echo "done\n";
}
echo "Migrations complete.\n";
