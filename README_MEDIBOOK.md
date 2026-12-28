# MediBook — Doctor Appointment Booking Platform

Production-structured Doctor Appointment Booking System built with **Flutter (Material Design 3)**, **Laravel REST API (`/api/v1`)**, **Sanctum Auth**, **Laravel Blade + Bootstrap 5 Admin Dashboard**, and **MySQL 8+ (`medibook`)**.

## 1. Project Structure
- `lib/` — Flutter mobile app (Patient & Doctor roles, EN/UR localization, Light/Dark themes)
- `backend/` — Laravel backend (REST API `/api/v1`, Blade Admin Panel, Migrations, Seeders, Feature Tests)

## 2. Backend Setup (Laravel + MySQL)
1. Create MySQL database:
   ```sql
   CREATE DATABASE medibook CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. Configure `backend/.env` (see `backend/.env.example`):
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=medibook
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Run migrations and seeders:
   ```bash
   cd backend
   php artisan migrate --seed
   php artisan storage:link
   php artisan serve --host=0.0.0.0 --port=8000
   ```
4. Admin Dashboard: `http://127.0.0.1:8000/admin/login`

## 3. Demo Credentials (Development Only)
Never use default demo credentials in production.
- **Admin:** `admin@medibook.test` / `password`
- **Doctor (Approved):** `doctor1@medibook.test` .. `doctor13@medibook.test` / `password`
- **Doctor (Pending):** `doctor14@medibook.test`, `doctor15@medibook.test` / `password`
- **Patient:** `patient1@medibook.test` .. `patient20@medibook.test` / `password`

## 4. Flutter App Setup
```bash
flutter pub get
# Android Emulator (uses default http://10.0.2.2:8000/api/v1)
flutter run

# Physical Android Device (use your PC LAN IP)
flutter run --dart-define=API_BASE_URL=http://192.168.1.100:8000/api/v1
```
You can also change the API server URL directly inside the app via the server settings icon on the Login screen or inside Profile → API Server URL.

## 5. Build Android Release APK
```bash
flutter build apk --release --dart-define=API_BASE_URL=https://your-domain.com/api/v1
```
Output APK: `build/app/outputs/flutter-apk/app-release.apk`

## 6. Key API Endpoints (`/api/v1`)
- **Auth:** `POST /register`, `POST /login`, `POST /logout`, `POST /forgot-password`, `POST /reset-password`, `GET /me`, `PUT /profile`, `PUT /change-password`
- **Discovery:** `GET /doctors`, `GET /doctors/{id}`, `GET /doctors/{id}/reviews`, `GET /doctors/{id}/availability`, `GET /specializations`, `GET /clinics`, `GET /articles`
- **Patient:** `GET/POST /appointments`, `GET /appointments/{id}`, `POST /appointments/{id}/cancel`, `POST /appointments/{id}/reschedule`, `POST /appointments/{id}/review`, `GET /favorites`, `POST /favorites/{id}/toggle`, `GET /notifications`
- **Doctor (`role:doctor`):** `GET /doctor/dashboard`, `GET /doctor/appointments`, `POST /doctor/appointments/{id}/accept|reject|no-show`, `GET/POST/PUT/DELETE /doctor/schedules`, `POST /doctor/exceptions`, `GET /doctor/patients`, `PUT /doctor/profile`
- **Admin (`role:admin`):** `GET /admin/dashboard`, `GET /admin/doctors`, `POST /admin/doctors/{id}/approve|reject`, `GET /admin/patients`, `GET /admin/appointments`, CRUD `/admin/clinics` & `/admin/specializations`, `GET /admin/reports`

## 7. Security & Double-Booking Prevention
- Database-level **unique nullable `active_slot_key`** (`{doctor_id}_{date}_{start_time}`) + `DB::transaction` + `lockForUpdate()` prevents concurrent double bookings.
- Cancelling or rejecting clears `active_slot_key` to `NULL`, safely releasing the slot for future booking.
- Laravel Sanctum tokens stored in `flutter_secure_storage`.
- Role-based middleware (`role:doctor`, `role:admin`) enforces strict authorization.
- Rate limiting (`throttle:15,1`) on auth endpoints.
