<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// These tables store status 1 = Active, 2 = Void, but the column was created as
// a boolean (PostgreSQL) / bit (SQL Server), which cannot hold 2.
// PostgreSQL rejects the update; SQL Server silently stores 1, so a voided
// document still looks active. This changes the column to a small integer.
return new class extends Migration {
    private array $tables = ['awol_orders', 'assignment_orders', 'relieved_orders', 'back_to_works', 'backtoworks'];

    public function up(): void
    {
        $driver = DB::getDriverName();

        foreach ($this->tables as $table) {
            match ($driver) {
                'pgsql' => $this->postgres($table),
                'sqlsrv' => $this->sqlServer($table),
                default => null,
            };
        }
    }

    private function postgres(string $table): void
    {
        $found = DB::selectOne(
            "select 1 as found from information_schema.columns
             where table_schema = current_schema() and table_name = ? and column_name = 'status' and data_type = 'boolean'",
            [$table]
        );

        if (!$found) {
            return;
        }

        DB::statement("alter table \"{$table}\" alter column status drop default");
        DB::statement("alter table \"{$table}\" alter column status type smallint using (case when status then 1 else 0 end)");
        DB::statement("alter table \"{$table}\" alter column status set default 1");
    }

    private function sqlServer(string $table): void
    {
        $found = DB::selectOne(
            "select 1 as found from information_schema.columns
             where table_schema = schema_name() and table_name = ? and column_name = 'status' and data_type = 'bit'",
            [$table]
        );

        if (!$found) {
            return;
        }

        // SQL Server keeps the default as a named constraint that must be dropped first.
        DB::unprepared("
            DECLARE @constraint nvarchar(200);
            SELECT @constraint = dc.name
            FROM sys.default_constraints dc
            JOIN sys.columns c ON c.object_id = dc.parent_object_id AND c.column_id = dc.parent_column_id
            WHERE dc.parent_object_id = OBJECT_ID('{$table}') AND c.name = 'status';
            IF @constraint IS NOT NULL EXEC('ALTER TABLE [{$table}] DROP CONSTRAINT [' + @constraint + ']');
            ALTER TABLE [{$table}] ALTER COLUMN status tinyint NOT NULL;
            ALTER TABLE [{$table}] ADD DEFAULT 1 FOR status;
        ");
    }

    public function down(): void
    {
        // Not reversible: values such as 2 cannot go back to boolean.
    }
};