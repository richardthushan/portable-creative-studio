<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PortfolioCategory;
use App\Models\PortfolioItem;
use App\Models\PortfolioMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminPortfolioController extends Controller
{
    private const MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'video/mp4', 'video/webm', 'video/ogg', 'video/quicktime'];
    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', 'webm', 'ogv', 'mov'];
    private const MAX_UPLOAD_KB = 35840;

    public function index(Request $request): View
    {
        $query = PortfolioItem::with(['category', 'media']);
        if ($search = trim((string) $request->query('q'))) {
            $query->where(fn ($items) => $items->where('title', 'like', '%'.$search.'%')->orWhere('slug', 'like', '%'.$search.'%')->orWhere('description', 'like', '%'.$search.'%'));
        }
        if ($category = $request->query('category')) $query->where('portfolio_category_id', $category);
        if ($request->query('status') === 'published') $query->where('is_published', true);
        if ($request->query('status') === 'draft') $query->where('is_published', false);

        return view('admin.portfolio.index', [
            'items' => $query->orderBy('display_order')->latest()->paginate(15)->withQueryString(),
            'categories' => PortfolioCategory::orderBy('display_order')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.portfolio.form', [
            'item' => new PortfolioItem(['is_published' => false]),
            'categories' => $this->categories(),
            'media' => collect(),
            'projects' => PortfolioItem::with('category')->orderBy('title')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->filled('existing_project_id')) {
            $data = $request->validate(['existing_project_id' => ['required', 'integer', 'exists:portfolio_items,id']]);
            return redirect()->route('admin.portfolio.edit', $data['existing_project_id'])->with('status', 'Existing project folder selected.');
        }

        $data = $this->validated($request);
        $item = PortfolioItem::create($this->itemData($data, $request));
        $this->storeMedia($item, $request->file('media', []));

        return redirect()->route('admin.portfolio.index')->with('status', 'Portfolio item created.');
    }

    public function edit(PortfolioItem $item): View
    {
        $item->load(['media', 'category']);
        $categories = $this->categories();
        if ($item->category && ! $categories->contains('id', $item->category->id)) {
            $categories->push($item->category);
        }

        return view('admin.portfolio.form', [
            'item' => $item,
            'categories' => $categories,
            'media' => $item->media,
            'projects' => PortfolioItem::with('category')->whereKeyNot($item->id)->orderBy('title')->get(),
        ]);
    }

    public function update(Request $request, PortfolioItem $item): RedirectResponse
    {
        $data = $this->validated($request, $item);
        $item->update($this->itemData($data, $request, $item));
        $this->storeMedia($item, $request->file('media', []));

        return redirect()->route('admin.portfolio.index')->with('status', 'Portfolio item updated.');
    }

    public function destroy(PortfolioItem $item): RedirectResponse
    {
        foreach ($item->media as $media) Storage::disk('local')->delete($media->path);
        foreach ([$item->image_path, $item->thumbnail_path] as $legacyPath) {
            $legacyPath = ltrim((string) $legacyPath, '/');
            if ($legacyPath !== '' && str_starts_with($legacyPath, 'uploads/portfolio/') && ! str_contains($legacyPath, '..')) {
                Storage::disk('public')->delete($legacyPath);
                @unlink(public_path($legacyPath));
            }
        }
        $item->delete();

        return back()->with('status', 'Portfolio item deleted.');
    }

    public function togglePublish(PortfolioItem $item): RedirectResponse
    {
        $item->update(['is_published' => ! $item->is_published]);

        return back()->with('status', $item->is_published ? 'Portfolio item published.' : 'Portfolio item unpublished.');
    }

    public function destroyMedia(PortfolioItem $item, PortfolioMedia $media): RedirectResponse
    {
        abort_unless($media->portfolio_item_id === $item->id, 404);
        Storage::disk('local')->delete($media->path);
        $media->delete();

        return back()->with('status', 'Media removed.');
    }

    public function uploadMedia(Request $request, PortfolioItem $item)
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimetypes:'.implode(',', self::MIME_TYPES), 'mimes:'.implode(',', self::EXTENSIONS), 'max:'.self::MAX_UPLOAD_KB],
            'upload_id' => ['required', 'uuid'],
        ]);
        $existing = $item->media()->where('upload_id', $data['upload_id'])->first();
        if ($existing) {
            return response()->json(['id' => $existing->id, 'name' => $existing->original_name, 'status' => 'already-uploaded']);
        }
        $file = $data['file'];
        $path = $file->store('portfolio/'.$item->id, 'local');
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return response()->json([
                'message' => 'The server could not save this file to private portfolio storage. Check that the Laravel storage directory is writable.',
            ], 500);
        }
        $media = $item->media()->create([
            'upload_id' => $data['upload_id'],
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'original_name' => Str::limit(basename($file->getClientOriginalName()), 255, ''),
            'title' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'size' => $file->getSize(),
            'display_order' => $item->media()->count(),
            'is_published' => false,
        ]);

        return response()->json([
            'id' => $media->id,
            'name' => $media->original_name,
            'preview_url' => route('admin.portfolio.media.preview', $media),
            'status' => 'uploaded',
        ], 201);
    }

    public function updateMedia(Request $request, PortfolioItem $item, PortfolioMedia $media): RedirectResponse
    {
        abort_unless($media->portfolio_item_id === $item->id, 404);
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);
        $media->update($data);

        return back()->with('status', 'Media details saved.');
    }

    public function toggleMediaPublish(PortfolioItem $item, PortfolioMedia $media): RedirectResponse
    {
        abort_unless($media->portfolio_item_id === $item->id, 404);
        $media->update(['is_published' => ! $media->is_published]);

        return back()->with('status', $media->is_published ? 'Media published.' : 'Media unpublished.');
    }

    public function setCover(PortfolioItem $item, PortfolioMedia $media): RedirectResponse
    {
        abort_unless($media->portfolio_item_id === $item->id, 404);
        abort_unless(str_starts_with($media->mime_type, 'image/'), 422);
        $item->media()->update(['is_cover' => false]);
        $media->update(['is_cover' => true]);

        return back()->with('status', 'Project cover image updated.');
    }

    public function previewMedia(PortfolioMedia $media): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($media->path), 404);
        return Storage::disk('local')->response($media->path, null, ['Content-Type' => $media->mime_type, 'X-Content-Type-Options' => 'nosniff']);
    }

    private function categories()
    {
        return PortfolioCategory::where('is_active', true)->orderBy('display_order')->orderBy('name')->get();
    }

    private function validated(Request $request, ?PortfolioItem $item = null): array
    {
        return $request->validate([
            'portfolio_category_id' => ['required', 'integer', Rule::exists('portfolio_categories', 'id')->where('is_active', true)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_featured' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
            'media' => ['nullable', 'array'],
            'media.*' => ['file', 'mimetypes:'.implode(',', self::MIME_TYPES), 'mimes:'.implode(',', self::EXTENSIONS), 'max:'.self::MAX_UPLOAD_KB],
        ]);
    }

    private function itemData(array $data, Request $request, ?PortfolioItem $item = null): array
    {
        $slug = Str::slug($data['title']);
        $base = $slug ?: 'portfolio-item';
        $suffix = 2;
        while (PortfolioItem::where('slug', $slug)->when($item, fn ($query) => $query->whereKeyNot($item->id))->exists()) $slug = $base.'-'.$suffix++;

        return [
            'portfolio_category_id' => $data['portfolio_category_id'],
            'title' => $data['title'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'is_published' => $request->boolean('is_published'),
            'display_order' => $data['display_order'] ?? 0,
        ];
    }

    private function storeMedia(PortfolioItem $item, array $files): void
    {
        foreach ($files as $file) {
            if (! $file || ! $file->isValid()) continue;
            $path = $file->store('portfolio/'.$item->id, 'local');
            $item->media()->create([
                'path' => $path,
                'mime_type' => $file->getMimeType(),
                'original_name' => Str::limit(basename($file->getClientOriginalName()), 255, ''),
                'size' => $file->getSize(),
                'display_order' => $item->media()->count(),
            ]);
        }
    }
}
