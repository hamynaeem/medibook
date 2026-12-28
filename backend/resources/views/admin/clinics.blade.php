@extends('admin.layout')
@section('title', 'Clinics & Hospitals')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card p-4">
            <h6 class="fw-bold mb-3">Add New Clinic</h6>
            <form method="POST" action="{{ route('admin.clinics.store') }}">
                @csrf
                <div class="mb-2"><label class="form-label small">Name</label><input name="name" class="form-control" required></div>
                <div class="mb-2"><label class="form-label small">City</label><input name="city" class="form-control" required></div>
                <div class="mb-2"><label class="form-label small">Address</label><input name="address" class="form-control" required></div>
                <div class="mb-2"><label class="form-label small">Phone</label><input name="phone" class="form-control"></div>
                <div class="form-check mb-3"><input type="checkbox" name="is_hospital" value="1" class="form-check-input" id="ish"><label for="ish" class="form-check-label small">Is Hospital</label></div>
                <button class="btn btn-primary w-100">Add Clinic</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card p-4">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Name</th><th>City</th><th>Type</th><th>Doctors</th><th></th></tr></thead>
                <tbody>
                @foreach($clinics as $c)
                    <tr>
                        <td><div class="fw-semibold">{{ $c->name }}</div><small class="text-muted">{{ $c->address }}</small></td>
                        <td>{{ $c->city }}</td>
                        <td><span class="badge bg-info text-dark">{{ $c->is_hospital ? 'Hospital' : 'Clinic' }}</span></td>
                        <td>{{ $c->doctors_count }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.clinics.delete', $c->id) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
