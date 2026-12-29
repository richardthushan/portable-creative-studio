<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_ai_projects', function (Blueprint $table): void {
            if (! Schema::hasColumn('customer_ai_projects', 'studio_type')) {
                $table->string('studio_type', 20)->nullable();
            }
            if (! Schema::hasColumn('customer_ai_projects', 'editing_options')) {
                $table->json('editing_options')->nullable();
            }
        });

        Schema::table('customer_ai_project_files', function (Blueprint $table): void {
            if (! Schema::hasColumn('customer_ai_project_files', 'purpose')) {
                $table->string('purpose', 20)->default('source');
            }
            if (! Schema::hasColumn('customer_ai_project_files', 'parent_file_id')) {
                $table->foreignId('parent_file_id')->nullable()->constrained('customer_ai_project_files')->nullOnDelete();
            }
            if (! Schema::hasColumn('customer_ai_project_files', 'image_width')) {
                $table->unsignedInteger('image_width')->nullable();
            }
            if (! Schema::hasColumn('customer_ai_project_files', 'image_height')) {
                $table->unsignedInteger('image_height')->nullable();
            }
            if (! Schema::hasColumn('customer_ai_project_files', 'sha256')) {
                $table->char('sha256', 64)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('customer_ai_project_files', function (Blueprint $table): void {
            if (Schema::hasColumn('customer_ai_project_files', 'parent_file_id')) {
                $table->dropConstrainedForeignId('parent_file_id');
            }
            $columns = array_values(array_filter(
                ['purpose', 'image_width', 'image_height', 'sha256'],
                fn (string $column): bool => Schema::hasColumn('customer_ai_project_files', $column),
            ));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('customer_ai_projects', function (Blueprint $table): void {
            $columns = array_values(array_filter(
                ['studio_type', 'editing_options'],
                fn (string $column): bool => Schema::hasColumn('customer_ai_projects', $column),
            ));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
