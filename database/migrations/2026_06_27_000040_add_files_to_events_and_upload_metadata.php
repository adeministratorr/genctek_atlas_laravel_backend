<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->json('files')->nullable()->after('gallery');
        });

        Schema::table('uploads', function (Blueprint $table): void {
            $table->unsignedBigInteger('original_size')->nullable()->after('size');
            $table->unsignedInteger('width')->nullable()->after('original_size');
            $table->unsignedInteger('height')->nullable()->after('width');
            $table->boolean('is_optimized')->default(false)->after('height');
            $table->json('metadata')->nullable()->after('is_optimized');
        });
    }

    public function down(): void
    {
        Schema::table('uploads', function (Blueprint $table): void {
            $table->dropColumn(['original_size', 'width', 'height', 'is_optimized', 'metadata']);
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn('files');
        });
    }
};
