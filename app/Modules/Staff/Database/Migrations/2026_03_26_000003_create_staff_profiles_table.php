<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('staff_departments')->nullOnDelete();
            $table->foreignId('staff_type_id')->nullable()->constrained('staff_types')->nullOnDelete();
            $table->string('employee_code')->nullable()->unique();
            $table->string('designation')->nullable();
            $table->date('joined_on')->nullable();
            $table->string('permission_visibility', 20)->default('role_only')->index();
            $table->json('visible_permissions')->nullable();
            $table->timestamps();

            $table->index(['department_id', 'staff_type_id'], 'staff_profiles_dept_type_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_profiles');
    }
};
