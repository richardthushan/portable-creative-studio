@extends('layouts.admin')
@section('title', 'Settings | PCS Admin')
@section('page-heading', 'Settings')
@section('content')
<div class="admin-page-intro"><p>Edit supported public PCS site settings. API keys and credentials are not available here.</p></div>
@if(session('status'))<div class="admin-flash" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="admin-flash text-danger" role="alert">Please review the highlighted settings and try again.</div>@endif
<section class="admin-panel"><form method="post" action="{{ route('admin.settings.update') }}">@csrf @method('PUT')
@foreach($settings as $key => $setting)<label>{{ $setting['label'] }}
@if(in_array($key, ['tagline','address'], true))<textarea name="settings[{{ $key }}]" maxlength="{{ $setting['max'] }}">{{ old('settings.'.$key, $values[$key] ?? '') }}</textarea>
@else<input name="settings[{{ $key }}]" value="{{ old('settings.'.$key, $values[$key] ?? '') }}" maxlength="{{ $setting['max'] }}" @if(str_ends_with($key, '_url')) type="url" @elseif($key === 'email') type="email" @else type="text" @endif>@endif
@error('settings.'.$key)<small class="text-danger">{{ $message }}</small>@enderror</label>@endforeach
<button class="admin-action-button" type="submit">Save public settings</button></form></section>
@endsection
