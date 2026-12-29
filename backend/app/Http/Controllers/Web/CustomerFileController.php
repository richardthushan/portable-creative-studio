<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerFileController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf,mp4,mov,webm', 'max:20480'],
        ]);

        $upload = $data['file'];
        $user = $request->user();
        $path = $upload->store('customer-uploads/'.$user->id, 'local');

        abort_if(! $path, 500, 'The file could not be stored. Please try again.');

        $user->customerFiles()->create([
            'path' => $path,
            'original_name' => $upload->getClientOriginalName(),
            'mime_type' => $upload->getMimeType() ?: 'application/octet-stream',
            'size' => $upload->getSize(),
        ]);

        return redirect()->route('customer.uploads')->with('file_uploaded', 'Your file was uploaded securely.');
    }

    public function download(Request $request, int $file): StreamedResponse
    {
        $customerFile = $request->user()->customerFiles()->findOrFail($file);
        abort_unless(Storage::disk('local')->exists($customerFile->path), 404);

        return Storage::disk('local')->download($customerFile->path, $customerFile->original_name);
    }
}
