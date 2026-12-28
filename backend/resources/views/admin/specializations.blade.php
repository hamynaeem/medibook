@extends('admin.layout')
@section('title', 'Specializations')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card p-4">
            <h6 class="fw-bold mb-3">Add Specialization</h6>
            <form method="POST" action="{{ route('admin.specializations.store') }}">
                @csrf
                <div class="mb-2"><label class="form-label small">Name</label><input name="name" class="form-control" required></div>
                <div class="mb-3"><label class="form-label small">Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
                <button class="btn btn-primary w-100">Save</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card p-4">
            <table class="table table-hover mb-0">
                <thead class="table-light"><tr><th>Name</th><th>Slug</th><th>Doctors</th></tr></thead>
                <tbody>
                @foreach($specializations as $s)
                    <tr><td class="fw-semibold">{{ $s->name }}</td><td><code>{{ $s->slug }}</code></td><td>{{ $s->doctors_count }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
