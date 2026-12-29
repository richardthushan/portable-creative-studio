<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_ai_project_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('customer_ai_projects')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('sender_role', 20)->default('customer');
            $table->text('content');
            $table->json('editing_options')->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();
            $table->index(['project_id', 'created_at', 'id'], 'porta_messages_project_timeline_idx');
            $table->index(['user_id', 'project_id'], 'porta_messages_author_project_idx');
        });

        DB::table('customer_ai_projects')
            ->select(['id', 'user_id', 'instructions', 'editing_options', 'created_at', 'updated_at'])
            ->orderBy('id')
            ->chunkById(200, function ($projects): void {
                foreach ($projects as $project) {
                    if (trim((string) $project->instructions) === '') {
                        continue;
                    }

                    DB::table('customer_ai_project_messages')->insert([
                        'project_id' => $project->id,
                        'user_id' => $project->user_id,
                        'sender_role' => 'customer',
                        'content' => $project->instructions,
                        'editing_options' => $project->editing_options,
                        'edited_at' => null,
                        'created_at' => $project->created_at,
                        'updated_at' => $project->updated_at,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_ai_project_messages');
    }
};
