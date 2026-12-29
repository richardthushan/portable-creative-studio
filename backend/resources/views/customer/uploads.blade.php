@extends('layouts.customer')

@section('title', 'Upload Files | Portable Creative Studio')

@section('customer-content')
<header class="customer-page-heading"><p class="eyebrow">PRIVATE CUSTOMER FILES</p><h1>Upload Files</h1><p>Files are stored privately and visible only from your customer account.</p></header>
<section class="customer-panel customer-wide-panel">
    @if(session('file_uploaded'))<div class="form-success" role="status">{{ session('file_uploaded') }}</div>@endif
    @if($errors->any())<div class="form-error" role="alert">{{ $errors->first('file') }}</div>@endif
    <form class="customer-upload-form" method="post" action="{{ route('customer.uploads.store') }}" enctype="multipart/form-data">
        @csrf
        <label class="field">Choose a file<input type="file" name="file" accept=".jpg,.jpeg,.png,.pdf,.mp4,.mov,.webm" required><small>Accepted: JPG, PNG, PDF, MP4, MOV and WebM. Maximum size: 20 MB.</small></label>
        <button class="button" type="submit">Upload securely <span aria-hidden="true">&uarr;</span></button>
    </form>
</section>
<section class="customer-panel customer-wide-panel customer-list-panel"><div class="customer-panel-heading"><div><p class="eyebrow">YOUR FILES</p><h2>Uploaded files</h2></div></div>
    @if($files->isNotEmpty())
        <div class="customer-record-list">@foreach($files as $file)<div class="customer-record-row"><span><strong>{{ $file->original_name }}</strong><small>{{ number_format($file->size / 1024, 1) }} KB · Uploaded {{ $file->created_at->format('M j, Y') }}</small></span><a class="inline-link" href="{{ route('customer.uploads.download', ['file' => $file->id]) }}">Download <span aria-hidden="true">&darr;</span></a></div>@endforeach</div>
        {{ $files->links() }}
    @else
        <div class="customer-empty"><p>No files uploaded yet.</p><small>Your files will be listed here after upload.</small></div>
    @endif
</section>
@endsection
