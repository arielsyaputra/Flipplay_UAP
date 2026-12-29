<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table): void {
            $table->string('thumbnail_url', 500)->nullable()->after('thumbnail_path');
            $table->text('stream_url')->nullable()->after('thumbnail_url');
            $table->string('stream_type', 20)->nullable()->after('stream_url');
            $table->string('source', 40)->nullable()->after('stream_type');
            $table->string('external_id', 100)->nullable()->after('source');
            $table->index(['source', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table): void {
            $table->dropIndex(['source', 'external_id']);
            $table->dropColumn(['thumbnail_url', 'stream_url', 'stream_type', 'source', 'external_id']);
        });
    }
};
