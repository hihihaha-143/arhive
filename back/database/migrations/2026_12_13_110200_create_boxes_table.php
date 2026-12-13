<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shelf_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code');
            $table->unsignedInteger('position')->default(0);
            $table->unsignedInteger('capacity_pages')->default(1000);
            // in_use | removed | on_floor
            $table->string('status', 16)->default('in_use');
            $table->string('floor_note')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['shelf_id', 'position']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('boxes');
    }
};
