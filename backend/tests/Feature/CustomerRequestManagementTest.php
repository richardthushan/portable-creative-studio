<?php

namespace Tests\Feature;

use App\Models\CustomerAiProject;
use App\Models\CustomerSupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerRequestManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_create_and_view_only_owned_support_tickets_and_staff_replies(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);
        $staff = User::factory()->create(['role' => 'admin']);

        $this->actingAs($customer)->post(route('customer.support.store'), [
            'subject' => 'Booking question', 'category' => 'booking', 'message' => 'Can you confirm my requested event date?',
        ])->assertRedirect();
        $ticket = $customer->supportTickets()->firstOrFail();
        $this->assertSame('open', $ticket->status);
        $this->actingAs($other)->get(route('customer.support.show', $ticket))->assertNotFound();

        $ticket->replies()->create(['user_id' => $staff->id, 'is_staff' => true, 'message' => 'We are checking availability.']);
        $this->actingAs($customer)->get(route('customer.support.show', $ticket))
            ->assertOk()->assertSee('We are checking availability.')->assertSee('Open');
    }

    public function test_support_creation_validates_input(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $this->actingAs($customer)->from(route('customer.support'))->post(route('customer.support.store'), [
            'subject' => '', 'category' => 'invalid', 'message' => 'x',
        ])->assertSessionHasErrors(['subject', 'category', 'message']);
        $this->assertDatabaseCount('customer_support_tickets', 0);
    }

    public function test_porta_stores_photo_and_poster_original_images_with_metadata_and_owner_scoped_access(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);

        foreach ([
            ['studio_type' => 'photo', 'format' => 'jpg', 'option' => 'lighting_exposure'],
            ['studio_type' => 'photo', 'format' => 'png', 'option' => 'professional_color_grading'],
            ['studio_type' => 'poster', 'format' => 'webp', 'option' => 'layout_refinement'],
        ] as $index => $case) {
            $this->actingAs($customer)->post(route('customer.ai-projects.store'), [
                'service_slug' => 'ai-services',
                'studio_type' => $case['studio_type'],
                'editing_options' => [$case['option']],
                'instructions' => 'Please refine the uploaded image and preserve its subject.',
                'image' => $this->validImage('original-'.$index.'.'.$case['format'], $case['format']),
            ])->assertRedirect(route('customer.ai-projects'))
                ->assertSessionHas('ai_project_submitted');
        }

        $projects = $customer->aiProjects()->with('files')->oldest()->get();
        $this->assertCount(3, $projects);
        $this->assertSame(['photo', 'photo', 'poster'], $projects->pluck('studio_type')->all());
        $this->assertSame(['lighting_exposure', 'professional_color_grading', 'layout_refinement'], $projects->map(fn ($project) => $project->editing_options[0])->all());

        foreach ($projects as $project) {
            $original = $project->originalImages()->firstOrFail();
            Storage::disk('local')->assertExists($original->path);
            Storage::disk('public')->assertMissing($original->path);
            $this->assertSame(1, $original->image_width);
            $this->assertSame(1, $original->image_height);
            $this->assertMatchesRegularExpression('/^[a-zA-Z0-9\/_.-]+$/', $original->path);
            $this->assertNotSame($original->original_name, basename($original->path));
            $this->assertSame(hash('sha256', Storage::disk('local')->get($original->path)), $original->sha256);
            $this->actingAs($customer)->get(route('customer.ai-projects.files.preview', [$project->id, $original->id]))->assertOk();
            $this->actingAs($customer)->get(route('customer.ai-projects.files.download', [$project->id, $original->id]))->assertOk();
            $this->actingAs($other)->get(route('customer.ai-projects.files.preview', [$project->id, $original->id]))->assertNotFound();
            $this->actingAs($other)->get(route('customer.ai-projects.files.download', [$project->id, $original->id]))->assertNotFound();
            $this->actingAs($other)->get(route('customer.ai-projects.result', $project->id))->assertNotFound();
        }

        $this->actingAs($customer)->get(route('customer.ai-projects'))
            ->assertOk()->assertSee('Photo Studio request')->assertSee('Poster Studio request')->assertSee('Original image');
    }

    public function test_porta_rejects_invalid_image_content_and_mismatched_extension(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create(['role' => 'user']);

        foreach ([
            UploadedFile::fake()->createWithContent('corrupt.png', 'not an image'),
            $this->validImage('mismatched.jpg', 'png'),
            UploadedFile::fake()->createWithContent('unsupported.gif', 'GIF89a-invalid'),
        ] as $image) {
            $this->actingAs($customer)->from(route('customer.ai-projects'))->post(route('customer.ai-projects.store'), [
                'service_slug' => 'ai-services', 'studio_type' => 'photo',
                'instructions' => 'Please refine this image while preserving the subject.', 'image' => $image,
            ])->assertSessionHasErrors('image');
        }

        $this->assertDatabaseCount('customer_ai_projects', 0);
    }

    public function test_porta_rejects_images_over_the_configured_size_limit(): void
    {
        Storage::fake('local');
        config(['porta.image_upload_max_kilobytes' => 1]);
        $customer = User::factory()->create(['role' => 'user']);
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a+nkAAAAASUVORK5CYII=') . str_repeat(' ', 2048);

        $this->actingAs($customer)->from(route('customer.ai-projects'))->post(route('customer.ai-projects.store'), [
            'service_slug' => 'ai-services', 'studio_type' => 'photo',
            'instructions' => 'Please refine this image while preserving the subject.',
            'image' => UploadedFile::fake()->createWithContent('large.png', $bytes),
        ])->assertSessionHasErrors('image');
        $this->assertDatabaseCount('customer_ai_projects', 0);
    }

    public function test_porta_rejects_images_over_the_configured_dimension_limit(): void
    {
        Storage::fake('local');
        config(['porta.image_max_width' => 1]);
        $customer = User::factory()->create(['role' => 'user']);

        $this->actingAs($customer)->from(route('customer.ai-projects'))->post(route('customer.ai-projects.store'), [
            'service_slug' => 'ai-services', 'studio_type' => 'photo',
            'instructions' => 'Please refine this image while preserving the subject.',
            'image' => new UploadedFile(public_path('images/brand-logo.png'), 'large-dimensions.png', 'image/png', UPLOAD_ERR_OK, true),
        ])->assertSessionHasErrors('image');
        $this->assertDatabaseCount('customer_ai_projects', 0);
    }

    public function test_porta_creates_project_conversation_and_saves_follow_up_options_for_both_studios(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create(['role' => 'user']);

        foreach ([
            ['studio_type' => 'photo', 'option' => 'skin_retouching'],
            ['studio_type' => 'poster', 'option' => 'typography_refinement'],
        ] as $case) {
            $this->actingAs($customer)->post(route('customer.ai-projects.store'), [
                'service_slug' => 'ai-services', 'studio_type' => $case['studio_type'],
                'editing_options' => [$case['option']],
                'instructions' => 'Please improve this image while keeping its important details.',
                'image' => $this->validImage('source.png', 'png'),
            ])->assertRedirect()->assertSessionHas('ai_project_submitted');
        }

        $projects = $customer->aiProjects()->with('messages')->oldest()->get();
        $this->assertCount(2, $projects);
        foreach ($projects as $project) {
            $this->assertCount(1, $project->messages);
            $this->assertSame('customer', $project->messages[0]->sender_role);
            $this->assertSame($project->instructions, $project->messages[0]->content);
            $this->assertSame($project->editing_options, $project->messages[0]->editing_options);
        }

        foreach ([[$projects[0], 'portrait_enhancement'], [$projects[1], 'color_correction']] as [$project, $option]) {
            $this->actingAs($customer)->post(route('customer.ai-projects.messages.store', $project), [
                'message' => 'Please apply this additional direction.', 'editing_options' => [$option],
            ])->assertRedirect()->assertSessionHas('porta_message_saved');
            $this->assertDatabaseHas('customer_ai_project_messages', [
                'project_id' => $project->id, 'user_id' => $customer->id, 'sender_role' => 'customer',
                'content' => 'Please apply this additional direction.',
            ]);
            $this->assertSame([$option], $project->fresh()->editing_options);
        }

        $this->actingAs($customer)->get(route('customer.ai-projects'))
            ->assertOk()->assertSee('PROJECT CONVERSATION')->assertSee('awaiting AI editing integration')
            ->assertSee('no AI response was generated')->assertSee('Poster Studio preserves existing text');
    }

    public function test_porta_customers_can_edit_only_their_own_messages_and_cannot_access_other_projects(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);
        $project = $customer->aiProjects()->create([
            'service_slug' => 'ai-services', 'studio_type' => 'photo', 'instructions' => 'Initial project direction.', 'status' => 'submitted',
        ]);
        $first = $project->messages()->create(['user_id' => $customer->id, 'sender_role' => 'customer', 'content' => 'Initial project direction.']);
        $second = $project->messages()->create(['user_id' => $customer->id, 'sender_role' => 'customer', 'content' => 'Follow up direction.']);
        $otherProject = $other->aiProjects()->create([
            'service_slug' => 'ai-services', 'studio_type' => 'photo', 'instructions' => 'Other customer project.', 'status' => 'submitted',
        ]);
        $otherMessage = $otherProject->messages()->create(['user_id' => $other->id, 'sender_role' => 'customer', 'content' => 'Other customer message.']);

        $this->actingAs($customer)->put(route('customer.ai-projects.messages.update', [$project, $first]), [
            'message' => 'Updated first instruction.',
        ])->assertRedirect()->assertSessionHas('porta_message_updated');
        $this->assertSame('Updated first instruction.', $first->fresh()->content);
        $this->assertNotNull($first->fresh()->edited_at);
        $this->assertSame('Updated first instruction.', $project->fresh()->instructions);

        $this->actingAs($customer)->put(route('customer.ai-projects.messages.update', [$project, $second]), [
            'message' => 'Updated follow up instruction.',
        ])->assertRedirect();
        $this->assertSame('Updated first instruction.', $project->fresh()->instructions);
        $this->actingAs($customer)->post(route('customer.ai-projects.messages.store', $otherProject), [
            'message' => 'Unauthorized follow up instruction.',
        ])->assertNotFound();
        $this->actingAs($customer)->put(route('customer.ai-projects.messages.update', [$project, $otherMessage]), [
            'message' => 'Unauthorized edit.',
        ])->assertNotFound();
    }

    public function test_porta_validates_message_length_content_and_studio_specific_options(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $project = $customer->aiProjects()->create([
            'service_slug' => 'ai-services', 'studio_type' => 'poster', 'instructions' => 'Preserve my original poster.', 'status' => 'submitted',
        ]);

        foreach ([
            ['message' => '   ', 'editing_options' => []],
            ['message' => str_repeat('x', 5001), 'editing_options' => []],
            ['message' => 'Refine the typography.', 'editing_options' => ['skin_retouching']],
            ['message' => 'Refine the typography.', 'editing_options' => array_fill(0, 9, 'typography_refinement')],
        ] as $input) {
            $this->actingAs($customer)->from(route('customer.ai-projects'))->post(route('customer.ai-projects.messages.store', $project), $input)
                ->assertSessionHasErrors();
        }

        $this->assertDatabaseCount('customer_ai_project_messages', 0);
    }

    public function test_legacy_ai_project_files_remain_downloadable_without_porta_metadata(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create(['role' => 'user']);
        $project = $customer->aiProjects()->create([
            'service_slug' => 'ai-services', 'instructions' => 'Legacy studio review request.', 'status' => 'submitted',
        ]);
        $path = 'customer-ai-projects/'.$customer->id.'/'.$project->id.'/legacy-reference.pdf';
        Storage::disk('local')->put($path, 'legacy reference');
        $file = $project->files()->create([
            'path' => $path, 'original_name' => 'legacy-reference.pdf', 'mime_type' => 'application/pdf', 'size' => 16,
        ]);

        $this->actingAs($customer)->get(route('customer.ai-projects.files.download', [$project->id, $file->id]))->assertOk();
        $this->actingAs($customer)->get(route('customer.ai-projects'))
            ->assertOk()->assertSee('AI project request')->assertSee('legacy-reference.pdf');
        $this->assertNull($project->studio_type);
        $this->assertSame('source', $file->fresh()->purpose);
    }

    public function test_existing_original_is_preserved_when_staff_attaches_a_result(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);
        $this->actingAs($customer)->post(route('customer.ai-projects.store'), [
            'service_slug' => 'ai-services', 'studio_type' => 'photo',
            'instructions' => 'Please refine this image while preserving the subject.',
            'image' => $this->validImage('source.png', 'png'),
        ])->assertRedirect();

        $project = $customer->aiProjects()->with('files')->firstOrFail();
        $original = $project->originalImages()->firstOrFail();
        $originalHash = $original->sha256;
        $originalPath = $original->path;
        $originalBytes = Storage::disk('local')->get($originalPath);

        $this->actingAs($admin)->patch('/api/admin/customer-ai-projects/'.$project->id, [
            'status' => 'completed', 'result' => UploadedFile::fake()->create('studio-result.png', 10, 'image/png'),
        ])->assertOk();

        $this->assertSame($originalHash, $original->fresh()->sha256);
        $this->assertSame($originalBytes, Storage::disk('local')->get($originalPath));
        $this->assertNotSame($originalPath, $project->fresh()->result_path);
        Storage::disk('local')->assertExists($originalPath);
        $this->actingAs($customer)->get(route('customer.ai-projects.result', $project->id))->assertOk();
    }

    private function validImage(string $name, string $format): UploadedFile
    {
        $images = [
            'jpg' => '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAb/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAH/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAEFAqf/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAEDAQE/AV//xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAECAQE/AV//xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAY/Al//xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAE/IX//2gAMAwEAAgADAAAAEPP/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAEDAQE/ED//xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAECAQE/ED//xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAE/ED//2Q==',
            'png' => 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a+nkAAAAASUVORK5CYII=',
            'webp' => 'UklGRiIAAABXRUJQVlA4IBYAAAAwAQCdASoBAAEAAUAmJaQAA3AA/v89WAAAAA==',
        ];

        return UploadedFile::fake()->createWithContent($name, base64_decode($images[$format]));
    }

    public function test_admin_can_update_ticket_and_ai_project_but_customer_cannot_use_admin_endpoints(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);
        $ticket = $customer->supportTickets()->create(['subject' => 'Need help', 'category' => 'other', 'message' => 'Please help with my account.', 'status' => 'open']);
        $project = $customer->aiProjects()->create(['service_slug' => 'ai-services', 'instructions' => 'Please review my photo editing requirements.', 'status' => 'submitted']);

        $this->actingAs($customer)->getJson('/api/admin/customer-support/tickets')->assertForbidden();
        $this->actingAs($admin)->getJson('/api/admin/customer-support/tickets')->assertOk()->assertJsonPath('data.data.0.id', $ticket->id);
        $this->actingAs($admin)->patchJson('/api/admin/customer-support/tickets/'.$ticket->id, [
            'status' => 'in_progress', 'reply' => 'Our studio team is reviewing your request.',
        ])->assertOk();
        $this->assertDatabaseHas('customer_support_tickets', ['id' => $ticket->id, 'status' => 'in_progress']);
        $this->assertDatabaseHas('customer_support_replies', ['ticket_id' => $ticket->id, 'is_staff' => true]);

        $this->patchJson('/api/admin/customer-ai-projects/'.$project->id, ['status' => 'completed', 'staff_notes' => 'Studio review complete.'])->assertOk();
        $this->assertDatabaseHas('customer_ai_projects', ['id' => $project->id, 'status' => 'completed', 'staff_notes' => 'Studio review complete.']);
    }

    public function test_admin_result_upload_is_available_to_owner_only(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);
        $project = $customer->aiProjects()->create(['service_slug' => 'ai-services', 'instructions' => 'Please make an AI photo editing request.', 'status' => 'submitted']);

        $this->actingAs($admin)->patch('/api/admin/customer-ai-projects/'.$project->id, [
            'status' => 'completed', 'result' => UploadedFile::fake()->create('studio-result.pdf', 10, 'application/pdf'),
        ])->assertOk();
        $project->refresh();
        Storage::disk('local')->assertExists($project->result_path);
        $this->actingAs($other)->get(route('customer.ai-projects.result', $project->id))->assertNotFound();
        $this->actingAs($customer)->get(route('customer.ai-projects.result', $project->id))->assertOk();
    }
}
