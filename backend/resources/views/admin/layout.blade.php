<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin') - MediBook Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f4f7fb; font-family: system-ui, -apple-system, sans-serif; }
        .sidebar { width: 250px; min-height: 100vh; background: #0f2544; color: #fff; }
        .sidebar .nav-link { color: rgba(255,255,255,.78); border-radius: 8px; margin-bottom: 4px; padding: 10px 14px; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(13,148,136,.9); color: #fff; }
        .stat-card { border: none; border-radius: 14px; box-shadow: 0 2px 10px rgba(15,37,68,.06); }
        .card { border: none; border-radius: 14px; box-shadow: 0 2px 10px rgba(15,37,68,.05); }
    </style>
</head>
<body>
<div class="d-flex">
    <aside class="sidebar p-3 d-flex flex-column">
        <div class="d-flex align-items-center mb-4 px-2">
            <div class="bg-info rounded-3 p-2 me-2 text-dark"><i class="bi bi-hospital fs-5"></i></div>
            <div>
                <div class="fw-bold fs-5 leading-tight">MediBook</div>
                <small class="text-white-50">Admin Portal</small>
            </div>
        </div>
        <ul class="nav flex-column flex-grow-1">
            <li class="nav-item"><a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
            <li class="nav-item"><a href="{{ route('admin.doctors') }}" class="nav-link {{ request()->routeIs('admin.doctors') ? 'active' : '' }}"><i class="bi bi-person-badge me-2"></i>Doctors</a></li>
            <li class="nav-item"><a href="{{ route('admin.patients') }}" class="nav-link {{ request()->routeIs('admin.patients') ? 'active' : '' }}"><i class="bi bi-people me-2"></i>Patients</a></li>
            <li class="nav-item"><a href="{{ route('admin.clinics') }}" class="nav-link {{ request()->routeIs('admin.clinics') ? 'active' : '' }}"><i class="bi bi-building me-2"></i>Clinics</a></li>
            <li class="nav-item"><a href="{{ route('admin.specializations') }}" class="nav-link {{ request()->routeIs('admin.specializations') ? 'active' : '' }}"><i class="bi bi-grid me-2"></i>Specializations</a></li>
            <li class="nav-item"><a href="{{ route('admin.appointments') }}" class="nav-link {{ request()->routeIs('admin.appointments') ? 'active' : '' }}"><i class="bi bi-calendar-check me-2"></i>Appointments</a></li>
            <li class="nav-item"><a href="{{ route('admin.settings') }}" class="nav-link {{ request()->routeIs('admin.settings') ? 'active' : '' }}"><i class="bi bi-gear me-2"></i>Settings</a></li>
        </ul>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button class="btn btn-outline-light btn-sm w-100"><i class="bi bi-box-arrow-right me-1"></i> Sign Out</button>
        </form>
    </aside>
    <main class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold mb-0">@yield('title', 'Dashboard')</h3>
            <span class="text-muted small"><i class="bi bi-person-circle me-1"></i> {{ auth()->user()->name }}</span>
        </div>
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        @yield('content')
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
