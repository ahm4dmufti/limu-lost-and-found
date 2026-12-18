<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PDO;
use PDOException;

/**
 * Creates the MySQL database named in .env when it does not exist yet.
 *
 * Used by the first-time setup in dev.bat / dev.sh, because `migrate` cannot run
 * against a database that is not there.
 */
class CreateDatabase extends Command
{
    /**
     * @var string
     */
    protected $signature = 'liu:create-database';

    /**
     * @var string
     */
    protected $description = 'Create the MySQL database from .env if it does not exist';

    /**
     * Connect to the server without selecting a database and create it.
     */
    public function handle(): int
    {
        $config = config('database.connections.'.config('database.default'));

        if (($config['driver'] ?? null) !== 'mysql') {
            $this->components->info('Not a MySQL connection, nothing to create.');

            return self::SUCCESS;
        }

        $database = $config['database'];

        try {
            $pdo = new PDO(
                "mysql:host={$config['host']};port={$config['port']}",
                $config['username'],
                $config['password'] ?? '',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
            );

            // Identifier names cannot be bound, so quote it by hand.
            $name = str_replace('`', '``', $database);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        } catch (PDOException $e) {
            $this->components->error('Could not reach MySQL: '.$e->getMessage());
            $this->line('Is MySQL running, and are DB_HOST / DB_USERNAME / DB_PASSWORD in .env correct?');

            return self::FAILURE;
        }

        $this->components->info("Database [{$database}] is ready.");

        return self::SUCCESS;
    }
}
