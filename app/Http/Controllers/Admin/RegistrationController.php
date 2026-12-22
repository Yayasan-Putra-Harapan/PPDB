<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInterviewScheduleRequest;
use App\Models\InterviewSchedule;
use App\Models\Registration;
use App\Services\StudentAccountProvisioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegistrationController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('q'));
        $status = trim((string) $request->string('status'));

        $query = Registration::query()
            ->with([
                'parentUser:id,name,email,phone',
                'parentDetail',
                'achievementLevel',
                'latestInterviewSchedule',
                'siakadAccount',
            ])
            ->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('registration_number', 'like', "%{$search}%")
                    ->orWhere('previous_school', 'like', "%{$search}%")
                    ->orWhereHas('parentUser', function ($pq) use ($search): void {
                        $pq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        $registrations = $query->paginate(15)->withQueryString()->through(function (Registration $reg): array {
            return [
                'id' => $reg->id,
                'registration_number' => $reg->registration_number,
                'registration_type' => $reg->registration_type,
                'full_name' => $reg->full_name,
                'unit_name' => $reg->unit_name,
                'is_boarding' => $reg->is_boarding,
                'previous_school' => $reg->previous_school,
                'academic_score' => $reg->academic_score,
                'achievement_level' => $reg->achievementLevel?->name,
                'status' => $reg->status,
                'created_at' => $reg->created_at?->format('d M Y H:i'),
                'parent_name' => $reg->parentUser?->name,
                'parent_phone' => $reg->parentUser?->phone ?: $reg->parentDetail?->father_phone,
                'whatsapp_url' => $this->formatWhatsappUrl($reg->parentUser?->phone ?: $reg->parentDetail?->father_phone),
                'interview_schedule' => $reg->latestInterviewSchedule ? [
                    'scheduled_at' => $reg->latestInterviewSchedule->scheduled_at?->format('d M Y, H:i'),
                    'location_or_link' => $reg->latestInterviewSchedule->location_or_link,
                ] : null,
                'siakad_email' => $reg->siakadAccount?->siakad_email,
            ];
        });

        $stats = [
            'total' => Registration::count(),
            'menunggu_dihubungi' => Registration::where('status', Registration::STATUS_MENUNGGU_DIHUBUNGI)->count(),
            'terjadwal_wawancara' => Registration::where('status', Registration::STATUS_TERJADWAL_WAWANCARA)->count(),
            'diterima' => Registration::where('status', Registration::STATUS_DITERIMA)->count(),
        ];

        return Inertia::render('Admin/Registrations/Index', [
            'registrations' => $registrations,
            'stats' => $stats,
            'filters' => [
                'q' => $search,
                'status' => $status ?: 'all',
            ],
        ]);
    }

    public function show(Registration $registration): Response
    {
        $registration->load([
            'parentUser:id,name,email,phone',
            'parentDetail',
            'achievementLevel',
            'interviewSchedules.creator:id,name',
            'siakadAccount',
        ]);

        $parentPhone = $registration->parentUser?->phone ?: $registration->parentDetail?->father_phone;

        return Inertia::render('Admin/Registrations/Show', [
            'registration' => [
                'id' => $registration->id,
                'registration_number' => $registration->registration_number,
                'registration_type' => $registration->registration_type,
                'unit_name' => $registration->unit_name,
                'academic_year_name' => $registration->academic_year_name,
                'is_boarding' => $registration->is_boarding,
                'nis' => $registration->nis,
                'full_name' => $registration->full_name,
                'first_name' => $registration->first_name,
                'last_name' => $registration->last_name,
                'birth_place' => $registration->birth_place,
                'birth_date' => $registration->birth_date?->format('Y-m-d'),
                'birth_date_formatted' => $registration->birth_date?->translatedFormat('d F Y'),
                'gender' => $registration->gender,
                'previous_school' => $registration->previous_school,
                'special_needs' => $registration->special_needs,
                'address' => $registration->address,
                'child_order' => $registration->child_order,
                'student_phone' => $registration->student_phone,
                'is_kps_pkh_recipient' => $registration->is_kps_pkh_recipient,
                'is_kip_kpb_recipient' => $registration->is_kip_kpb_recipient,
                'is_pip_eligible' => $registration->is_pip_eligible,
                'academic_score' => $registration->academic_score,
                'achievement_level' => $registration->achievementLevel ? [
                    'name' => $registration->achievementLevel->name,
                    'rating_scale' => $registration->achievementLevel->rating_scale,
                    'conversion_score' => $registration->achievementLevel->conversion_score,
                ] : null,
                'has_certificate' => $registration->achievement_certificate_path !== null,
                'certificate_url' => $registration->achievement_certificate_path
                    ? route('registrations.certificate', $registration)
                    : null,
                'status' => $registration->status,
                'created_at' => $registration->created_at?->format('d M Y H:i'),
                'parent_user' => [
                    'name' => $registration->parentUser?->name,
                    'email' => $registration->parentUser?->email,
                    'phone' => $parentPhone,
                    'whatsapp_url' => $this->formatWhatsappUrl($parentPhone),
                ],
                'parent_detail' => $registration->parentDetail,
                'interview_schedules' => $registration->interviewSchedules->map(fn ($schedule) => [
                    'id' => $schedule->id,
                    'contacted_via_wa_at' => $schedule->contacted_via_wa_at?->format('d M Y H:i'),
                    'scheduled_at' => $schedule->scheduled_at?->format('d M Y, H:i'),
                    'location_or_link' => $schedule->location_or_link,
                    'notes' => $schedule->notes,
                    'creator_name' => $schedule->creator?->name,
                ]),
                'siakad_account' => $registration->siakadAccount ? [
                    'siakad_email' => $registration->siakadAccount->siakad_email,
                    'initial_password_hint' => $registration->siakadAccount->initial_password_hint,
                    'default_password_format' => $registration->birth_date?->format('dmY'),
                    'synced_to_mdm_at' => $registration->siakadAccount->synced_to_mdm_at?->format('d M Y H:i'),
                    'mdm_student_id' => $registration->siakadAccount->mdm_student_id,
                ] : null,
            ],
        ]);
    }

    public function storeInterviewSchedule(
        StoreInterviewScheduleRequest $request,
        Registration $registration,
    ): RedirectResponse {
        $validated = $request->validated();

        InterviewSchedule::create([
            'registration_id' => $registration->id,
            'contacted_via_wa_at' => $validated['contacted_via_wa_at'] ?? now(),
            'scheduled_at' => $validated['scheduled_at'],
            'location_or_link' => $validated['location_or_link'],
            'notes' => $validated['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        if ($registration->status === Registration::STATUS_MENUNGGU_DIHUBUNGI) {
            $registration->update(['status' => Registration::STATUS_TERJADWAL_WAWANCARA]);
        }

        return back()->with('success', 'Jadwal wawancara berhasil dicatat dan status pendaftar diperbarui.');
    }

    public function accept(
        Registration $registration,
        StudentAccountProvisioningService $provisioningService,
    ): RedirectResponse {
        $registration->update(['status' => Registration::STATUS_DITERIMA]);
        $account = $provisioningService->provision($registration);

        if ($account->synced_to_mdm_at === null) {
            return back()->with(
                'error',
                "Status DITERIMA & akun SIAKAD ({$account->siakad_email}) dibuat, namun sinkronisasi gagal. Periksa usia/tanggal lahir siswa di log atau coba kembali."
            );
        }

        return back()->with(
            'success',
            "Pendaftar dinyatakan DITERIMA. Akun SIAKAD dibuat: {$account->siakad_email}"
        );
    }

    public function reject(Registration $registration): RedirectResponse
    {
        $registration->update(['status' => Registration::STATUS_DITOLAK]);

        return back()->with('success', 'Status pendaftar diperbarui menjadi Ditolak.');
    }

    public function downloadCertificate(Request $request, Registration $registration): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->isAdmin() || $registration->parent_user_id === $user->id), 403);
        abort_unless(
            $registration->achievement_certificate_path
            && Storage::disk('public')->exists($registration->achievement_certificate_path),
            404
        );

        return Storage::disk('public')->response($registration->achievement_certificate_path);
    }

    protected function formatWhatsappUrl(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return "https://wa.me/{$digits}";
    }
}
