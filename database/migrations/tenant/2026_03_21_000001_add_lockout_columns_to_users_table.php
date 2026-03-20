<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'is_locked')) {
                $table->boolean('is_locked')->default(false)->after('is_active');
            }

            if (! Schema::hasColumn('users', 'locked_until')) {
                $table->timestamp('locked_until')->nullable()->after('is_locked');
            }

            if (! Schema::hasColumn('users', 'failed_login_attempts')) {
                $table->integer('failed_login_attempts')->default(0)->after('locked_until');
            }

            if (! Schema::hasColumn('users', 'last_failed_attempt')) {
                $table->timestamp('last_failed_attempt')->nullable()->after('failed_login_attempts');
            }
        });

        if (Schema::hasColumn('users', 'is_locked') && ! Schema::hasIndex('users', 'users_is_locked_index')) {
            Schema::table('users', function (Blueprint $table) {
                $table->index('is_locked', 'users_is_locked_index');
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasIndex('users', 'users_is_locked_index')) {
                $table->dropIndex('users_is_locked_index');
            }

            foreach (['last_failed_attempt', 'failed_login_attempts', 'locked_until', 'is_locked'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
