@extends('admin.layout')
@section('title', 'All Appointments')

@section('content')
<div class="card p-4">
    <form class="row g-2 mb-3" method="GET">
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach(['pending','confirmed','completed','cancelled','rejected','no_show'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3"><input type="date" name="date" value="{{ request('date') }}" class="form-control"></div>
        <div class="col-auto"><button class="btn btn-primary">Filter</button></div>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light"><tr><th>Reference</th><th>Patient</th><th>Doctor</th><th>Clinic</th><th>Schedule</th><th>Fee</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($appointments as $a)
                <tr>
                    <td class="fw-semibold text-primary">{{ $a->reference_number }}</td>
                    <td>{{ $a->patient?->name }}</td>
                    <td>{{ $a->doctor?->professional_name }}</td>
                    <td>{{ $a->clinic?->name }}</td>
                    <td>{{ $a->appointment_date?->toDateString() }} • {{ substr($a->start_time, 0, 5) }}</td>
                    <td>${{ number_format($a->consultation_fee, 0) }}</td>
                    <td><span class="badge bg-secondary text-capitalize">{{ str_replace('_', ' ', $a->status) }}</span></td>
                    <td>
                        @if(in_array($a->status, ['pending', 'confirmed']))
                            <form method="POST" action="{{ route('admin.appointments.cancel', $a->id) }}">@csrf<button class="btn btn-sm btn-outline-danger">Cancel</button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $appointments->links() }}
</div>
@endsection
