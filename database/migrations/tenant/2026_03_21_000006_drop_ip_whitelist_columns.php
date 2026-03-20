<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('security_settings')) {
            Schema::table('security_settings', function (Blueprint $table) {
                if (Schema::hasColumn('security_settings', 'ip_whitelist_enabled')) {
                    $table->dropColumn('ip_whitelist_enabled');
                }
            });
        }

        if (Schema::hasTable('user_access_rules')) {
            Schema::table('user_access_rules', function (Blueprint $table) {
                if (Schema::hasColumn('user_access_rules', 'allowed_ip_addresses')) {
                    $table->dropColumn('allowed_ip_addresses');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('security_settings')) {
            Schema::table('security_settings', function (Blueprint $table) {
                if (! Schema::hasColumn('security_settings', 'ip_whitelist_enabled')) {
                    $table->boolean('ip_whitelist_enabled')->default(false)->after('time_restriction_enabled');
                }
            });
        }

        if (Schema::hasTable('user_access_rules')) {
            Schema::table('user_access_rules', function (Blueprint $table) {
                if (! Schema::hasColumn('user_access_rules', 'allowed_ip_addresses')) {
                    $table->json('allowed_ip_addresses')->nullable()->after('description');
                }
            });
        }
    }
};
