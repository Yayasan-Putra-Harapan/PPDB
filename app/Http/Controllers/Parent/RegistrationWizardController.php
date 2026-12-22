<?php

namespace App\Http\Controllers\Parent;

use App\Contracts\MdmServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAlumniRegistrationRequest;
use App\Http\Requests\StoreSiswaBaruRegistrationRequest;
use App\Models\AchievementLevel;
use App\Models\Registration;
use App\Models\RegistrationParent;
use App\Services\StudentAccountProvisioningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegistrationWizardController extends Controller
{
    public function create(MdmServiceInterface $mdmService): Response
    {
        return Inertia::render('Parent/RegistrationWizard', [
            'units' => $mdmService->getUnits(),
            'activeAcademicYear' => $mdmService->getActiveAcademicYear(),
            'achievementLevels' => AchievementLevel::orderBy('rating_scale')->get([
                'id',
                'name',
                'rating_scale',
                'conversion_score',
            ]),
        ]);
    }

    public function verifyAlumni(Request $request, MdmServiceInterface $mdmService): JsonResponse
    {
        $validated = $request->validate([
            'mdm_origin_unit_id' => ['required', 'integer'],
            'nis' => ['required', 'string', 'max:30'],
            'birth_date' => ['required', 'date'],
        ]);

        $alumni = $mdmService->verifyAlumni(
            $validated['mdm_origin_unit_id'],
            $validated['nis'],
            $validated['birth_date'],
        );

        if ($alumni === null) {
            return response()->json([
                'found' => false,
                'message' => 'Data siswa alumni tidak ditemukan. Periksa kembali asal sekolah, NIS, dan tanggal lahir.',
            ], 422);
        }

        return response()->json([
            'found' => true,
            'alumni' => $alumni,
        ]);
    }

    public function storeSiswaBaru(
        StoreSiswaBaruRegistrationRequest $request,
        MdmServiceInterface $mdmService,
        StudentAccountProvisioningService $provisioningService,
    ): RedirectResponse {
        $validated = $request->validated();
        $targetUnit = $this->findUnitOrFail($mdmService, (int) $validated['mdm_target_unit_id']);
        $academicYear = $mdmService->getActiveAcademicYear();
        $nameParts = $provisioningService->parseNameParts($validated['full_name']);

        $certificatePath = null;
        if ($request->hasFile('achievement_certificate')) {
            $certificatePath = $request->file('achievement_certificate')
                ->store('certificates', 'public');
        }

        $registration = DB::transaction(function () use ($request, $validated, $targetUnit, $academicYear, $nameParts, $certificatePath): Registration {
            $registration = Registration::create([
                'registration_number' => 'TEMP-'.Str::uuid(),
                'parent_user_id' => $request->user()->id,
                'registration_type' => Registration::TYPE_SISWA_BARU,
                'mdm_target_unit_id' => $targetUnit['id'],
                'unit_name' => $targetUnit['nama_unit'],
                'mdm_academic_year_id' => $academicYear['id'],
                'academic_year_name' => $academicYear['nama'],
                'is_boarding' => ! empty($targetUnit['supports_boarding']) && (bool) $validated['is_boarding'],
                'full_name' => $validated['full_name'],
                'first_name' => $nameParts['first_name'],
                'last_name' => $nameParts['last_name'],
                'birth_place' => $validated['birth_place'],
                'birth_date' => $validated['birth_date'],
                'gender' => $validated['gender'],
                'previous_school' => $validated['previous_school'],
                'special_needs' => $validated['special_needs'],
                'address' => $validated['address'],
                'child_order' => $validated['child_order'],
                'student_phone' => $validated['student_phone'] ?? null,
                'is_kps_pkh_recipient' => (bool) $validated['is_kps_pkh_recipient'],
                'is_kip_kpb_recipient' => (bool) $validated['is_kip_kpb_recipient'],
                'is_pip_eligible' => (bool) $validated['is_pip_eligible'],
                'academic_score' => $validated['academic_score'],
                'achievement_level_id' => $validated['achievement_level_id'],
                'achievement_certificate_path' => $certificatePath,
                'status' => Registration::STATUS_MENUNGGU_DIHUBUNGI,
            ]);

            $registration->update([
                'registration_number' => sprintf('PPDB-%s-%04d', date('Y'), $registration->id),
            ]);

            $user = $request->user();
            $profile = is_array($user->parent_profile) ? $user->parent_profile : [];

            RegistrationParent::create([
                'registration_id' => $registration->id,
                'father_name' => $validated['father_name'] ?? $profile['father_name'] ?? $user->name,
                'father_education' => $validated['father_education'] ?? $profile['father_education'] ?? 'Lainnya',
                'father_occupation' => $validated['father_occupation'] ?? $profile['father_occupation'] ?? '-',
                'father_income' => $validated['father_income'] ?? $profile['father_income'] ?? '-',
                'father_phone' => $validated['father_phone'] ?? $profile['father_phone'] ?? ($user->phone ?? '-'),
                'mother_name' => $validated['mother_name'] ?? $profile['mother_name'] ?? '-',
                'mother_education' => $validated['mother_education'] ?? $profile['mother_education'] ?? 'Lainnya',
                'mother_occupation' => $validated['mother_occupation'] ?? $profile['mother_occupation'] ?? '-',
                'mother_income' => $validated['mother_income'] ?? $profile['mother_income'] ?? '-',
                'mother_phone' => $validated['mother_phone'] ?? $profile['mother_phone'] ?? ($user->phone ?? '-'),
                'information_source' => $validated['information_source'],
            ]);

            return $registration;
        });

        return redirect()->route('parent.registrations.success', $registration);
    }

    public function storeAlumni(
        StoreAlumniRegistrationRequest $request,
        MdmServiceInterface $mdmService,
        StudentAccountProvisioningService $provisioningService,
    ): RedirectResponse {
        $validated = $request->validated();
        $targetUnit = $this->findUnitOrFail($mdmService, (int) $validated['mdm_target_unit_id']);
        $academicYear = $mdmService->getActiveAcademicYear();

        $alumni = $mdmService->verifyAlumni(
            $validated['mdm_origin_unit_id'],
            $validated['nis'],
            $validated['birth_date'],
        );

        if ($alumni === null) {
            throw ValidationException::withMessages([
                'nis' => 'Verifikasi alumni gagal. Data tidak ditemukan atau tidak cocok.',
            ]);
        }

        $nameParts = $provisioningService->parseNameParts($alumni['full_name']);
        $parentSnapshot = $alumni['parent'] ?? [];

        $registration = DB::transaction(function () use ($request, $validated, $targetUnit, $academicYear, $alumni, $nameParts, $parentSnapshot): Registration {
            $registration = Registration::create([
                'registration_number' => 'TEMP-'.Str::uuid(),
                'parent_user_id' => $request->user()->id,
                'registration_type' => Registration::TYPE_ALUMNI,
                'mdm_target_unit_id' => $targetUnit['id'],
                'unit_name' => $targetUnit['nama_unit'],
                'mdm_academic_year_id' => $academicYear['id'],
                'academic_year_name' => $academicYear['nama'],
                'is_boarding' => ! empty($targetUnit['supports_boarding']) && (bool) $validated['is_boarding'],
                'mdm_origin_unit_id' => (int) $validated['mdm_origin_unit_id'],
                'nis' => $alumni['nis'],
                'full_name' => $alumni['full_name'],
                'first_name' => $nameParts['first_name'],
                'last_name' => $nameParts['last_name'],
                'birth_place' => $alumni['birth_place'],
                'birth_date' => $alumni['birth_date'],
                'gender' => $alumni['gender'],
                'previous_school' => $alumni['unit_name'],
                'special_needs' => 'Tidak',
                'address' => $alumni['address'],
                'child_order' => 1,
                'student_phone' => $alumni['student_phone'] ?? null,
                'is_kps_pkh_recipient' => false,
                'is_kip_kpb_recipient' => false,
                'is_pip_eligible' => false,
                'status' => Registration::STATUS_MENUNGGU_DIHUBUNGI,
            ]);

            $registration->update([
                'registration_number' => sprintf('PPDB-%s-%04d', date('Y'), $registration->id),
            ]);

            RegistrationParent::create([
                'registration_id' => $registration->id,
                'father_name' => $parentSnapshot['father_name'] ?? $request->user()->name,
                'father_education' => $parentSnapshot['father_education'] ?? 'Lainnya',
                'father_occupation' => $parentSnapshot['father_occupation'] ?? '-',
                'father_income' => $parentSnapshot['father_income'] ?? '-',
                'father_phone' => $parentSnapshot['father_phone'] ?? ($request->user()->phone ?? '-'),
                'mother_name' => $parentSnapshot['mother_name'] ?? '-',
                'mother_education' => $parentSnapshot['mother_education'] ?? 'Lainnya',
                'mother_occupation' => $parentSnapshot['mother_occupation'] ?? '-',
                'mother_income' => $parentSnapshot['mother_income'] ?? '-',
                'mother_phone' => $parentSnapshot['mother_phone'] ?? ($request->user()->phone ?? '-'),
                'information_source' => $parentSnapshot['information_source'] ?? 'Alumni',
            ]);

            return $registration;
        });

        return redirect()->route('parent.registrations.success', $registration);
    }

    public function success(Request $request, Registration $registration): Response
    {
        abort_unless($registration->parent_user_id === $request->user()->id, 403);

        return Inertia::render('Parent/RegistrationSuccess', [
            'registration' => [
                'id' => $registration->id,
                'registration_number' => $registration->registration_number,
                'registration_type' => $registration->registration_type,
                'full_name' => $registration->full_name,
                'unit_name' => $registration->unit_name,
                'academic_year_name' => $registration->academic_year_name,
                'is_boarding' => $registration->is_boarding,
                'status' => $registration->status,
            ],
        ]);
    }

    protected function findUnitOrFail(MdmServiceInterface $mdmService, int $unitId): array
    {
        foreach ($mdmService->getUnits() as $unit) {
            if ((int) $unit['id'] === $unitId) {
                return $unit;
            }
        }

        throw ValidationException::withMessages([
            'mdm_target_unit_id' => 'Jenjang / unit tujuan tidak valid.',
        ]);
    }
}
