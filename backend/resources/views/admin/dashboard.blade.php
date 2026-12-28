@extends('admin.layout')
@section('title', 'Overview Dashboard')

@section('content')
<div class="row g-3 mb-4">
    @php
        $cards = [
            ['Total Patients', $stats['patients'], 'bi-people-fill', 'primary'],
            ['Verified Doctors', $stats['verified_doctors'].' / '.$stats['doctors'], 'bi-patch-check-fill', 'success'],
            ['Pending Approvals', $stats['pending_doctors'], 'bi-hourglass-split', 'warning'],
            ['Clinics & Hospitals', $stats['clinics'], 'bi-building', 'info'],
            ['Total Appointments', $stats['appointments'], 'bi-calendar2-check', 'primary'],
            ["Today's Bookings", $stats['today_appointments'], 'bi-calendar-day', 'teal'],
            ['Cancelled', $stats['cancelled_appointments'], 'bi-x-circle', 'danger'],
        ];
    @endphp
    @foreach($cards as [$label, $value, $icon, $color])
        <div class="col-md-4 col-lg-3">
            <div class="card stat-card p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">{{ $label }}</div>
                        <div class="fs-3 fw-bold">{{ $value }}</div>
                    </div>
                    <i class="bi {{ $icon }} fs-2 text-{{ $color === 'teal' ? 'success' : $color }} opacity-75"></i>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card p-4 h-100">
            <h6 class="fw-bold mb-3">Appointments by Status</h6>
            <canvas id="statusChart" height="220"></canvas>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Pending Doctor Approvals</h6>
                <a href="{{ route('admin.doctors') }}" class="small">View all</a>
            </div>
            @forelse($pendingDoctors as $doc)
                <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                    <div>
                        <div class="fw-semibold">{{ $doc->professional_name }}</div>
                        <small class="text-muted">{{ $doc->specialization?->name ?? 'General' }} • License: {{ $doc->license_number }}</small>
                    </div>
                    <form method="POST" action="{{ route('admin.doctors.approve', $doc->id) }}">
                        @csrf
                        <button class="btn btn-sm btn-success">Approve</button>
                    </form>
                </div>
            @empty
                <p class="text-muted small mb-0">No pending doctor applications.</p>
            @endforelse
        </div>
    </div>
</div>

<div class="card p-4 mt-4">
    <h6 class="fw-bold mb-3">Recent Appointments</h6>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Ref</th><th>Patient</th><th>Doctor</th><th>Clinic</th><th>Date & Time</th><th>Status</th></tr>
            </thead>
            <tbody>
            @foreach($recentAppointments as $a)
                <tr>
                    <td class="fw-semibold text-primary">{{ $a->reference_number }}</td>
                    <td>{{ $a->patient?->name }}</td>
                    <td>{{ $a->doctor?->professional_name }}</td>
                    <td>{{ $a->clinic?->name }}</td>
                    <td>{{ $a->appointment_date?->toDateString() }} {{ substr($a->start_time, 0, 5) }}</td>
                    <td><span class="badge bg-secondary text-capitalize">{{ str_replace('_', ' ', $a->status) }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const statusData = @json($statusBreakdown);
new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: Object.keys(statusData),
        datasets: [{
            data: Object.values(statusData),
            backgroundColor: ['#f59e0b', '#0a66c2', '#059669', '#dc2626', '#6b7280', '#991b1b']
        }]
    }
});
</script>
@endpush
