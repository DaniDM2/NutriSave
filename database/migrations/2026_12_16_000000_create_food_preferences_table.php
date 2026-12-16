<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('kind');
            $table->string('name', 80);
            $table->string('reason')->nullable();
            $table->timestamps();
        });

        $this->addKindShapeCheck();

        DB::statement(<<<'SQL'
            create unique index food_preferences_include_household_name_unique
            on food_preferences (household_id, name)
            where kind = 'include'
        SQL);

        DB::statement(<<<'SQL'
            create unique index food_preferences_exclude_household_user_name_unique
            on food_preferences (household_id, user_id, name)
            where kind = 'exclude'
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('food_preferences');
    }

    private function addKindShapeCheck(): void
    {
        $expression = <<<'SQL'
(kind = 'include' and user_id is null and reason is null)
or (kind = 'exclude' and user_id is not null and reason is not null)
SQL;

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::statement(
                'alter table food_preferences add constraint food_preferences_kind_shape_check check ('.$expression.')',
            );

            return;
        }

        if ($driver === 'sqlite') {
            // SQLite cannot add a CHECK constraint with ALTER TABLE.
            $this->addSqliteKindShapeCheck($expression);

            return;
        }

        throw new RuntimeException('Unsupported driver for food_preferences check: '.$driver);
    }

    private function addSqliteKindShapeCheck(string $expression): void
    {
        $sql = DB::scalar(
            "select sql from sqlite_master where type = 'table' and name = 'food_preferences'",
        );

        if (! is_string($sql) || ! str_ends_with(rtrim($sql), ')')) {
            throw new RuntimeException('Unexpected food_preferences table definition.');
        }

        $checked = substr(rtrim($sql), 0, -1).', check ('.$expression.'))';

        Schema::getConnection()->unprepared('pragma foreign_keys = off');
        DB::statement('alter table food_preferences rename to food_preferences_unchecked');
        DB::statement($checked);
        DB::statement('insert into food_preferences select * from food_preferences_unchecked');
        DB::statement('drop table food_preferences_unchecked');
        Schema::getConnection()->unprepared('pragma foreign_keys = on');
    }
};
