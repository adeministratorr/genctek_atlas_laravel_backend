<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table): void {
            $table->id();
            $table->string('external_id')->unique();
            $table->string('plate_code', 2)->index();
            $table->string('city')->index();
            $table->string('district')->index();
            $table->string('name')->index();
            $table->string('website')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();

            $table->index(['city', 'district']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schools');
    }
};
