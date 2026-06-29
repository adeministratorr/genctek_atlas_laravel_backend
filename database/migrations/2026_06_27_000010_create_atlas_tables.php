<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('theme')->index();
            $table->string('format')->nullable()->index();
            $table->string('city')->index();
            $table->string('district')->nullable()->index();
            $table->string('scope')->default('il');
            $table->string('event_status')->default('gerceklesti')->index();
            $table->string('announcement_event_id')->nullable();
            $table->unsignedInteger('student_limit')->nullable();
            $table->json('application_rules')->nullable();
            $table->text('detail')->nullable();
            $table->date('event_date')->nullable()->index();
            $table->unsignedInteger('participant_count')->default(0);
            $table->text('description');
            $table->string('link')->nullable();
            $table->text('image_url')->nullable();
            $table->json('gallery')->nullable();
            $table->json('participating_schools')->nullable();
            $table->json('school')->nullable();
            $table->json('organizing_cities')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_approved')->default(false)->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_upcoming')->default(false)->index();
            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete();
            $table->string('theme')->index();
            $table->string('track')->nullable();
            $table->string('team_name');
            $table->json('participating_cities')->nullable();
            $table->text('description');
            $table->string('github_link');
            $table->string('demo_link')->nullable();
            $table->text('image_url')->nullable();
            $table->text('prompt_file_url')->nullable();
            $table->boolean('ethics_checked')->default(false);
            $table->boolean('is_approved')->default(false)->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('event_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('teacher_info');
            $table->json('students');
            $table->boolean('is_approved')->default(false)->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('study_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('theme')->nullable()->index();
            $table->string('city')->nullable()->index();
            $table->string('district')->nullable();
            $table->string('school_id')->nullable()->index();
            $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
            $table->string('invite_code', 16)->unique();
            $table->timestamps();
        });

        Schema::create('group_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('study_group_id')->constrained('study_groups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['study_group_id', 'user_id']);
        });

        Schema::create('group_announcements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('study_group_id')->constrained('study_groups')->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('content');
            $table->boolean('is_pinned')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('group_tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('study_group_id')->constrained('study_groups')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status')->default('todo')->index();
            $table->string('priority')->default('medium');
            $table->date('due_date')->nullable();
            $table->json('assigned_to')->nullable();
            $table->unsignedInteger('xp_reward')->default(50);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('conversations', function (Blueprint $table): void {
            $table->id();
            $table->string('city')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('conversation_user', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['conversation_id', 'user_id']);
        });

        Schema::create('messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamp('read_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('content');
            $table->string('type')->default('info');
            $table->string('link')->nullable();
            $table->timestamp('read_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('announcements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('content');
            $table->string('city')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('uploads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('disk')->default('public');
            $table->string('path');
            $table->text('url');
            $table->string('category')->default('image')->index();
            $table->string('visibility')->default('public');
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('uploads');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversation_user');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('group_tasks');
        Schema::dropIfExists('group_announcements');
        Schema::dropIfExists('group_members');
        Schema::dropIfExists('study_groups');
        Schema::dropIfExists('event_applications');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('events');
    }
};
