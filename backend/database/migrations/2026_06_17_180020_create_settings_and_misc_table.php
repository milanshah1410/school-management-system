<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type', 20)->default('string')->comment('string, boolean, integer, json');
            $table->string('group', 50)->default('general');
            $table->timestamps();
        });

        Schema::create('login_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->string('device_type', 50)->nullable();
            $table->string('browser', 50)->nullable();
            $table->string('location')->nullable();
            $table->boolean('is_success')->default(true);
            $table->timestamp('login_at');
            $table->timestamp('logout_at')->nullable();
            $table->timestamps();
        });

        Schema::create('communication_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->enum('type', ['email', 'sms', 'push'])->default('email');
            $table->string('subject')->nullable();
            $table->text('body');
            $table->json('variables')->nullable()->comment('Available template variables');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });

        Schema::create('message_logs', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['email', 'sms', 'push'])->default('email');
            $table->foreignId('template_id')->nullable()->constrained('communication_templates')->nullOnDelete();
            $table->morphs('notifiable');
            $table->string('to');
            $table->string('subject')->nullable();
            $table->text('body')->nullable();
            $table->enum('status', ['sent', 'failed', 'pending'])->default('sent');
            $table->string('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('student_promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_academic_year_id')->constrained('academic_years');
            $table->foreignId('to_academic_year_id')->constrained('academic_years');
            $table->foreignId('from_class_id')->constrained('school_classes');
            $table->foreignId('to_class_id')->constrained('school_classes');
            $table->foreignId('from_section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->foreignId('to_section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->enum('status', ['promoted', 'detained', 'transferred'])->default('promoted');
            $table->foreignId('promoted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_promotions');
        Schema::dropIfExists('message_logs');
        Schema::dropIfExists('communication_templates');
        Schema::dropIfExists('login_histories');
        Schema::dropIfExists('school_settings');
    }
};
