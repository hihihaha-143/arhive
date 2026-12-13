<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storage_periods', function (Blueprint $table) {
            $table->id();
            // null для «постоянно»
            $table->unsignedSmallInteger('years')->nullable();
            $table->string('label');
            $table->boolean('is_permanent')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storage_periods');
    }
};
