@extends('admin.layout')
@section('title', 'Doctor Management')

@section('content')
<div class="card p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr><th>Doctor</th><th>Specialization</th><th>License</th><th>Fee</th><th>Rating</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
            @foreach($doctors as $doc)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $doc->professional_name }}</div>
                        <small class="text-muted">{{ $doc->user?->email }} • {{ $doc->qualifications }}</small>
                    </td>
                    <td>{{ $doc->specialization?->name ?? '—' }}</td>
                    <td><code>{{ $doc->license_number ?? '—' }}</code></td>
                    <td>${{ number_format($doc->consultation_fee, 0) }}</td>
                    <td>{{ number_format($doc->average_rating, 1) }} ({{ $doc->total_reviews }})</td>
                    <td>
                        <span class="badge bg-{{ $doc->verification_status === 'approved' ? 'success' : ($doc->verification_status === 'pending' ? 'warning text-dark' : 'danger') }}">
                            {{ ucfirst($doc->verification_status) }}
                        </span>
                    </td>
                    <td class="d-flex gap-1">
                        @if($doc->verification_status !== 'approved')
                            <form method="POST" action="{{ route('admin.doctors.approve', $doc->id) }}">@csrf<button class="btn btn-sm btn-success">Approve</button></form>
                        @endif
                        @if($doc->verification_status === 'pending')
                            <form method="POST" action="{{ route('admin.doctors.reject', $doc->id) }}">@csrf<button class="btn btn-sm btn-outline-danger">Reject</button></form>
                        @elseif($doc->verification_status === 'approved')
                            <form method="POST" action="{{ route('admin.doctors.suspend', $doc->id) }}">@csrf<button class="btn btn-sm btn-outline-warning">Suspend</button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $doctors->links() }}
</div>
@endsection
