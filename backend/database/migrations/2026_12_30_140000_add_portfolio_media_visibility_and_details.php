<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portfolio_media', function (Blueprint $table) {
            $table->string('title')->nullable()->after('original_name');
            $table->text('description')->nullable()->after('title');
            $table->boolean('is_published')->default(true)->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('portfolio_media', function (Blueprint $table) {
            $table->dropColumn(['title', 'description', 'is_published']);
        });
    }
};
