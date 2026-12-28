@extends('admin.layout')
@section('title', 'System Settings')

@section('content')
<div class="card p-4" style="max-width: 720px;">
    <form method="POST" action="{{ route('admin.settings.save') }}">
        @csrf
        <div class="mb-3"><label class="form-label fw-semibold">Application Name</label><input name="app_name" value="{{ $settings['app_name'] }}" class="form-control"></div>
        <div class="mb-3"><label class="form-label fw-semibold">Contact Email</label><input name="contact_email" value="{{ $settings['contact_email'] }}" class="form-control"></div>
        <div class="mb-3"><label class="form-label fw-semibold">Contact Phone</label><input name="contact_phone" value="{{ $settings['contact_phone'] }}" class="form-control"></div>
        <div class="mb-3"><label class="form-label fw-semibold">Default Slot Duration (minutes)</label><input type="number" name="default_slot_duration" value="{{ $settings['default_slot_duration'] }}" class="form-control"></div>
        <div class="mb-3"><label class="form-label fw-semibold">Cancellation Policy</label><textarea name="cancellation_policy" rows="3" class="form-control">{{ $settings['cancellation_policy'] }}</textarea></div>
        <button class="btn btn-primary">Save Settings</button>
    </form>
</div>
@endsection
