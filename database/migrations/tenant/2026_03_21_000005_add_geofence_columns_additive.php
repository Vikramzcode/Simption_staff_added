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
                if (! Schema::hasColumn('security_settings', 'geofence_enabled')) {
                    $table->boolean('geofence_enabled')->default(true)->after('time_restriction_enabled');
                }

                if (! Schema::hasColumn('security_settings', 'geofence_center_lat')) {
                    $table->decimal('geofence_center_lat', 10, 7)->default(0)->after('geofence_enabled');
                }

                if (! Schema::hasColumn('security_settings', 'geofence_center_lng')) {
                    $table->decimal('geofence_center_lng', 10, 7)->default(0)->after('geofence_center_lat');
                }

                if (! Schema::hasColumn('security_settings', 'geofence_radius_meters')) {
                    $table->unsignedInteger('geofence_radius_meters')->default(20037500)->after('geofence_center_lng');
                }

                if (! Schema::hasColumn('security_settings', 'geofence_max_accuracy_meters')) {
                    $table->unsignedInteger('geofence_max_accuracy_meters')->default(120)->after('geofence_radius_meters');
                }

                if (! Schema::hasColumn('security_settings', 'geofence_max_drift_meters')) {
                    $table->unsignedInteger('geofence_max_drift_meters')->default(750)->after('geofence_max_accuracy_meters');
                }
            });
        }

        if (Schema::hasTable('login_activities')) {
            Schema::table('login_activities', function (Blueprint $table) {
                if (! Schema::hasColumn('login_activities', 'latitude')) {
                    $table->decimal('latitude', 10, 7)->nullable()->after('user_agent');
                }

                if (! Schema::hasColumn('login_activities', 'longitude')) {
                    $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
                }

                if (! Schema::hasColumn('login_activities', 'geo_accuracy_meters')) {
                    $table->decimal('geo_accuracy_meters', 8, 2)->nullable()->after('longitude');
                }
            });
        }

        if (Schema::hasTable('user_sessions')) {
            Schema::table('user_sessions', function (Blueprint $table) {
                if (! Schema::hasColumn('user_sessions', 'login_latitude')) {
                    $table->decimal('login_latitude', 10, 7)->nullable()->after('user_agent');
                }

                if (! Schema::hasColumn('user_sessions', 'login_longitude')) {
                    $table->decimal('login_longitude', 10, 7)->nullable()->after('login_latitude');
                }

                if (! Schema::hasColumn('user_sessions', 'last_latitude')) {
                    $table->decimal('last_latitude', 10, 7)->nullable()->after('login_longitude');
                }

                if (! Schema::hasColumn('user_sessions', 'last_longitude')) {
                    $table->decimal('last_longitude', 10, 7)->nullable()->after('last_latitude');
                }

                if (! Schema::hasColumn('user_sessions', 'last_geo_accuracy_meters')) {
                    $table->decimal('last_geo_accuracy_meters', 8, 2)->nullable()->after('last_longitude');
                }

                if (! Schema::hasColumn('user_sessions', 'last_geo_checked_at')) {
                    $table->timestamp('last_geo_checked_at')->nullable()->after('last_geo_accuracy_meters');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('security_settings')) {
            Schema::table('security_settings', function (Blueprint $table) {
                $drop = [];

                foreach ([
                    'geofence_enabled',
                    'geofence_center_lat',
                    'geofence_center_lng',
                    'geofence_radius_meters',
                    'geofence_max_accuracy_meters',
                    'geofence_max_drift_meters',
                ] as $column) {
                    if (Schema::hasColumn('security_settings', $column)) {
                        $drop[] = $column;
                    }
                }

                if (! empty($drop)) {
                    $table->dropColumn($drop);
                }
            });
        }

        if (Schema::hasTable('login_activities')) {
            Schema::table('login_activities', function (Blueprint $table) {
                $drop = [];

                foreach (['latitude', 'longitude', 'geo_accuracy_meters'] as $column) {
                    if (Schema::hasColumn('login_activities', $column)) {
                        $drop[] = $column;
                    }
                }

                if (! empty($drop)) {
                    $table->dropColumn($drop);
                }
            });
        }

        if (Schema::hasTable('user_sessions')) {
            Schema::table('user_sessions', function (Blueprint $table) {
                $drop = [];

                foreach ([
                    'login_latitude',
                    'login_longitude',
                    'last_latitude',
                    'last_longitude',
                    'last_geo_accuracy_meters',
                    'last_geo_checked_at',
                ] as $column) {
                    if (Schema::hasColumn('user_sessions', $column)) {
                        $drop[] = $column;
                    }
                }

                if (! empty($drop)) {
                    $table->dropColumn($drop);
                }
            });
        }
    }
};
