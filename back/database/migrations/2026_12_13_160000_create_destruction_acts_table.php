<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('destruction_acts', function (Blueprint $table) {
            $table->id();
            $table->string('act_number')->unique();
            $table->date('act_date');
            $table->foreignId('formed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('file_path')->nullable();
            // Состав акта на момент формирования: печатная форма собирается из него.
            $table->json('snapshot')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::table('cases', function (Blueprint $table) {
            $table->foreign('destruction_act_id')
                ->references('id')
                ->on('destruction_acts')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cases', function (Blueprint $table) {
            $table->dropForeign(['destruction_act_id']);
        });

        Schema::dropIfExists('destruction_acts');
    }
};
