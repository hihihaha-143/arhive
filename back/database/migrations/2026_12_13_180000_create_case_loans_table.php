<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_loans', function (Blueprint $table) {
            $table->id();
            // Выдаётся том, а не дело целиком.
            $table->foreignId('case_id')->constrained('cases')->cascadeOnDelete();
            $table->foreignId('request_id')->nullable()->constrained('archive_requests')->nullOnDelete();

            $table->string('issued_to');
            $table->string('issued_department')->nullable();

            $table->date('issued_at');
            $table->date('due_at')->nullable();
            $table->date('returned_at')->nullable();

            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();

            $table->timestamps();

            $table->index(['case_id', 'returned_at']);
            $table->index('returned_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_loans');
    }
};
