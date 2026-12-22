<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $registrations = $request->user()
            ->registrations()
            ->with([
                'achievementLevel',
                'latestInterviewSchedule',
                'siakadAccount',
                'parentDetail',
            ])
            ->latest()
            ->get()
            ->map(function ($reg) {
                return [
                    'id' => $reg->id,
                    'registration_number' => $reg->registration_number,
                    'nis' => $reg->nis,
                    'registration_type' => $reg->registration_type,
                    'full_name' => $reg->full_name,
                    'unit_name' => $reg->unit_name,
                    'academic_year_name' => $reg->academic_year_name,
                    'is_boarding' => $reg->is_boarding,
                    'birth_date' => $reg->birth_date?->format('Y-m-d'),
                    'birth_date_formatted' => $reg->birth_date?->translatedFormat('d F Y'),
                    'status' => $reg->status,
                    'result_opened' => $reg->result_opened_at !== null,
                    'academic_score' => $reg->academic_score,
                    'achievement_level' => $reg->achievementLevel?->name,
                    'created_at' => $reg->created_at?->format('d M Y H:i'),
                    'interview_schedule' => $reg->latestInterviewSchedule ? [
                        'scheduled_at' => $reg->latestInterviewSchedule->scheduled_at?->format('d M Y, H:i'),
                        'location_or_link' => $reg->latestInterviewSchedule->location_or_link,
                        'notes' => $reg->latestInterviewSchedule->notes,
                    ] : null,
                    'siakad_account' => $reg->siakadAccount ? [
                        'siakad_email' => $reg->siakadAccount->siakad_email,
                        'initial_password_hint' => $reg->siakadAccount->initial_password_hint,
                        'default_password_format' => $reg->birth_date?->format('dmY'),
                        'synced_to_mdm' => $reg->siakadAccount->synced_to_mdm_at !== null,
                    ] : null,
                ];
            });

        return Inertia::render('Parent/Dashboard', [
            'registrations' => $registrations,
        ]);
    }

    public function markResultOpened(Request $request, Registration $registration): JsonResponse
    {
        abort_unless($registration->parent_user_id === $request->user()->id, 403);

        if ($registration->result_opened_at === null) {
            $registration->update(['result_opened_at' => now()]);
        }

        return response()->json([
            'result_opened' => true,
        ]);
    }
}
