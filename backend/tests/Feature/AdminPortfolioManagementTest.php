<?php

namespace Tests\Feature;

use App\Models\PortfolioCategory;
use App\Models\PortfolioItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminPortfolioManagementTest extends TestCase
{
    use RefreshDatabase;

    private function category(string $name, string $slug): PortfolioCategory
    {
        return PortfolioCategory::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => $name, 'display_order' => 1, 'is_active' => true],
        );
    }

    public function test_add_form_renders_all_active_service_categories_as_selectable_options(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $html = $this->actingAs($admin)->get(route('admin.portfolio.create'))->assertOk()->getContent();

        $this->assertStringContainsString('<select id="portfolio-category" name="portfolio_category_id" required', $html);
        foreach (['Photography', 'Videography', 'Graphic Designing', 'Video Editing', 'Printing &amp; Albums'] as $name) {
            $this->assertStringContainsString('>'.$name.'</option>', $html);
        }
        $this->assertSame(5, preg_match_all('/<option value="[0-9]+"/', $html));
    }

    public function test_admin_can_upload_multiple_private_files_and_edit_item(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $category = $this->category('Photography', 'photography');
        $response = $this->actingAs($admin)->post(route('admin.portfolio.store'), [
            'portfolio_category_id' => $category->id,
            'title' => 'Wedding Gallery',
            'description' => 'A published photo story.',
            'is_published' => '1',
            'media' => [
                UploadedFile::fake()->createWithContent('one.jpg', base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2Q==')),
                UploadedFile::fake()->createWithContent('two.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/7n8AAAAASUVORK5CYII=')),
            ],
        ]);
        $response->assertRedirect(route('admin.portfolio.index'));
        $item = PortfolioItem::with('media')->firstOrFail();
        $this->assertCount(2, $item->media);
        foreach ($item->media as $media) Storage::disk('local')->assertExists($media->path);

        $this->put(route('admin.portfolio.update', $item), [
            'portfolio_category_id' => $category->id,
            'title' => 'Updated Wedding Gallery',
            'description' => 'Updated description.',
            'is_published' => '1',
        ])->assertRedirect(route('admin.portfolio.index'));
        $this->assertDatabaseHas('portfolio_items', ['id' => $item->id, 'title' => 'Updated Wedding Gallery', 'slug' => 'updated-wedding-gallery']);
    }

    public function test_edit_form_selects_existing_category_and_category_change_moves_public_item_to_new_service(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $photography = $this->category('Photography', 'photography');
        $design = $this->category('Graphic Design', 'graphic-design');
        $item = PortfolioItem::create([
            'portfolio_category_id' => $photography->id,
            'title' => 'Category move test',
            'slug' => 'category-move-test',
            'image_path' => 'uploads/portfolio/category-move.jpg',
            'is_published' => true,
        ]);

        $this->actingAs($admin)->get(route('admin.portfolio.edit', $item))->assertOk()
            ->assertSee('<option value="'.$photography->id.'" selected>', false)
            ->assertSee('Photography')->assertSee('Graphic Design');

        $this->put(route('admin.portfolio.update', $item), [
            'portfolio_category_id' => $design->id,
            'title' => $item->title,
            'is_published' => '1',
        ])->assertRedirect(route('admin.portfolio.index'));

        $this->assertDatabaseHas('portfolio_items', ['id' => $item->id, 'portfolio_category_id' => $design->id]);
        $this->get(route('services.show', 'photography'))->assertDontSee('Category move test');
        $this->get(route('services.show', 'graphic-design'))->assertSee('Category move test');
    }

    public function test_edit_form_keeps_current_inactive_category_selected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $inactive = PortfolioCategory::create(['name' => 'Legacy category', 'slug' => 'legacy-category', 'is_active' => false]);
        $item = PortfolioItem::create([
            'portfolio_category_id' => $inactive->id,
            'title' => 'Legacy work',
            'slug' => 'legacy-work',
        ]);

        $this->actingAs($admin)->get(route('admin.portfolio.edit', $item))->assertOk()
            ->assertSee('<option value="'.$inactive->id.'" selected>', false)
            ->assertSee('Legacy category');
    }

    public function test_admin_can_create_folder_select_existing_folder_and_upload_files_incrementally(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $category = $this->category('Videography', 'videography');
        $this->actingAs($admin)->post(route('admin.portfolio.store'), [
            'portfolio_category_id' => $category->id,
            'title' => 'Studio Session',
            'description' => 'Folder description',
            'is_published' => '1',
        ])->assertRedirect();
        $folder = PortfolioItem::query()->where('title', 'Studio Session')->firstOrFail();
        $this->assertSame($category->id, $folder->portfolio_category_id);
        $this->assertSame('Folder description', $folder->description);

        $this->get(route('admin.portfolio.create'))->assertOk()->assertSee('Select existing project folder')->assertSee('Studio Session');
        $this->post(route('admin.portfolio.store'), ['existing_project_id' => $folder->id])
            ->assertRedirect(route('admin.portfolio.edit', $folder));

        $first = UploadedFile::fake()->createWithContent('original.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/7n8AAAAASUVORK5CYII='));
        $second = UploadedFile::fake()->create('clip.mp4', 8, 'video/mp4');
        $firstUploadId = (string) Str::uuid();
        $this->post(route('admin.portfolio.media.store', $folder), ['file' => $first, 'upload_id' => $firstUploadId])->assertCreated()->assertJsonPath('status', 'uploaded');
        $this->post(route('admin.portfolio.media.store', $folder), ['file' => $second, 'upload_id' => (string) Str::uuid()])->assertCreated();
        $this->post(route('admin.portfolio.media.store', $folder), ['file' => UploadedFile::fake()->createWithContent('duplicate.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/7n8AAAAASUVORK5CYII=')), 'upload_id' => $firstUploadId])->assertOk()->assertJsonPath('status', 'already-uploaded');
        $this->assertCount(2, $folder->fresh()->media);
        $photo = $folder->fresh()->media()->where('original_name', 'original.png')->firstOrFail();
        $this->assertFalse($photo->is_published);
        Storage::disk('local')->assertExists($photo->path);
        $this->assertSame(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/7n8AAAAASUVORK5CYII='), Storage::disk('local')->get($photo->path));
        $dimensions = getimagesize(Storage::disk('local')->path($photo->path));
        $this->assertSame([1, 1], [$dimensions[0], $dimensions[1]]);
        $this->patch(route('admin.portfolio.media.cover', [$folder, $photo]))->assertRedirect();
        $this->assertTrue($photo->fresh()->is_cover);
    }

    public function test_rejected_upload_can_be_retried_and_unpublished_media_is_not_public(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $category = $this->category('Photography', 'photography');
        $folder = PortfolioItem::create(['portfolio_category_id' => $category->id, 'title' => 'Retry folder', 'slug' => 'retry-folder', 'is_published' => true]);

        $this->actingAs($admin)->post(route('admin.portfolio.media.store', $folder), ['file' => UploadedFile::fake()->createWithContent('unsafe.exe', 'unsafe')])->assertSessionHasErrors('file');
        $valid = UploadedFile::fake()->createWithContent('retry.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/7n8AAAAASUVORK5CYII='));
        $response = $this->post(route('admin.portfolio.media.store', $folder), ['file' => $valid, 'upload_id' => (string) Str::uuid()])->assertCreated();
        $media = $folder->media()->findOrFail($response->json('id'));

        $this->get(route('portfolio.media.public', $media))->assertNotFound();
        $this->patch(route('admin.portfolio.media.publish', [$folder, $media]))->assertRedirect();
        $this->get(route('portfolio.media.public', $media))->assertOk();
        $this->patch(route('admin.portfolio.media.publish', [$folder, $media]))->assertRedirect();
        $this->get(route('portfolio.media.public', $media))->assertNotFound();
    }

    public function test_bulk_selection_can_upload_one_hundred_files_into_one_project_without_a_small_count_cap(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $category = $this->category('Photography', 'photography');
        $folder = PortfolioItem::create(['portfolio_category_id' => $category->id, 'title' => 'Hundred photo project', 'slug' => 'hundred-photo-project']);
        $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/7n8AAAAASUVORK5CYII=');

        for ($index = 1; $index <= 100; $index++) {
            $response = $this->actingAs($admin)->postJson(route('admin.portfolio.media.store', $folder), [
                'file' => UploadedFile::fake()->createWithContent(sprintf('photo-%03d.png', $index), $image),
                'upload_id' => (string) Str::uuid(),
            ]);
            $response->assertCreated();
        }

        $this->assertSame(100, $folder->media()->count());
        $this->assertSame(100, $folder->media()->where('is_published', false)->count());
    }

    public function test_upload_button_is_disabled_until_files_are_queued_and_picker_control_supports_multiple_files(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = $this->category('Photography', 'photography');
        $item = PortfolioItem::create(['portfolio_category_id' => $category->id, 'title' => 'Picker project', 'slug' => 'picker-project']);

        $html = $this->actingAs($admin)->get(route('admin.portfolio.edit', $item))->assertOk()->getContent();

        $this->assertStringContainsString('type="file"', $html);
        $this->assertStringContainsString('multiple data-portfolio-media', $html);
        $this->assertStringContainsString('data-choose-photos>Choose Photos or Videos</button>', $html);
        $this->assertStringContainsString('data-start-uploads disabled', $html);
    }

    public function test_deleting_one_media_removes_only_its_managed_file_and_customer_cannot_upload(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);
        $category = $this->category('Photography', 'photography');
        $folder = PortfolioItem::create(['portfolio_category_id' => $category->id, 'title' => 'Keep folder', 'slug' => 'keep-folder']);
        Storage::disk('local')->put('portfolio/'.$folder->id.'/one.jpg', 'one');
        Storage::disk('local')->put('portfolio/'.$folder->id.'/two.jpg', 'two');
        $first = $folder->media()->create(['path' => 'portfolio/'.$folder->id.'/one.jpg', 'mime_type' => 'image/jpeg', 'original_name' => 'one.jpg', 'size' => 3]);
        $second = $folder->media()->create(['path' => 'portfolio/'.$folder->id.'/two.jpg', 'mime_type' => 'image/jpeg', 'original_name' => 'two.jpg', 'size' => 3]);

        $this->actingAs($customer)->post(route('admin.portfolio.media.store', $folder), ['file' => UploadedFile::fake()->createWithContent('no.jpg', 'bad'), 'upload_id' => (string) Str::uuid()])->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.portfolio.media.destroy', [$folder, $first]))->assertRedirect();
        Storage::disk('local')->assertMissing('portfolio/'.$folder->id.'/one.jpg');
        Storage::disk('local')->assertExists('portfolio/'.$folder->id.'/two.jpg');
        $this->assertDatabaseHas('portfolio_media', ['id' => $second->id]);
        $this->assertDatabaseHas('portfolio_items', ['id' => $folder->id]);
    }

    public function test_admin_can_publish_unpublish_and_delete_portfolio_item_and_media(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $category = $this->category('Design', 'graphic-design');
        $item = PortfolioItem::create(['portfolio_category_id' => $category->id, 'title' => 'Poster', 'slug' => 'poster', 'is_published' => false]);
        $path = 'portfolio/'.$item->id.'/poster.jpg';
        Storage::disk('local')->put($path, 'image bytes');
        $media = $item->media()->create(['path' => $path, 'mime_type' => 'image/jpeg', 'original_name' => 'poster.jpg', 'size' => 11]);

        $this->actingAs($admin)->patch(route('admin.portfolio.publish', $item))->assertRedirect();
        $this->assertDatabaseHas('portfolio_items', ['id' => $item->id, 'is_published' => true]);
        $this->patch(route('admin.portfolio.publish', $item))->assertRedirect();
        $this->assertDatabaseHas('portfolio_items', ['id' => $item->id, 'is_published' => false]);
        $this->delete(route('admin.portfolio.media.destroy', [$item, $media]))->assertRedirect();
        Storage::disk('local')->assertMissing($path);
        $this->delete(route('admin.portfolio.destroy', $item))->assertRedirect();
        $this->assertDatabaseMissing('portfolio_items', ['id' => $item->id]);
    }

    public function test_public_gallery_filters_by_service_category_and_exposes_only_published_media(): void
    {
        Storage::fake('local');
        $photoCategory = $this->category('Photography', 'photography');
        $designCategory = $this->category('Graphic Design', 'graphic-design');
        $published = PortfolioItem::create(['portfolio_category_id' => $photoCategory->id, 'title' => 'Published photos', 'slug' => 'published-photos', 'is_published' => true]);
        $path = 'portfolio/'.$published->id.'/photo.jpg';
        Storage::disk('local')->put($path, 'photo bytes');
        $media = $published->media()->create(['path' => $path, 'mime_type' => 'image/jpeg', 'original_name' => 'photo.jpg', 'size' => 11]);
        PortfolioItem::create(['portfolio_category_id' => $designCategory->id, 'title' => 'Design only', 'slug' => 'design-only', 'image_path' => 'uploads/portfolio/design-only.jpg', 'is_published' => true]);
        PortfolioItem::create(['portfolio_category_id' => $photoCategory->id, 'title' => 'Private draft', 'slug' => 'private-draft', 'is_published' => false]);

        $this->get(route('services.show', 'photography'))->assertOk()->assertSee('Published photos')->assertDontSee('Design only')->assertDontSee('Private draft');
        $this->get(route('services.show', 'graphic-design'))->assertOk()->assertSee('Design only')->assertDontSee('Published photos');
        $this->get(route('portfolio.media.public', $media))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('services.portfolio.show', ['service' => 'photography', 'item' => $published]))->assertOk()->assertSee('Published photos');
        $published->update(['is_published' => false]);
        $this->get(route('portfolio.media.public', $media))->assertNotFound();
        $this->get(route('services.portfolio.show', ['service' => 'photography', 'item' => $published]))->assertNotFound();
    }

    public function test_customers_cannot_access_admin_portfolio_actions_and_uploads_are_validated(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create(['role' => 'user']);
        $category = $this->category('Photography', 'photography');
        $this->actingAs($customer)->get(route('admin.portfolio.index'))->assertForbidden();
        $this->post(route('admin.portfolio.store'), ['portfolio_category_id' => $category->id, 'title' => 'No', 'media' => [UploadedFile::fake()->createWithContent('bad.exe', 'executable bytes')]])->assertForbidden();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->from(route('admin.portfolio.create'))->post(route('admin.portfolio.store'), [
            'portfolio_category_id' => $category->id,
            'title' => 'Unsafe upload',
            'media' => [UploadedFile::fake()->createWithContent('bad.exe', 'executable bytes')],
        ])->assertSessionHasErrors('media.0');
        $this->get(route('admin.portfolio.index'))->assertOk()->assertSee('Add portfolio work');
    }
}
