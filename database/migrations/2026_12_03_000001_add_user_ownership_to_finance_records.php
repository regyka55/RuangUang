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

        // The users table is in Laravel's main database, so ownership is enforced by scoped queries.
        $schema->table('categories', function (Blueprint $table) {
            $table->unsignedInteger('user_id')->nullable()->after('id');
            $table->dropUnique('categories_name_type_unique');
            $table->unique(['user_id', 'name', 'type'], 'categories_user_name_type_unique');
        });

        $schema->table('transactions', function (Blueprint $table) {
            $table->unsignedInteger('user_id')->nullable()->after('id');
            $table->index('user_id', 'transactions_user_id_index');
        });

        $schema->table('savings', function (Blueprint $table) {
            $table->unsignedInteger('user_id')->nullable()->after('id');
            $table->index('user_id', 'savings_user_id_index');
        });
    }

    public function down(): void
    {
        $schema = Schema::connection('finance');

        $schema->table('categories', function (Blueprint $table) {
            $table->dropUnique('categories_user_name_type_unique');
            $table->dropColumn('user_id');
            $table->unique(['name', 'type'], 'categories_name_type_unique');
        });

        $schema->table('transactions', function (Blueprint $table) {
            $table->dropIndex('transactions_user_id_index');
            $table->dropColumn('user_id');
        });

        $schema->table('savings', function (Blueprint $table) {
            $table->dropIndex('savings_user_id_index');
            $table->dropColumn('user_id');
        });
    }
};
