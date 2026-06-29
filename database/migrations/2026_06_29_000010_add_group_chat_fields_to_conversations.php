<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table): void {
            $table->string('type')->default('direct')->index()->after('id');
            $table->string('title')->nullable()->after('type');
            $table->foreignId('study_group_id')
                ->nullable()
                ->after('title')
                ->constrained('study_groups')
                ->nullOnDelete();
            $table->unique('study_group_id');
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table): void {
            $table->dropUnique(['study_group_id']);
            $table->dropForeign(['study_group_id']);
            $table->dropColumn(['type', 'title', 'study_group_id']);
        });
    }
};
