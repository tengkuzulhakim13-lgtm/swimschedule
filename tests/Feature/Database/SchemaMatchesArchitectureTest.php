<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * C7: the migrated schema matches memory-bank/architecture.md section 3, column by column.
 * The expected columns are read from the document itself, so the two cannot drift apart.
 */
class SchemaMatchesArchitectureTest extends TestCase
{
    use RefreshDatabase;

    private const FRAMEWORK_TABLES = [
        'migrations', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
    ];

    /** Laravel's own notifications table, described in words in architecture.md. */
    private const NOTIFICATIONS = [
        'id' => false, 'type' => false, 'notifiable_type' => false, 'notifiable_id' => false, 'data' => false, 'read_at' => true,
    ];

    public function test_every_documented_table_has_exactly_the_documented_columns(): void
    {
        $documented = $this->documentedTables();
        $this->assertCount(24, $documented, 'architecture.md should describe 24 application tables.');

        foreach ($documented as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "Table [{$table}] is missing.");

            $expected = array_keys($columns + ['created_at' => true, 'updated_at' => true]);
            $actual = Schema::getColumnListing($table);
            sort($expected);
            sort($actual);

            $this->assertSame($expected, $actual, "Columns of [{$table}] differ from architecture.md.");
        }
    }

    public function test_nullable_columns_match_the_document(): void
    {
        foreach ($this->documentedTables() as $table => $columns) {
            $actual = collect(Schema::getColumns($table))->pluck('nullable', 'name');

            foreach ($columns as $column => $nullable) {
                $this->assertArrayHasKey($column, $actual->all(), "[{$table}.{$column}] is missing.");
                $this->assertSame($nullable, $actual[$column], "[{$table}.{$column}] should be ".($nullable ? 'nullable' : 'NOT NULL').'.');
            }
        }
    }

    public function test_there_are_no_undocumented_tables(): void
    {
        $expected = array_merge(array_keys($this->documentedTables()), self::FRAMEWORK_TABLES);
        $actual = collect(Schema::getTables())->pluck('name')->reject(fn ($name) => str_starts_with($name, 'sqlite_'))->all();
        sort($expected);
        sort($actual);

        $this->assertSame($expected, $actual);
    }

    public function test_documented_unique_rules_exist(): void
    {
        $unique = [
            'users' => [['username'], ['email'], ['telegram_chat_id'], ['admin_slot']],
            'telegram_link_tokens' => [['token_hash']],
            'admins' => [['user_id']],
            'instructors' => [['user_id']],
            'members' => [['user_id']],
            'skill_levels' => [['name']],
            'pools' => [['name']],
            'packages' => [['name']],
            'bookings' => [['swimmer_id', 'class_session_id']],
            'waitlist_entries' => [['swimmer_id', 'class_session_id']],
            'payments' => [['enrolment_id']],
            'swimmer_certificates' => [['enrolment_id']],
            'public_holidays' => [['holiday_date', 'name']],
        ];

        foreach ($unique as $table => $sets) {
            $indexes = collect(Schema::getIndexes($table))->where('unique', true)->pluck('columns')->all();

            foreach ($sets as $columns) {
                $this->assertContains($columns, $indexes, "[{$table}] needs a unique index on (".implode(', ', $columns).').');
            }
        }
    }

    /**
     * Tables in architecture.md section 3, each as [column => nullable].
     *
     * @return array<string, array<string, bool>>
     */
    private function documentedTables(): array
    {
        $markdown = file_get_contents(base_path('memory-bank/architecture.md'));
        $section = substr($markdown, strpos($markdown, '## 3. Database schema'), strpos($markdown, '## 4.') - strpos($markdown, '## 3. Database schema'));
        $tables = [];

        foreach (preg_split('/^### /m', $section) as $block) {
            $table = strtok($block, " \n");

            if ($table === false || str_starts_with($block, '## ') || $table === 'Laravel') {
                continue;
            }

            $tables[$table] = $table === 'notifications' ? self::NOTIFICATIONS : $this->columnsIn($block);
        }

        return $tables;
    }

    /** @return array<string, bool> column => nullable */
    private function columnsIn(string $block): array
    {
        $rows = array_values(array_filter(
            array_map('trim', explode("\n", $block)),
            fn ($line) => str_starts_with($line, '|') && ! str_starts_with($line, '|---'),
        ));
        $columns = [];

        if (isset($rows[0]) && str_starts_with($rows[0], '| Column |')) {
            // Row format: | name | type | notes |  ("start_time / end_time" names two columns)
            foreach (array_slice($rows, 1) as $row) {
                [$names, $type] = array_map('trim', array_slice(explode('|', $row), 1, 2));
                foreach (explode(' / ', $names) as $name) {
                    $columns[$name] = (bool) preg_match('/\bnull\b/', $type);
                }
            }
        } elseif (isset($rows[0])) {
            // One-line format: | id PK | user_id FK UQ -> users | full_name string | ...
            foreach (array_filter(array_map('trim', explode('|', $rows[0]))) as $cell) {
                $columns[strtok($cell, ' ')] = (bool) preg_match('/\bnull\b/', $cell);
            }
        }

        return $columns;
    }
}
