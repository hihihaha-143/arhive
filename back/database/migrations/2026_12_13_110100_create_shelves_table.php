<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shelves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rack_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('level');
            $table->string('code', 16);
            $table->timestamps();

            $table->unique(['rack_id', 'level']);
            $table->unique('code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shelves');
    }
};
