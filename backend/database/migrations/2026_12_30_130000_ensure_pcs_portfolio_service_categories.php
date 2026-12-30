<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $categories = [
            ['name' => 'Photography', 'slug' => 'photography', 'display_order' => 1],
            ['name' => 'Videography', 'slug' => 'videography', 'display_order' => 2],
            ['name' => 'Graphic Designing', 'slug' => 'graphic-design', 'display_order' => 3],
            ['name' => 'Video Editing', 'slug' => 'video-editing', 'display_order' => 4],
            ['name' => 'Printing & Albums', 'slug' => 'albums', 'display_order' => 5],
        ];

        foreach ($categories as $category) {
            DB::table('portfolio_categories')->updateOrInsert(
                ['slug' => $category['slug']],
                [...$category, 'is_active' => true, 'updated_at' => now()],
            );
        }
    }

    public function down(): void
    {
        // Keep category rows and their portfolio relationships when rolling back.
    }
};
