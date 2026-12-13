<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('archive_requests', function (Blueprint $table) {
            // Имя загруженного файла для скачивания (сам файл лежит вне public/).
            $table->string('approval_document_name')->nullable()->after('approval_document_path');
        });
    }

    public function down(): void
    {
        Schema::table('archive_requests', function (Blueprint $table) {
            $table->dropColumn('approval_document_name');
        });
    }
};
