<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone')->nullable()->after('password');
            $table->string('role')->default('student')->index()->after('phone');
            $table->string('city')->nullable()->index()->after('role');
            $table->string('district')->nullable()->after('city');
            $table->string('school_id')->nullable()->index()->after('district');
            $table->string('school_name')->nullable()->after('school_id');
            $table->unsignedInteger('xp')->default(0)->after('school_name');
            $table->json('badges')->nullable()->after('xp');
            $table->boolean('is_approved')->default(false)->index()->after('badges');
            $table->json('student_profile')->nullable()->after('is_approved');
            $table->json('principal_profile')->nullable()->after('student_profile');
            $table->timestamp('approved_at')->nullable()->after('principal_profile');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'phone', 'role', 'city', 'district', 'school_id', 'school_name',
                'xp', 'badges', 'is_approved', 'student_profile',
                'principal_profile', 'approved_at',
            ]);
        });
    }
};
