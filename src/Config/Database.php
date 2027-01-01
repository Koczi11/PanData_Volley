<?php

declare(strict_types=1);

namespace App\Config;

final class Database
{
    private ?\PDO $connection = null;

    public function __construct(private readonly Env $env)
    {
    }

    /**
     * Resolves a PostgreSQL PDO DSN and credentials from either DATABASE_URL
     * (standard on Render/Railway/Fly.io) or discrete DB_* / POSTGRES_* env vars.
     *
     * @return array{dsn: string, username: string, password: string, host: string, port: int, database: string}
     */
    public static function resolveConfig(Env $env): array
    {
        $rawDatabaseUrl = $env->has('DATABASE_URL') ? trim($env->require('DATABASE_URL')) : '';
        $overrideSslMode = $env->has('DB_SSLMODE') ? trim($env->require('DB_SSLMODE')) : '';

        if ($rawDatabaseUrl !== '') {
            $parts = parse_url($rawDatabaseUrl);
            if (!is_array($parts)) {
                throw new \RuntimeException('Invalid DATABASE_URL format.');
            }

            $scheme = strtolower((string) ($parts['scheme'] ?? ''));
            if (!in_array($scheme, ['postgres', 'postgresql'], true)) {
                throw new \RuntimeException('DATABASE_URL must use the postgres:// or postgresql:// scheme.');
            }

            $host = trim((string) ($parts['host'] ?? ''));
            $databaseName = ltrim((string) ($parts['path'] ?? ''), '/');
            $username = isset($parts['user']) ? urldecode((string) $parts['user']) : '';
            $password = isset($parts['pass']) ? urldecode((string) $parts['pass']) : '';
            $port = isset($parts['port']) ? (int) $parts['port'] : 5432;

            if ($host === '' || $databaseName === '' || $username === '' || $port <= 0 || $port > 65535) {
                throw new \RuntimeException('DATABASE_URL is missing required host, database, user, or valid port.');
            }

            $queryParams = [];
            if (isset($parts['query']) && is_string($parts['query'])) {
                parse_str($parts['query'], $queryParams);
            }

            $sslMode = $overrideSslMode !== ''
                ? $overrideSslMode
                : (isset($queryParams['sslmode']) && is_string($queryParams['sslmode']) ? trim($queryParams['sslmode']) : '');
        } else {
            $env->requireKeys(
                'DB_HOST',
                'DB_PORT',
                'POSTGRES_DB',
                'POSTGRES_USER',
                'POSTGRES_PASSWORD'
            );

            $host = trim($env->require('DB_HOST'));
            $port = $env->getInt('DB_PORT');
            $databaseName = trim($env->require('POSTGRES_DB'));
            $username = trim($env->require('POSTGRES_USER'));
            $password = $env->require('POSTGRES_PASSWORD');
            $sslMode = $overrideSslMode;
        }

        $dsn = sprintf("pgsql:host=%s;port=%d;dbname=%s;options='--client_encoding=UTF8'", $host, $port, $databaseName);
        if ($sslMode !== '') {
            if (!in_array($sslMode, ['disable', 'allow', 'prefer', 'require', 'verify-ca', 'verify-full'], true)) {
                throw new \RuntimeException('Invalid PostgreSQL sslmode value.');
            }
            $dsn .= ';sslmode=' . $sslMode;
        }

        return [
            'dsn' => $dsn,
            'username' => $username,
            'password' => $password,
            'host' => $host,
            'port' => $port,
            'database' => $databaseName,
        ];
    }

    public function getConnection(): \PDO
    {
        if ($this->connection instanceof \PDO) {
            return $this->connection;
        }

        $config = self::resolveConfig($this->env);

        try {
            $this->connection = new \PDO($config['dsn'], $config['username'], $config['password'], [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (\PDOException $exception) {
            error_log(sprintf(
                'Database connection error (%s:%d/%s): %s',
                $config['host'],
                $config['port'],
                $config['database'],
                $exception->getMessage()
            ));

            throw new \RuntimeException('Database connection failed.', 0, $exception);
        }

        return $this->connection;
    }
}
