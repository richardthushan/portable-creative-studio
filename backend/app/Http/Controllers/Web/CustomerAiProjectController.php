<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CustomerAiProject;
use App\Models\CustomerAiProjectMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CustomerAiProjectController extends Controller
{
    public function index(Request $request): View
    {
        $projects = $request->user()->aiProjects()->with(['files', 'messages'])->latest()->paginate(10);
        $services = $this->availableServices();

        return view('customer.ai-projects', compact('projects', 'services'));
    }

    public function store(Request $request): RedirectResponse
    {
        $services = $this->availableServices();
        $maxKilobytes = max(1, (int) config('porta.image_upload_max_kilobytes', 20480));
        $validator = Validator::make($request->all(), [
            'service_slug' => ['required', 'string', 'in:'.implode(',', array_keys($services))],
            'studio_type' => ['required', 'string', 'in:photo,poster'],
            'editing_options' => ['nullable', 'array', 'max:8'],
            'editing_options.*' => ['required', 'string', 'max:50'],
            'instructions' => ['required', 'string', 'min:10', 'max:4600'],
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:'.$maxKilobytes],
        ], [
            'image.required' => 'Choose an original JPEG, PNG or WebP image to upload.',
            'image.image' => 'The upload must contain a valid image.',
            'image.mimes' => 'Only JPEG, PNG and WebP images are supported.',
            'image.extensions' => 'The image file extension must match a supported image format.',
            'image.max' => 'The image is larger than the configured PORTA upload limit.',
        ]);

        $validator->after(function ($validator) use ($request): void {
            $studio = $request->input('studio_type');
            $allowedOptions = array_keys(config('porta.studio_options.'.$studio, []));
            foreach ((array) $request->input('editing_options', []) as $index => $option) {
                if (! in_array($option, $allowedOptions, true)) {
                    $validator->errors()->add('editing_options.'.$index, 'Choose editing options available for the selected studio.');
                }
            }

            $image = $request->file('image');
            if (! $image || ! $image->isValid()) {
                return;
            }

            $mime = $image->getMimeType();
            $imageInfo = @getimagesize($image->getRealPath());
            $mimeExtensions = [
                'image/jpeg' => ['jpg', 'jpeg'],
                'image/png' => ['png'],
                'image/webp' => ['webp'],
            ];
            $extension = strtolower($image->getClientOriginalExtension());

            if (! $imageInfo || ! isset($mimeExtensions[$mime]) || $imageInfo['mime'] !== $mime || ! in_array($extension, $mimeExtensions[$mime], true)) {
                $validator->errors()->add('image', 'The file content, MIME type and extension must match a valid JPEG, PNG or WebP image.');
                return;
            }

            [$width, $height] = $imageInfo;
            $maxWidth = max(1, (int) config('porta.image_max_width', 12000));
            $maxHeight = max(1, (int) config('porta.image_max_height', 12000));
            $maxPixels = max(1, (int) config('porta.image_max_pixels', 40000000));
            if ($width < 1 || $height < 1 || $width > $maxWidth || $height > $maxHeight || $width > intdiv($maxPixels, $height)) {
                $validator->errors()->add('image', 'The image dimensions are too large for a safe upload.');
            }
        });

        $data = $validator->validate();
        $image = $data['image'];
        $imageInfo = getimagesize($image->getRealPath());
        $safeOriginalName = basename(str_replace('\\', '/', $image->getClientOriginalName()));
        $safeOriginalName = preg_replace('/[\\x00-\\x1F\\x7F]/u', '', $safeOriginalName) ?: 'uploaded-image';
        $safeOriginalName = mb_substr($safeOriginalName, 0, 255);
        $storedPath = null;

        try {
            $project = DB::transaction(function () use ($request, $data, $image, $imageInfo, $safeOriginalName, &$storedPath) {
                $project = $request->user()->aiProjects()->create([
                    'service_slug' => $data['service_slug'],
                    'studio_type' => $data['studio_type'],
                    'editing_options' => array_values($data['editing_options'] ?? []),
                    'instructions' => $data['instructions'],
                    'status' => 'submitted',
                ]);

                $storedPath = $image->store('porta-originals/'.$request->user()->id.'/'.$project->id, 'local');
                if (! $storedPath) {
                    throw new RuntimeException('The original image could not be stored.');
                }

                $project->files()->create([
                    'purpose' => 'original',
                    'path' => $storedPath,
                    'original_name' => $safeOriginalName,
                    'mime_type' => $image->getMimeType(),
                    'size' => $image->getSize(),
                    'image_width' => $imageInfo[0],
                    'image_height' => $imageInfo[1],
                    'sha256' => hash_file('sha256', $image->getRealPath()),
                ]);

                $project->messages()->create([
                    'user_id' => $request->user()->id,
                    'sender_role' => 'customer',
                    'content' => $data['instructions'],
                    'editing_options' => array_values($data['editing_options'] ?? []),
                ]);

                return $project;
            });
        } catch (Throwable $exception) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }
            throw $exception;
        }

        $studioLabel = $data['studio_type'] === 'poster' ? 'Poster Studio' : 'Photo Studio';
        return redirect()->route('customer.ai-projects')->with('ai_project_submitted', $studioLabel.' original image and request were saved securely for studio review. No AI edit was run.');
    }

    public function storeMessage(Request $request, int $project): RedirectResponse
    {
        $project = $request->user()->aiProjects()->findOrFail($project);
        $data = $this->validateMessage($request, $project);
        $data['message'] = trim($data['message']);
        $options = array_values($data['editing_options'] ?? []);

        DB::transaction(function () use ($request, $project, $data, $options): void {
            $project->messages()->create([
                'user_id' => $request->user()->id,
                'sender_role' => 'customer',
                'content' => $data['message'],
                'editing_options' => $options,
            ]);
            $project->forceFill(['editing_options' => $options])->save();
        });

        return redirect()->to(route('customer.ai-projects').'#porta-project-'.$project->id)
            ->with('porta_message_saved', 'Your instruction was saved to this project. PORTA is awaiting AI editing integration; no AI response was generated.');
    }

    public function updateMessage(Request $request, int $project, int $message): RedirectResponse
    {
        $project = $request->user()->aiProjects()->findOrFail($project);
        $message = $project->messages()
            ->where('user_id', $request->user()->id)
            ->where('sender_role', 'customer')
            ->findOrFail($message);
        $data = $request->validate([
            'message' => ['required', 'string', 'max:5000', 'regex:/\\S/u'],
        ], [
            'message.regex' => 'Enter a message containing text, not only spaces.',
            'message.max' => 'Instructions cannot be longer than 5,000 characters.',
        ]);
        $content = trim($data['message']);

        DB::transaction(function () use ($project, $message, $content): void {
            $message->forceFill(['content' => $content, 'edited_at' => now()])->save();
            $firstMessageId = $project->messages()->orderBy('id')->value('id');
            if ((int) $firstMessageId === (int) $message->id) {
                $project->forceFill(['instructions' => $content])->save();
            }
        });

        return redirect()->to(route('customer.ai-projects').'#porta-project-'.$project->id)
            ->with('porta_message_updated', 'Your instruction was updated.');
    }

    public function downloadFile(Request $request, int $project, int $file): StreamedResponse
    {
        $project = $request->user()->aiProjects()->findOrFail($project);
        $projectFile = $project->files()->findOrFail($file);
        abort_unless(Storage::disk('local')->exists($projectFile->path), 404);

        return Storage::disk('local')->download($projectFile->path, $projectFile->original_name);
    }

    public function previewFile(Request $request, int $project, int $file): BinaryFileResponse
    {
        $project = $request->user()->aiProjects()->findOrFail($project);
        $projectFile = $project->files()->findOrFail($file);
        abort_unless($projectFile->purpose === 'original' && in_array($projectFile->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true), 404);
        abort_unless(Storage::disk('local')->exists($projectFile->path), 404);

        $extension = match ($projectFile->mime_type) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        };

        return response()->file(Storage::disk('local')->path($projectFile->path), [
            'Content-Type' => $projectFile->mime_type,
            'Content-Disposition' => 'inline; filename="porta-original-'.$projectFile->id.'.'.$extension.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadResult(Request $request, int $project): StreamedResponse
    {
        $project = $request->user()->aiProjects()->findOrFail($project);
        abort_unless($project->status === 'completed' && $project->result_path && $project->result_name, 404);
        abort_unless(Storage::disk('local')->exists($project->result_path), 404);

        return Storage::disk('local')->download($project->result_path, $project->result_name);
    }

    private function availableServices(): array
    {
        $service = config('creative_services.ai-services');

        return $service ? ['ai-services' => $service] : [];
    }

    private function validateMessage(Request $request, CustomerAiProject $project): array
    {
        $studio = in_array($project->studio_type, ['photo', 'poster'], true) ? $project->studio_type : 'photo';
        $allowedOptions = array_keys(config('porta.studio_options.'.$studio, []));

        return $request->validate([
            'message' => ['required', 'string', 'max:5000', 'regex:/\\S/u'],
            'editing_options' => ['nullable', 'array', 'max:8'],
            'editing_options.*' => ['required', 'string', Rule::in($allowedOptions)],
        ], [
            'message.regex' => 'Enter a message containing text, not only spaces.',
            'message.max' => 'Instructions cannot be longer than 5,000 characters.',
            'editing_options.*.in' => 'Choose editing options available for this project studio.',
        ]);
    }
}
