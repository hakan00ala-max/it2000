<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Some shared hosts create tables as MyISAM by default; its 1000-byte key limit makes the very first
 * migration fail with "1071 Specified key was too long" on utf8mb4 string indexes. Tables must be InnoDB.
 */
class DatabaseEngineTest extends TestCase
{
    public function test_mysql_and_mariadb_connections_create_innodb_tables_by_default(): void
    {
        $this->assertSame('InnoDB', config('database.connections.mysql.engine'));
        $this->assertSame('InnoDB', config('database.connections.mariadb.engine'));
    }

    public function test_string_length_is_laravel_default_unless_configured(): void
    {
        $this->assertEmpty(config('database.default_string_length'));
    }

    public function test_all_tables_are_innodb_when_running_on_mysql(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('only meaningful on MySQL/MariaDB');
        }
        $this->artisan('migrate');
        $other = collect(DB::select("select table_name as t, engine as e from information_schema.tables where table_schema = database() and table_type = 'BASE TABLE' and engine <> 'InnoDB'"));
        $this->assertTrue($other->isEmpty(), 'non-InnoDB tables: '.$other->pluck('t')->join(', '));
    }
}
