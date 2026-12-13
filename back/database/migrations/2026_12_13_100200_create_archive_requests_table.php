<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archive_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number')->unique();
            $table->uuid('public_token')->unique();

            $table->string('applicant_lastname');
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();

            $table->text('case_description');
            $table->string('case_number')->nullable();
            $table->unsignedInteger('volume_no')->nullable();

            $table->text('reason')->nullable();
            $table->date('needed_until')->nullable();

            $table->string('status')->default('new');
            $table->text('admin_comment')->nullable();
            $table->string('approval_document_path')->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_requests');
    }
};
