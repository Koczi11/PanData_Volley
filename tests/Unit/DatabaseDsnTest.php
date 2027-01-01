<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Config\Database;
use App\Config\Env;
use PHPUnit\Framework\TestCase;

final class DatabaseDsnTest extends TestCase
{
    public function testResolvesDiscreteEnvironmentVariables(): void
    {
        $env = new Env([
            'DB_HOST' => 'db',
            'DB_PORT' => '5432',
            'POSTGRES_DB' => 'pandata_volley',
            'POSTGRES_USER' => 'pandata',
            'POSTGRES_PASSWORD' => 'secret',
        ]);

        $config = Database::resolveConfig($env);

        self::assertSame("pgsql:host=db;port=5432;dbname=pandata_volley;options='--client_encoding=UTF8'", $config['dsn']);
        self::assertSame('pandata', $config['username']);
        self::assertSame('secret', $config['password']);
        self::assertSame('db', $config['host']);
        self::assertSame(5432, $config['port']);
        self::assertSame('pandata_volley', $config['database']);
    }

    public function testResolvesDatabaseUrlWithDefaultPortAndSslMode(): void
    {
        $env = new Env([
            'DATABASE_URL' => 'postgres://app_user:p%40ssword@dpg-example.render.com/pandata_prod?sslmode=require',
        ]);

        $config = Database::resolveConfig($env);

        self::assertSame(
            "pgsql:host=dpg-example.render.com;port=5432;dbname=pandata_prod;options='--client_encoding=UTF8';sslmode=require",
            $config['dsn']
        );
        self::assertSame('app_user', $config['username']);
        self::assertSame('p@ssword', $config['password']);
        self::assertSame(5432, $config['port']);
    }

    public function testResolvesPostgresqlSchemeWithCustomPortAndEnvSslOverride(): void
    {
        $env = new Env([
            'DATABASE_URL' => 'postgresql://clouduser:cloudpass@db.example.internal:6543/volley?sslmode=prefer',
            'DB_SSLMODE' => 'verify-full',
        ]);

        $config = Database::resolveConfig($env);

        self::assertStringContainsString('port=6543;', $config['dsn']);
        self::assertStringEndsWith(';sslmode=verify-full', $config['dsn']);
    }

    public function testRejectsInvalidDatabaseUrlScheme(): void
    {
        $env = new Env([
            'DATABASE_URL' => 'mysql://user:pass@localhost:3306/app',
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('postgres:// or postgresql://');
        Database::resolveConfig($env);
    }

    public function testRejectsIncompleteDatabaseUrl(): void
    {
        $env = new Env([
            'DATABASE_URL' => 'postgres://onlyhost.example.com',
        ]);

        $this->expectException(\RuntimeException::class);
        Database::resolveConfig($env);
    }

    public function testRejectsInvalidSslMode(): void
    {
        $env = new Env([
            'DATABASE_URL' => 'postgres://user:pass@localhost:5432/app?sslmode=invalid',
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid PostgreSQL sslmode');
        Database::resolveConfig($env);
    }
}
