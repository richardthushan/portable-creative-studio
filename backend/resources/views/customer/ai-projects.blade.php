@extends('layouts.customer')

@section('title', 'PORTA Image Studio | Portable Creative Studio')

@section('customer-content')
<section class="porta-workspace" data-porta-workspace>
    <header class="porta-heading">
        <div>
            <p class="eyebrow">PORTABLE CREATIVE STUDIO / IMAGE WORKSPACE</p>
            <h1><span class="porta-wordmark">PORTA</span> <span class="porta-heading-subtitle">Image Editing Studio</span></h1>
            <p>Prepare a photo or poster edit request for your creative workspace.</p>
        </div>
        <div class="porta-brand-mark" aria-label="Portable Creative Studio hummingbird mark">
            <img src="{{ asset('images/brand-logo.png') }}" alt="" width="48" height="48">
            <span>PORTABLE<br><strong>CREATIVE STUDIO</strong></span>
        </div>
    </header>

    <div class="porta-notice" role="note">
        <span class="porta-notice-icon" aria-hidden="true">i</span>
        <div><strong>Secure image upload</strong><p>PORTA saves your original image privately with your studio request. No AI edit is run and no edited image is created.</p></div>
    </div>

    @if(session('ai_project_submitted'))<div class="form-success" role="status">{{ session('ai_project_submitted') }}</div>@endif
    @if(session('porta_message_saved'))<div class="form-success" role="status">{{ session('porta_message_saved') }}</div>@endif
    @if(session('porta_message_updated'))<div class="form-success" role="status">{{ session('porta_message_updated') }}</div>@endif
    @if($errors->any())<div class="form-error" role="alert">{{ $errors->first() }}</div>@endif

    @if($services)
        <form class="porta-editor" method="post" action="{{ route('customer.ai-projects.store') }}" enctype="multipart/form-data" data-porta-form>
            @csrf
            <input type="hidden" name="service_slug" value="{{ array_key_first($services) }}">
            <input type="hidden" name="instructions" value="{{ old('instructions') }}" data-porta-instructions>
            <input type="hidden" name="studio_type" value="{{ old('studio_type', 'photo') }}" data-porta-studio-input>

            <section class="porta-studio-switcher" aria-labelledby="porta-studio-title">
                <div class="porta-section-title"><div><p class="eyebrow">CHOOSE YOUR WORKSPACE</p><h2 id="porta-studio-title">Select a studio</h2></div><span class="porta-ui-label">PORTA WORKSPACE</span></div>
                <div class="porta-studio-options" role="group" aria-label="Editing studio">
                    <button class="porta-studio-option is-selected" type="button" data-porta-studio="photo" aria-pressed="true">
                        <span class="porta-studio-glyph porta-photo-glyph" aria-hidden="true">&#9673;</span><span><strong>Photo Studio</strong><small>Retouching, light, color and photo refinements</small></span><span class="porta-radio" aria-hidden="true"></span>
                    </button>
                    <button class="porta-studio-option" type="button" data-porta-studio="poster" aria-pressed="false">
                        <span class="porta-studio-glyph porta-poster-glyph" aria-hidden="true">&#9635;</span><span><strong>Poster Studio</strong><small>Composition, background and poster direction</small></span><span class="porta-radio" aria-hidden="true"></span>
                    </button>
                </div>
            </section>

            <div class="porta-editor-grid">
                <section class="porta-panel porta-image-panel" aria-labelledby="porta-image-title">
                    <div class="porta-section-title"><div><p class="eyebrow">01 / SOURCE IMAGE</p><h2 id="porta-image-title">Your image</h2></div><span class="porta-step-dot">01</span></div>
                    <label class="porta-upload" data-porta-dropzone>
                        <input class="porta-file-input" type="file" name="image" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" data-porta-file data-porta-max-size-mb="{{ max(1, (int) ceil(config('porta.image_upload_max_kilobytes', 20480) / 1024)) }}" required>
                        <span class="porta-upload-icon" aria-hidden="true">&#65291;</span>
                        <strong data-porta-upload-title>Choose an image to preview</strong>
                        <span data-porta-upload-hint>JPG, PNG or WebP - up to {{ max(1, (int) ceil(config('porta.image_upload_max_kilobytes', 20480) / 1024)) }} MB</span>
                        <span class="porta-upload-button">Browse files</span>
                    </label>
                    <div class="porta-preview" data-porta-preview hidden>
                        <img data-porta-preview-image alt="Selected source image preview">
                        <span class="porta-original-badge">ORIGINAL PREVIEW</span>
                        <button class="porta-remove-image" type="button" data-porta-remove aria-label="Remove selected image">&#215;</button>
                    </div>
                    @error('image')<span class="field-error">{{ $message }}</span>@enderror
                    <p class="porta-helper">JPEG, PNG or WebP. The original stays private and unchanged after upload.</p>
                </section>

                <section class="porta-panel porta-instructions-panel" aria-labelledby="porta-instructions-title">
                    <div class="porta-section-title"><div><p class="eyebrow">02 / EDIT DIRECTION</p><h2 id="porta-instructions-title">Tell PORTA what to change</h2></div><span class="porta-step-dot">02</span></div>
                    <div class="porta-chat-context"><span class="porta-chat-avatar">P</span><p><strong>PORTA</strong><span>Describe the edit you want. This request is sent to the studio for review.</span></p><span class="porta-preview-tag">REQUEST ONLY</span></div>
                    <label class="field porta-prompt-field" for="porta-prompt">Your edit instructions</label>
                    <textarea id="porta-prompt" class="porta-prompt" rows="6" maxlength="4600" placeholder="For example: brighten the subject, keep the natural skin tones, and soften the background." data-porta-prompt>{{ old('instructions') }}</textarea>
                    @error('instructions')<span class="field-error">{{ $message }}</span>@enderror
                    <div class="porta-prompt-footer"><span>Be specific about what should change and what should stay.</span><span data-porta-count>0 / 4600</span></div>
                    <div class="porta-options-block">
                        <div class="porta-options-heading"><strong>Editing options</strong><span>Request preferences</span></div>
                        @foreach(['photo' => config('porta.studio_options.photo', []), 'poster' => config('porta.studio_options.poster', [])] as $studio => $options)
                            <div class="porta-option-list" data-porta-options data-porta-options-studio="{{ $studio }}" @if($studio !== old('studio_type', 'photo')) hidden @endif>
                                @foreach($options as $key => $label)
                                    <label class="porta-option"><input type="checkbox" name="editing_options[]" value="{{ $key }}" @checked(is_array(old('editing_options')) && in_array($key, old('editing_options'), true))><span class="porta-check" aria-hidden="true">&#10003;</span>{{ $label }}</label>
                                @endforeach
                            </div>
                        @endforeach
                        <p class="porta-options-note" data-porta-poster-guidance @if(old('studio_type', 'photo') !== 'poster') hidden @endif>Poster Studio preserves existing text, spelling, logos and brand identity unless you explicitly request changes.</p>
                        @error('editing_options.*')<span class="field-error">{{ $message }}</span>@enderror
                        <p class="porta-options-note">Options are saved with your request. They are not applied automatically.</p>
                    </div>
                    <button class="porta-submit button" type="submit"><span>Save original and send request for review</span><span aria-hidden="true">&#8594;</span></button>
                    <p class="porta-submit-note">The success message appears only after the original and project data are saved.</p>
                </section>
            </div>
        </form>

        <section class="porta-output-panel" aria-label="Edit status and comparison area">
            <div class="porta-output-status"><span class="porta-status-dot" aria-hidden="true"></span><div><span class="eyebrow">CURRENT STATUS</span><strong>Draft request</strong><small>No AI edit has been run.</small></div></div>
            <div class="porta-output-comparison"><div><span class="eyebrow">BEFORE</span><strong>Original image</strong></div><span class="porta-compare-divider" aria-hidden="true">&#8596;</span><div><span class="eyebrow">AFTER</span><strong>Edited result</strong><small>Available after editing is connected</small></div></div>
            <span class="porta-ui-label">COMPARISON PREVIEW AREA - NO RESULT GENERATED</span>
        </section>
    @else
        <div class="customer-empty"><p>No AI services are currently available for requests.</p></div>
    @endif

    <section class="porta-history" aria-labelledby="porta-history-title">
        <div class="porta-history-heading"><div><p class="eyebrow">YOUR WORKSPACE</p><h2 id="porta-history-title">Project history</h2><p>Submitted requests and studio updates are kept here.</p></div><span class="porta-history-count">{{ $projects->total() }} {{ Str::plural('project', $projects->total()) }}</span></div>
        @if($projects->isNotEmpty())
            <div class="porta-history-list">
                @foreach($projects as $project)
                    @php
                        $isPosterProject = $project->studio_type === 'poster' || str_contains($project->instructions, 'PORTA studio: Poster Studio');
                        $isPhotoProject = $project->studio_type === 'photo' || str_contains($project->instructions, 'PORTA studio: Photo Studio');
                        $messageStudio = in_array($project->studio_type, ['photo', 'poster'], true) ? $project->studio_type : 'photo';
                        $systemStatusMessage = match ($project->status) {
                            'in_progress' => 'The studio has marked this project as in progress. No AI response is available in this phase.',
                            'completed' => 'The studio marked this project complete. Any studio-supplied result is listed below.',
                            'rejected' => 'The studio marked this project as not proceeding. Contact support if you need more information.',
                            default => 'Your instructions are saved and awaiting AI editing integration. No AI response has been generated.',
                        };
                    @endphp
                    <article class="porta-history-card" id="porta-project-{{ $project->id }}">
                        <div class="porta-history-card-top"><div class="porta-project-kind"><span class="porta-project-icon" aria-hidden="true">{{ $isPosterProject ? 'Poster' : 'Photo' }}</span><div><strong>{{ $isPosterProject ? 'Poster Studio request' : ($isPhotoProject ? 'Photo Studio request' : 'AI project request') }}</strong><small>Submitted {{ $project->created_at->format('M j, Y') }}</small></div></div><span class="customer-status">{{ $project->statusLabel() }}</span></div>
                        <section class="porta-conversation" aria-label="Conversation for {{ $isPosterProject ? 'Poster Studio' : 'Photo Studio' }} project">
                            <div class="porta-conversation-heading"><div><p class="eyebrow">PROJECT CONVERSATION</p><h3>Editing instructions</h3></div><span class="porta-conversation-count">{{ $project->messages->where('sender_role', 'customer')->count() }} {{ Str::plural('message', $project->messages->where('sender_role', 'customer')->count()) }}</span></div>
                            <div class="porta-message-list">
                                @foreach($project->messages as $message)
                                    @if($message->sender_role === 'customer' && (int) $message->user_id === (int) auth()->id())
                                        <article class="porta-message porta-message-customer">
                                            <div class="porta-message-meta"><strong>You</strong><time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('M j, Y - g:i A') }}</time>@if($message->edited_at)<span class="porta-edited-label">Edited {{ $message->edited_at->format('M j, g:i A') }}</span>@endif</div>
                                            <p class="porta-message-content">{{ $message->content }}</p>
                                            @if($message->editing_options)<div class="porta-message-options"><span>Options</span>@foreach($message->editing_options as $option)<small>{{ config('porta.studio_options.'.$messageStudio.'.'.$option, $option) }}</small>@endforeach</div>@endif
                                            <button class="porta-edit-toggle" type="button" data-porta-edit-toggle aria-expanded="false">Edit your instruction</button>
                                            <form class="porta-edit-message-form" method="post" action="{{ route('customer.ai-projects.messages.update', ['project' => $project->id, 'message' => $message->id]) }}" data-porta-edit-form hidden>
                                                @csrf
                                                @method('PUT')
                                                <label class="field" for="porta-edit-{{ $message->id }}">Edit this instruction</label>
                                                <textarea id="porta-edit-{{ $message->id }}" name="message" maxlength="5000" required>{{ $message->content }}</textarea>
                                                <div class="porta-edit-actions"><button class="button button-secondary" type="submit">Save instruction</button><button class="porta-edit-cancel" type="button" data-porta-edit-cancel>Cancel</button></div>
                                            </form>
                                        </article>
                                    @endif
                                @endforeach
                            </div>
                            <aside class="porta-system-message" role="note"><span class="porta-system-mark" aria-hidden="true">P</span><div><div class="porta-message-meta"><strong>PORTA system status</strong><time datetime="{{ $project->updated_at->toIso8601String() }}">{{ $project->updated_at->format('M j, Y - g:i A') }}</time></div><p>{{ $systemStatusMessage }}</p></div></aside>
                            <form class="porta-message-form" method="post" action="{{ route('customer.ai-projects.messages.store', $project) }}" data-porta-message-form>
                                @csrf
                                <label class="field" for="porta-followup-{{ $project->id }}">Add an instruction</label>
                                <textarea id="porta-followup-{{ $project->id }}" name="message" rows="3" maxlength="5000" placeholder="Add a follow-up instruction for this project..." required></textarea>
                                <div class="porta-followup-options"><span>Include options with this instruction</span><div class="porta-option-list">@foreach(config('porta.studio_options.'.$messageStudio, []) as $key => $label)<label class="porta-option"><input type="checkbox" name="editing_options[]" value="{{ $key }}" @checked(is_array($project->editing_options) && in_array($key, $project->editing_options, true))><span class="porta-check" aria-hidden="true">&#10003;</span>{{ $label }}</label>@endforeach</div>@if($messageStudio === 'poster')<small class="porta-options-note">Existing text, spelling, logos and brand identity stay unchanged unless you explicitly request changes.</small>@endif</div>
                                <div class="porta-followup-footer"><small>Saved to this project. No AI reply will be generated in this phase.</small><button class="button" type="submit" data-porta-message-submit>Save instruction</button></div>
                            </form>
                        </section>
                        @if($project->files->isNotEmpty())<div class="ai-file-list"><strong>Uploaded files</strong>@foreach($project->files as $file)<div class="porta-file-row">@if($file->purpose === 'original' && str_starts_with($file->mime_type, 'image/'))<img class="porta-history-original" src="{{ route('customer.ai-projects.files.preview', ['project' => $project->id, 'file' => $file->id]) }}" alt="Original image for this project" loading="lazy">@endif<a class="inline-link" href="{{ route('customer.ai-projects.files.download', ['project' => $project->id, 'file' => $file->id]) }}">{{ $file->original_name }} <span aria-hidden="true">&#8595;</span></a>@if($file->image_width && $file->image_height)<small>{{ $file->image_width }} x {{ $file->image_height }} px - {{ number_format($file->size / 1048576, 2) }} MB</small>@endif</div>@endforeach</div>@endif
                        @if($project->status === 'completed' && $project->result_path)<p class="porta-existing-result"><span>Studio supplied file</span><a class="button button-secondary" href="{{ route('customer.ai-projects.result', $project->id) }}">Download result <span aria-hidden="true">&#8595;</span></a></p>@endif
                    </article>
                @endforeach
            </div>
            {{ $projects->links() }}
        @else
            <div class="porta-history-empty"><span class="porta-empty-icon" aria-hidden="true">&#9676;</span><div><strong>Your project history will appear here</strong><p>Requests submitted for studio review and their updates will be listed in this space.</p></div></div>
        @endif
    </section>
</section>
@endsection
