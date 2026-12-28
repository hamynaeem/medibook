@extends('admin.layout')
@section('title', 'Patient Management')

@section('content')
<div class="card p-4">
    <form class="row g-2 mb-3" method="GET">
        <div class="col-md-5"><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search by patient name or email..."></div>
        <div class="col-auto"><button class="btn btn-primary">Search</button></div>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr><th>Name</th><th>Email</th><th>Phone</th><th>City</th><th>Bookings</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
            @foreach($patients as $p)
                <tr>
                    <td class="fw-semibold">{{ $p->name }}</td>
                    <td>{{ $p->email }}</td>
                    <td>{{ $p->phone ?? '—' }}</td>
                    <td>{{ $p->patientProfile?->city ?? '—' }}</td>
                    <td>{{ $p->patient_appointments_count }}</td>
                    <td><span class="badge bg-{{ $p->status === 'active' ? 'success' : 'danger' }}">{{ ucfirst($p->status) }}</span></td>
                    <td>
                        <form method="POST" action="{{ route('admin.patients.toggle', $p->id) }}">
                            @csrf
                            <button class="btn btn-sm btn-outline-{{ $p->status === 'active' ? 'danger' : 'success' }}">
                                {{ $p->status === 'active' ? 'Suspend' : 'Activate' }}
                            </button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $patients->links() }}
</div>
@endsection
