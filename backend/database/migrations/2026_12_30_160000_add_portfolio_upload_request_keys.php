<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portfolio_media', function (Blueprint $table) {
            $table->uuid('upload_id')->nullable()->after('portfolio_item_id');
            $table->unique(['portfolio_item_id', 'upload_id']);
        });
    }

    public function down(): void
    {
        Schema::table('portfolio_media', function (Blueprint $table) {
            $table->dropUnique(['portfolio_item_id', 'upload_id']);
            $table->dropColumn('upload_id');
        });
    }
};
