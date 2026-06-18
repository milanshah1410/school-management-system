<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email');
            $table->string('avatar')->nullable()->after('phone');
            $table->enum('status', ['active', 'inactive'])->default('active')->after('avatar');
            $table->enum('user_type', ['super_admin', 'admin', 'principal', 'vice_principal', 'teacher', 'class_teacher', 'student', 'parent', 'accountant', 'librarian', 'receptionist', 'transport_manager', 'staff'])->default('admin')->after('status');
            $table->string('employee_id')->nullable()->after('user_type');
            $table->timestamp('last_login_at')->nullable()->after('employee_id');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->boolean('two_factor_enabled')->default(false)->after('last_login_ip');
            $table->string('two_factor_secret')->nullable()->after('two_factor_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'avatar', 'status', 'user_type', 'employee_id', 'last_login_at', 'last_login_ip', 'two_factor_enabled', 'two_factor_secret']);
        });
    }
};
