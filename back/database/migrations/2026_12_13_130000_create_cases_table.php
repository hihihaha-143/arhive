<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cases', function (Blueprint $table) {
            $table->id();

            // Строка = один физический том. Дело определяется case_number.
            $table->string('case_number');
            $table->unsignedInteger('volume_no')->default(1);

            $table->string('employee_fio');
            $table->string('employee_address')->nullable();
            $table->date('employee_birth_date')->nullable();
            $table->string('employee_position')->nullable();

            $table->foreignId('box_id')->nullable()->constrained()->nullOnDelete();

            $table->date('archived_at');
            $table->unsignedSmallInteger('retention_years')->nullable();
            $table->string('retention_basis')->nullable();
            $table->boolean('is_permanent')->default(false);

            // Вычисляется из archived_at + retention_years, для «постоянно» — null.
            $table->date('destroy_after')->nullable();

            $table->unsignedInteger('pages_count')->nullable();

            // active | on_request | issued | destroyed | archived_forever
            $table->string('status', 20)->default('active');

            $table->date('destroyed_at')->nullable();
            // Внешний ключ на акт появится в п.7 вместе с таблицей актов.
            $table->unsignedBigInteger('destruction_act_id')->nullable();

            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['case_number', 'volume_no']);
            $table->index('case_number');
            $table->index('employee_fio');
            $table->index('destroy_after');
            $table->index('box_id');
            $table->index('status');
            $table->index(['box_id', 'case_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cases');
    }
};
