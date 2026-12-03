<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * database/schema.sql and database/seed.sql (rebuilt with tools/build-sql.sh) match the
 * migrations: the same tables and columns, every migration listed, and files any MySQL 8 or
 * MariaDB imports (no MariaDB-only sandbox line).
 */
class SchemaFileTest extends TestCase
{
    use RefreshDatabase;

    private function sql(string $file): string
    {
        return (string) file_get_contents(database_path($file));
    }

    /** @return array<string, list<string>> table => columns, from schema.sql */
    private function schemaTables(): array
    {
        preg_match_all('/CREATE TABLE `([a-z0-9_]+)` \((.*?)\n\)/s', $this->sql('schema.sql'), $m, PREG_SET_ORDER);
        $tables = [];
        foreach ($m as [, $table, $body]) {
            preg_match_all('/^\s+`([a-z0-9_]+)` /m', $body, $cols);
            $tables[$table] = $cols[1];
        }

        return $tables;
    }

    public function test_the_schema_file_has_every_table_and_column_the_migrations_make(): void
    {
        $file = $this->schemaTables();
        $migrated = collect(Schema::getTables())->pluck('name')->reject(fn ($t) => str_starts_with($t, 'sqlite_'))->sort()->values()->all();

        $this->assertSame($migrated, collect(array_keys($file))->sort()->values()->all(), 'tables');
        foreach ($migrated as $table) {
            $this->assertEqualsCanonicalizing(Schema::getColumnListing($table), $file[$table], "columns of {$table}");
        }
    }

    public function test_the_schema_file_lists_every_migration(): void
    {
        preg_match_all("/INSERT INTO `migrations` VALUES \(\d+,'([^']+)',1\);/", $this->sql('schema.sql'), $m);
        $files = collect(glob(database_path('migrations/*.php')))->map(fn ($f) => basename($f, '.php'))->sort()->values()->all();

        $this->assertSame($files, collect($m[1])->sort()->values()->all());
    }

    public function test_the_files_import_on_mysql_8_and_mariadb(): void
    {
        foreach (['schema.sql', 'seed.sql'] as $file) {
            $sql = $this->sql($file);
            $this->assertStringNotContainsString('sandbox mode', $sql, "{$file}: MariaDB's sandbox line breaks MySQL");
            $this->assertStringNotContainsString('/*M!', $sql, "{$file}: MariaDB-only comment");
            $this->assertStringStartsWith('-- Aurelle', $sql);
            $this->assertStringContainsString('SET FOREIGN_KEY_CHECKS = 0;', $sql);
        }
        $this->assertStringNotContainsString('DEFINER=', $this->sql('schema.sql'));
    }

    public function test_the_seed_file_is_the_aurelle_demo_shop_in_dollars(): void
    {
        $seed = $this->sql('seed.sql');
        $tables = array_keys($this->schemaTables());
        preg_match_all('/^INSERT INTO `([a-z0-9_]+)`/m', $seed, $m);
        $this->assertSame([], array_values(array_diff(array_unique($m[1]), $tables)), 'every table in seed.sql exists in schema.sql');

        $slugs = array_column(\Database\Seeders\SeedData::load(\Database\Seeders\AurelleSeeder::CATALOG)['products'], 'slug');
        $this->assertCount(30, $slugs);
        foreach ($slugs as $slug) {
            $this->assertStringContainsString("'{$slug}'", $seed, "{$slug} is in seed.sql");
        }
        $this->assertMatchesRegularExpression("/\('USD'|'USD',/", $seed);
        $this->assertStringNotContainsString('stripe_secret', $seed, 'no credentials in the demo data');
    }
}
