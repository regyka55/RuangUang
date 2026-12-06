<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'finance';

    public function up(): void
    {
        $schema = Schema::connection('finance');
        $tables = ['categories', 'transactions', 'savings'];
        $existingTables = array_filter($tables, fn ($table) => $schema->hasTable($table));

        if (count($existingTables) === count($tables)) {
            return;
        }
        if (count($existingTables) > 0) {
            throw new RuntimeException('Finance database has a partial schema; no tables were changed.');
        }

        $schema->create('categories', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 80);
            $table->enum('type', ['income', 'expense', 'both'])->default('expense');
            $table->char('color', 7)->default('#6366f1');
            $table->decimal('budget_amount', 15, 2)->unsigned()->nullable();
            $table->timestamps();
            $table->unique(['name', 'type'], 'categories_name_type_unique');
        });

        $schema->create('transactions', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('category_id')->nullable();
            $table->enum('type', ['income', 'expense']);
            $table->string('description', 180);
            $table->decimal('amount', 15, 2)->unsigned();
            $table->date('transaction_date');
            $table->timestamps();
            $table->index(['transaction_date', 'type'], 'transactions_date_type_index');
            $table->foreign('category_id')
                ->references('id')
                ->on('categories')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });

        $schema->create('savings', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 120);
            $table->decimal('target_amount', 15, 2)->unsigned();
            $table->decimal('saved_amount', 15, 2)->unsigned()->default(0);
            $table->date('target_date')->nullable();
            $table->char('color', 7)->default('#6366f1');
            $table->timestamps();
            $table->index('target_date', 'savings_target_date_index');
        });

        $schema->create('laravel_finance_dashboard_schema', function (Blueprint $table) {
            $table->id();
        });
    }

    public function down(): void
    {
        $schema = Schema::connection('finance');
        if (!$schema->hasTable('laravel_finance_dashboard_schema')) {
            return;
        }

        $schema->dropIfExists('transactions');
        $schema->dropIfExists('categories');
        $schema->dropIfExists('savings');
        $schema->dropIfExists('laravel_finance_dashboard_schema');
    }
};
