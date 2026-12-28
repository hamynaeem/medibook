<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ApiFormatter;
use App\Models\Clinic;
use App\Models\DoctorProfile;
use App\Models\Favorite;
use App\Models\HealthArticle;
use App\Models\Specialization;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoctorDiscoveryController extends Controller
{
    public function __construct(private readonly AvailabilityService $availability) {}

    public function index(Request $request): JsonResponse
    {
        $query = DoctorProfile::query()
            ->with(['user', 'specialization', 'clinics'])
            ->where('verification_status', 'approved');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('professional_name', 'like', "%{$search}%")
                    ->orWhere('qualifications', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhereHas('specialization', fn ($sq) => $sq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('clinics', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($specId = $request->query('specialization_id')) {
            $query->where('specialization_id', $specId);
        }

        if ($clinicId = $request->query('clinic_id')) {
            $query->whereHas('clinics', fn ($q) => $q->where('clinics.id', $clinicId));
        }

        if ($city = trim((string) $request->query('city', ''))) {
            $query->where(function ($q) use ($city) {
                $q->where('city', 'like', "%{$city}%")
                    ->orWhereHas('clinics', fn ($cq) => $cq->where('city', 'like', "%{$city}%"));
            });
        }

        if ($maxFee = $request->query('max_fee')) {
            $query->where('consultation_fee', '<=', (float) $maxFee);
        }

        if ($minRating = $request->query('min_rating')) {
            $query->where('average_rating', '>=', (float) $minRating);
        }

        match ($request->query('sort')) {
            'popularity' => $query->orderByDesc('total_appointments')->orderByDesc('average_rating'),
            'fee_low' => $query->orderBy('consultation_fee'),
            default => $query->orderByDesc('average_rating')->orderByDesc('total_reviews'),
        };

        $perPage = min(50, max(5, (int) $request->query('per_page', 15)));
        $paginator = $query->paginate($perPage);

        $favIds = $request->user('sanctum')
            ? Favorite::where('user_id', $request->user('sanctum')->id)->pluck('doctor_id')->all()
            : [];

        return response()->json([
            'data' => collect($paginator->items())
                ->map(fn ($doc) => ApiFormatter::doctor($doc, $favIds))
                ->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $doc = DoctorProfile::with(['user', 'specialization', 'clinics', 'schedules.clinic', 'schedules.breaks', 'reviews.patient'])
            ->where('verification_status', 'approved')
            ->findOrFail($id);

        $favIds = $request->user('sanctum')
            ? Favorite::where('user_id', $request->user('sanctum')->id)->pluck('doctor_id')->all()
            : [];

        return response()->json([
            'data' => ApiFormatter::doctor($doc, $favIds, true),
        ]);
    }

    public function reviews(int $id): JsonResponse
    {
        $doc = DoctorProfile::findOrFail($id);
        $reviews = $doc->reviews()->with('patient')->latest()->paginate(20);

        return response()->json([
            'data' => collect($reviews->items())->map(fn ($r) => ApiFormatter::review($r))->values(),
        ]);
    }

    public function specializations(): JsonResponse
    {
        $specs = Specialization::query()
            ->where('is_active', true)
            ->withCount(['doctors' => fn ($q) => $q->where('verification_status', 'approved')])
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $specs->map(fn ($s) => ApiFormatter::specialization($s))->values(),
        ]);
    }

    public function clinics(): JsonResponse
    {
        $clinics = Clinic::query()
            ->where('is_active', true)
            ->withCount('doctors')
            ->orderByDesc('is_hospital')
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $clinics->map(fn ($c) => ApiFormatter::clinic($c))->values(),
        ]);
    }

    public function articles(): JsonResponse
    {
        $articles = HealthArticle::query()
            ->where('is_published', true)
            ->latest('published_date')
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'title' => $a->title,
                'category' => $a->category,
                'summary' => $a->summary,
                'read_time' => $a->read_time,
                'published_date' => $a->published_date?->toDateString(),
            ]);

        return response()->json(['data' => $articles]);
    }

    public function availability(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'clinic_id' => ['required', 'exists:clinics,id'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $doctor = DoctorProfile::where('verification_status', 'approved')->findOrFail($id);
        $slots = $this->availability->getSlots($doctor, (int) $validated['clinic_id'], $validated['date']);

        return response()->json([
            'doctor_id' => $doctor->id,
            'clinic_id' => (int) $validated['clinic_id'],
            'date' => $validated['date'],
            'slots' => $slots,
        ]);
    }

    public function favorites(Request $request): JsonResponse
    {
        $doctors = $request->user()->favoriteDoctors()
            ->with(['user', 'specialization', 'clinics'])
            ->get();
        $favIds = $doctors->pluck('id')->all();

        return response()->json([
            'data' => $doctors->map(fn ($d) => ApiFormatter::doctor($d, $favIds))->values(),
        ]);
    }

    public function toggleFavorite(Request $request, int $doctorId): JsonResponse
    {
        DoctorProfile::findOrFail($doctorId);
        $user = $request->user();
        $existing = Favorite::where('user_id', $user->id)->where('doctor_id', $doctorId)->first();

        if ($existing) {
            $existing->delete();
            $isFavorite = false;
        } else {
            Favorite::create(['user_id' => $user->id, 'doctor_id' => $doctorId]);
            $isFavorite = true;
        }

        return response()->json(['is_favorite' => $isFavorite]);
    }
}
