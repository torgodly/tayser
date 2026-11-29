<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;
use Database\Seeders\PermissionCatalogueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

/**
 * PostgreSQL concurrency harness (group `pg-concurrency`): the setup is committed, so forked
 * processes see it, and each fork runs one closure on its own connection, all released at the
 * same instant. Outcomes come back through files; a deadlock (SQLSTATE 40P01) is reported as such.
 * Tables (but the migrated settings) are truncated and the permission catalogue reseeded around
 * every test, so the Feature suite's transactional tests find the database as freshly migrated.
 */
final class Concurrency
{
    public const string OK = 'ok';

    public const string DEADLOCK = 'deadlock';

    public static function prepare(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql' || ! function_exists('pcntl_fork')) {
            test()->markTestSkipped('PostgreSQL concurrency tests need pdo_pgsql and pcntl.');
        }

        if (! RefreshDatabaseState::$migrated) {
            Artisan::call('migrate:fresh', ['--seed' => true, '--seeder' => PermissionCatalogueSeeder::class]);
            RefreshDatabaseState::$migrated = true;

            return;
        }

        self::truncate();
    }

    public static function cleanUp(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            self::truncate();
        }
    }

    /**
     * Runs every closure in its own forked process, released together, and returns each outcome:
     * `ok`, `deadlock`, or the exception's class and message.
     *
     * @param  list<Closure(): mixed>  $closures
     * @return list<string>
     */
    public static function race(array $closures): array
    {
        DB::disconnect();
        $dir = sys_get_temp_dir().'/pg-race-'.Str::random(12);
        mkdir($dir);
        $startAt = microtime(true) + 0.5;
        $children = [];

        foreach ($closures as $index => $closure) {
            $pid = pcntl_fork();

            if ($pid === 0) {
                self::child($closure, "{$dir}/{$index}", $startAt);
            }

            $children[$index] = $pid;
        }

        foreach ($children as $pid) {
            pcntl_waitpid($pid, $status);
        }

        $outcomes = array_map(fn (int $index): string => (string) @file_get_contents("{$dir}/{$index}") ?: 'no outcome (child crashed)', array_keys($closures));
        array_map('unlink', glob("{$dir}/*") ?: []);
        rmdir($dir);
        DB::reconnect();

        return $outcomes;
    }

    /**
     * @param  list<string>  $outcomes
     */
    public static function deadlocks(array $outcomes): int
    {
        return count(array_filter($outcomes, fn (string $outcome): bool => $outcome === self::DEADLOCK));
    }

    /**
     * @param  Closure(): mixed  $closure
     */
    private static function child(Closure $closure, string $file, float $startAt): never
    {
        DB::purge();

        try {
            DB::connection()->getPdo();

            while (microtime(true) < $startAt) {
                usleep(200);
            }

            $closure();
            $outcome = self::OK;
        } catch (Throwable $e) {
            $outcome = self::describe($e);
        }

        file_put_contents($file, $outcome);
        DB::disconnect();
        posix_kill(posix_getpid(), SIGKILL);

        exit(0);
    }

    private static function describe(Throwable $e): string
    {
        for ($cause = $e; $cause !== null; $cause = $cause->getPrevious()) {
            if (str_contains($cause->getMessage(), '40P01') || str_contains(strtolower($cause->getMessage()), 'deadlock detected')) {
                return self::DEADLOCK;
            }
        }

        return $e::class.': '.Str::limit($e->getMessage(), 300);
    }

    private static function truncate(): void
    {
        $tables = collect(DB::select("select tablename from pg_tables where schemaname = current_schema() and tablename not in ('migrations', 'settings')"))
            ->map(fn (object $row): string => '"'.$row->tablename.'"')->implode(', ');

        if ($tables !== '') {
            // The append-only tables refuse a truncate through triggers; replica mode skips them.
            DB::statement("set session_replication_role = 'replica'");
            DB::statement("truncate table {$tables} restart identity cascade");
            DB::statement("set session_replication_role = 'origin'");
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        app(PermissionCatalogueSeeder::class)->run();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
