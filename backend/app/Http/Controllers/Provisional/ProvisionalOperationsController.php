<?php

namespace App\Http\Controllers\Provisional;

use App\Foundation\Admin\TechnicalAccess;
use App\Http\Controllers\Controller;
use App\Http\Requests\Provisional\AppointmentReasonRequest;
use App\Http\Requests\Provisional\RecordAttendanceRequest;
use App\Http\Requests\Provisional\RescheduleAppointmentRequest;
use App\Http\Requests\Provisional\ScheduleAppointmentRequest;
use App\Models\Operations\Appointment;
use App\Models\Operations\AppointmentAttendance;
use App\Models\Operations\PractitionerProfile;
use App\Models\User;
use App\Operations\AdministrativeSessionHistoryRecorder;
use App\Operations\AppointmentAccess;
use App\Operations\AppointmentLifecycle;
use App\Operations\AppointmentScheduler;
use App\Operations\AttendanceRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Synthetic UAT endpoints. This controller is never available in shared staging. */
final class ProvisionalOperationsController extends Controller
{
    public function options(Request $request): JsonResponse
    {
        abort_unless($this->isClinicAdmin($request->user()), 403);
        $today = now()->toDateString();
        $choices = DB::table('patient_practitioner_assignments as assignment')
            ->join('uat_patient_profiles as patient', 'patient.patient_id', '=', 'assignment.patient_id')
            ->join('patient_service_enrollments as enrollment', function ($join): void {
                $join->on('enrollment.patient_id', '=', 'assignment.patient_id')
                    ->on('enrollment.service_id', '=', 'assignment.service_id');
            })
            ->join('practitioner_profiles as practitioner', 'practitioner.id', '=', 'assignment.practitioner_profile_id')
            ->join('service_catalog as service', 'service.id', '=', 'assignment.service_id')
            ->where('assignment.status', 'active')->where('enrollment.status', 'active')
            ->where('patient.demo_code', 'like', 'DEMO-UAT-%')
            ->where('practitioner.verification_status', 'verified')->where('practitioner.operational_enabled', true)
            ->where('service.is_active', true)
            ->where('service.code', 'like', 'SYN-UAT-%')
            ->where('practitioner.credential_reference', 'SYNTHETIC-UAT-ONLY')
            ->whereDate('assignment.effective_from', '<=', $today)
            ->where(fn ($query) => $query->whereNull('assignment.effective_to')->orWhereDate('assignment.effective_to', '>=', $today))
            ->whereDate('enrollment.effective_from', '<=', $today)
            ->where(fn ($query) => $query->whereNull('enrollment.effective_to')->orWhereDate('enrollment.effective_to', '>=', $today))
            ->orderBy('assignment.id')
            ->get(['assignment.id as assignment_id', 'assignment.patient_id', 'assignment.service_id',
                'assignment.practitioner_profile_id', 'service.code as service_code', 'practitioner.display_name as practitioner'])
            ->map(fn ($choice): array => [
                'assignment_id' => (int) $choice->assignment_id,
                'patient_id' => (int) $choice->patient_id,
                'patient_reference' => 'SYN-PAT-'.$choice->patient_id,
                'service_id' => (int) $choice->service_id,
                'service_code' => (string) $choice->service_code,
                'practitioner_profile_id' => (int) $choice->practitioner_profile_id,
                'practitioner' => (string) $choice->practitioner,
            ]);

        return response()->json(['data' => $choices])->header('Cache-Control', 'no-store');
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 401);
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:scheduled,cancelled,rescheduled'],
            'service_id' => ['nullable', 'integer', 'exists:service_catalog,id'],
            'practitioner_profile_id' => ['nullable', 'integer', 'exists:practitioner_profiles,id'],
            'patient_id' => ['nullable', 'integer', 'exists:uat_patient_profiles,patient_id'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);
        abort_if(isset($filters['from'], $filters['to']) && $filters['from'] > $filters['to'], 422, 'Start date must not be after end date.');
        $query = Appointment::query();
        $this->applySyntheticAppointmentScope($query);
        if (isset($filters['from'])) {
            $query->whereRaw("(starts_at AT TIME ZONE 'Asia/Jakarta')::date >= ?", [$filters['from']]);
        }
        if (isset($filters['to'])) {
            $query->whereRaw("(starts_at AT TIME ZONE 'Asia/Jakarta')::date <= ?", [$filters['to']]);
        }
        foreach (['status', 'service_id', 'practitioner_profile_id', 'patient_id'] as $filter) {
            if (isset($filters[$filter])) {
                $query->where($filter, $filters[$filter]);
            }
        }
        if (isset($filters['q'])) {
            $term = trim($filters['q']);
            $query->whereExists(function ($synthetic) use ($term): void {
                $synthetic->selectRaw('1')->from('uat_patient_profiles')
                    ->whereColumn('uat_patient_profiles.patient_id', 'appointments.patient_id')
                    ->where(fn ($patient) => $patient->where('uat_patient_profiles.demo_code', 'ilike', '%'.$term.'%')
                        ->orWhere('uat_patient_profiles.full_name', 'ilike', '%'.$term.'%'));
            });
        }
        $query->orderBy('starts_at')->limit(100);
        if ($this->isClinicAdmin($user)) {
            // Deliberately expose only a synthetic patient reference and administrative fields.
        } else {
            $profile = $this->activeProfile($user->id);
            abort_unless($profile, 403);
            $query->where('practitioner_profile_id', $profile->id)
                ->whereExists(function ($assignment) use ($profile): void {
                    $assignment->selectRaw('1')->from('patient_practitioner_assignments as scoped_assignment')
                        ->whereColumn('scoped_assignment.id', 'appointments.assignment_id')
                        ->whereColumn('scoped_assignment.patient_id', 'appointments.patient_id')
                        ->where('scoped_assignment.practitioner_profile_id', $profile->id)
                        ->where('scoped_assignment.status', 'active')
                        ->whereRaw('scoped_assignment.effective_from <= appointments.starts_at::date')
                        ->whereRaw('(scoped_assignment.effective_to IS NULL OR scoped_assignment.effective_to >= appointments.starts_at::date)');
                });
        }

        $items = $query->get()->map(fn (Appointment $appointment): array => $this->serializeAppointment($appointment));

        return response()->json(['data' => $items])->header('Cache-Control', 'no-store');
    }

    public function history(Request $request, int $appointment, AppointmentAccess $access): JsonResponse
    {
        $booking = $this->findSyntheticAppointment($appointment);
        abort_unless($this->isClinicAdmin($request->user()) || $access->mayView($request->user(), $booking), 403);
        $events = DB::table('appointment_events as event')->join('users as actor', 'actor.id', '=', 'event.actor_id')
            ->where('event.appointment_id', $booking->id)->orderBy('event.occurred_at')->orderBy('event.id')
            ->get(['event.id', 'event.event_type', 'event.previous_status', 'event.new_status', 'event.reason', 'event.occurred_at', 'actor.name as actor'])
            ->map(fn ($event): array => ['id' => (int) $event->id, 'type' => $event->event_type,
                'previous_status' => $event->previous_status, 'status' => $event->new_status,
                'reason' => $event->reason, 'occurred_at' => $event->occurred_at, 'actor' => $event->actor]);

        return response()->json(['data' => $events])->header('Cache-Control', 'no-store');
    }

    public function store(ScheduleAppointmentRequest $request, AppointmentScheduler $scheduler,
        AdministrativeSessionHistoryRecorder $history): JsonResponse
    {
        abort_unless($this->isClinicAdmin($request->user()), 403);
        $appointment = DB::transaction(function () use ($request, $scheduler, $history) {
            $appointment = $scheduler->schedule($request->validated(), (int) $request->user()->id);
            $serviceCode = (string) DB::table('service_catalog')->where('id', $appointment->service_id)->value('code');
            $profileName = (string) PractitionerProfile::query()->whereKey($appointment->practitioner_profile_id)->value('display_name');
            $history->record($appointment->patient_id, $appointment->id, $appointment->service_id,
                $appointment->practitioner_profile_id, (int) $request->user()->id, 'appointment_created', 'success', [
                    'status' => 'scheduled', 'starts_at' => $appointment->starts_at->toIso8601String(),
                    'service_code' => $serviceCode, 'practitioner_display' => $profileName,
                ]);

            return $appointment;
        });

        return response()->json(['data' => $this->serializeAppointment($appointment)], 201)
            ->header('Cache-Control', 'no-store');
    }

    public function attendance(RecordAttendanceRequest $request, int $appointment,
        AppointmentAccess $access, AttendanceRecorder $recorder,
        AdministrativeSessionHistoryRecorder $history): JsonResponse
    {
        $record = DB::transaction(function () use ($request, $appointment, $access, $recorder, $history) {
            $booking = $this->findSyntheticAppointment($appointment);
            abort_unless($this->isClinicAdmin($request->user()) || $access->mayView($request->user(), $booking), 403);
            $hadAttendance = AppointmentAttendance::query()->where('appointment_id', $booking->id)->exists();
            $data = $request->validated();
            $record = $recorder->record($booking->id, $data['status'], (int) $request->user()->id,
                $data['correction_reason'] ?? null);
            $serviceCode = (string) DB::table('service_catalog')->where('id', $booking->service_id)->value('code');
            $profileName = (string) PractitionerProfile::query()->whereKey($booking->practitioner_profile_id)->value('display_name');
            $history->record($booking->patient_id, $booking->id, $booking->service_id, $booking->practitioner_profile_id,
                (int) $request->user()->id, $hadAttendance ? 'attendance_corrected' : 'attendance_recorded', 'success', [
                    'status' => $record->status, 'service_code' => $serviceCode, 'practitioner_display' => $profileName,
                ]);

            return $record;
        });

        return response()->json(['data' => [
            'appointment_id' => $record->appointment_id, 'status' => $record->status,
            'recorded_at' => $record->recorded_at?->toIso8601String(),
        ]])->header('Cache-Control', 'no-store');
    }

    public function cancel(AppointmentReasonRequest $request, int $appointment,
        AppointmentLifecycle $lifecycle, AdministrativeSessionHistoryRecorder $history): JsonResponse
    {
        abort_unless($this->isClinicAdmin($request->user()), 403);
        $booking = DB::transaction(function () use ($request, $appointment, $lifecycle, $history) {
            $target = $this->findSyntheticAppointment($appointment);
            $cancelled = $lifecycle->cancel($target->id, (int) $request->user()->id, $request->validated('reason'));
            $history->record($cancelled->patient_id, $cancelled->id, $cancelled->service_id,
                $cancelled->practitioner_profile_id, (int) $request->user()->id, 'appointment_cancelled', 'success', [
                    'status' => 'cancelled', 'reason_code' => 'UAT_REASON_RECORDED',
                ]);

            return $cancelled;
        });

        return response()->json(['data' => $this->serializeAppointment($booking)])->header('Cache-Control', 'no-store');
    }

    public function reschedule(RescheduleAppointmentRequest $request, int $appointment,
        AppointmentLifecycle $lifecycle, AdministrativeSessionHistoryRecorder $history): JsonResponse
    {
        abort_unless($this->isClinicAdmin($request->user()), 403);
        $replacement = DB::transaction(function () use ($request, $appointment, $lifecycle, $history) {
            $target = $this->findSyntheticAppointment($appointment);
            $data = $request->validated();
            $replacement = $lifecycle->reschedule($target->id, [
                'starts_at' => $data['starts_at'],
                'duration_minutes' => $data['duration_minutes'] ?? $target->duration_minutes,
                'buffer_minutes' => $data['buffer_minutes'] ?? $target->buffer_minutes,
            ], (int) $request->user()->id, $data['reason']);
            $history->record($replacement->patient_id, $replacement->id, $replacement->service_id,
                $replacement->practitioner_profile_id, (int) $request->user()->id, 'appointment_rescheduled', 'success', [
                    'status' => 'scheduled', 'starts_at' => $replacement->starts_at->toIso8601String(),
                ]);

            return $replacement;
        });

        return response()->json(['data' => $this->serializeAppointment($replacement)], 201)
            ->header('Cache-Control', 'no-store');
    }

    private function isClinicAdmin(?User $user): bool
    {
        return $user && $user->is_active && in_array('admin_klinik', TechnicalAccess::roles($user), true)
            && TechnicalAccess::allows($user, 'patients.read');
    }

    /** Limit every operations feed to appointments wholly owned by the synthetic UAT dataset. */
    private function applySyntheticAppointmentScope($query, string $alias = 'appointments'): void
    {
        $query->whereExists(function ($scope) use ($alias): void {
            $scope->selectRaw('1')->from('uat_patient_profiles as uat_patient')
                ->join('patient_practitioner_assignments as uat_assignment', 'uat_assignment.id', '=', $alias.'.assignment_id')
                ->join('practitioner_profiles as uat_practitioner', 'uat_practitioner.id', '=', $alias.'.practitioner_profile_id')
                ->join('service_catalog as uat_service', 'uat_service.id', '=', $alias.'.service_id')
                ->whereColumn('uat_patient.patient_id', $alias.'.patient_id')
                ->whereColumn('uat_assignment.patient_id', $alias.'.patient_id')
                ->whereColumn('uat_assignment.practitioner_profile_id', $alias.'.practitioner_profile_id')
                ->whereColumn('uat_assignment.service_id', $alias.'.service_id')
                ->where('uat_patient.demo_code', 'like', 'DEMO-UAT-%')
                ->where('uat_practitioner.credential_reference', 'SYNTHETIC-UAT-ONLY')
                ->where('uat_service.code', 'like', 'SYN-UAT-%');
        });
    }

    private function findSyntheticAppointment(int $appointmentId): Appointment
    {
        $query = Appointment::query()->whereKey($appointmentId);
        $this->applySyntheticAppointmentScope($query);

        return $query->firstOrFail();
    }

    private function activeProfile(int $userId): ?PractitionerProfile
    {
        return PractitionerProfile::query()->where('user_id', $userId)->where('verification_status', 'verified')
            ->where('operational_enabled', true)->first();
    }

    /** @return array<string, mixed> */
    private function serializeAppointment(Appointment $appointment): array
    {
        return [
            'id' => $appointment->id,
            'patient_id' => $appointment->patient_id,
            'patient_reference' => 'SYN-PAT-'.$appointment->patient_id,
            'service_id' => $appointment->service_id,
            'service_code' => DB::table('service_catalog')->where('id', $appointment->service_id)->value('code'),
            'practitioner_profile_id' => $appointment->practitioner_profile_id,
            'practitioner' => PractitionerProfile::query()->whereKey($appointment->practitioner_profile_id)->value('display_name'),
            'starts_at' => $appointment->starts_at->toIso8601String(),
            'duration_minutes' => $appointment->duration_minutes,
            'status' => $appointment->status,
            'attendance' => AppointmentAttendance::query()->where('appointment_id', $appointment->id)->value('status'),
        ];
    }
}
