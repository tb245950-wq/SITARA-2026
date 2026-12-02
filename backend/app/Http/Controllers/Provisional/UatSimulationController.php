<?php

namespace App\Http\Controllers\Provisional;

use App\Foundation\Admin\TechnicalAccess;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class UatSimulationController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $this->admin($request->user());
        $appointments = DB::table('appointments as a');
        $this->applySyntheticAppointmentScope($appointments, 'a');
        $attendance = DB::table('appointment_attendance as att')->join('appointments as a', 'a.id', '=', 'att.appointment_id');
        $this->applySyntheticAppointmentScope($attendance, 'a');
        $assignments = DB::table('patient_practitioner_assignments as assignment')
            ->join('uat_patient_profiles as patient', 'patient.patient_id', '=', 'assignment.patient_id')
            ->join('practitioner_profiles as practitioner', 'practitioner.id', '=', 'assignment.practitioner_profile_id')
            ->join('service_catalog as service', 'service.id', '=', 'assignment.service_id')
            ->where('patient.demo_code', 'like', 'DEMO-UAT-%')->where('practitioner.credential_reference', 'SYNTHETIC-UAT-ONLY')
            ->where('service.code', 'like', 'SYN-UAT-%');
        $counts = [
            'synthetic_patients' => DB::table('uat_patient_profiles')->where('demo_code', 'like', 'DEMO-UAT-%')->count(),
            'pending_registrations' => DB::table('patient_registrations as registration')
                ->where('registration.status', 'PENDING_VERIFICATION')
                ->whereExists(fn ($scope) => $scope->selectRaw('1')->from('uat_registration_details as details')
                    ->whereColumn('details.registration_id', 'registration.id'))->count(),
            'appointments' => $appointments->count(),
            'attendance_recorded' => $attendance->count(),
            'active_assignments' => (clone $assignments)->where('assignment.status', 'active')->count(),
            'active_packages' => DB::table('uat_therapy_packages as package')
                ->join('uat_patient_profiles as patient', 'patient.patient_id', '=', 'package.patient_id')
                ->join('service_catalog as service', 'service.id', '=', 'package.service_id')
                ->where('package.status', 'active')->where('patient.demo_code', 'like', 'DEMO-UAT-%')
                ->where('service.code', 'like', 'SYN-UAT-%')->count(),
            'open_invoices' => DB::table('uat_invoices as invoice')
                ->join('uat_patient_profiles as patient', 'patient.patient_id', '=', 'invoice.patient_id')
                ->join('service_catalog as service', 'service.id', '=', 'invoice.service_id')
                ->whereIn('invoice.status', ['open', 'partial'])->where('patient.demo_code', 'like', 'DEMO-UAT-%')
                ->where('service.code', 'like', 'SYN-UAT-%')->count(),
            'reminder_queue' => DB::table('uat_reminder_simulations as reminder')
                ->join('appointments as appointment', 'appointment.id', '=', 'reminder.appointment_id')
                ->where('reminder.status', 'queued')->whereExists(function ($scope): void {
                    $scope->selectRaw('1')->from('uat_patient_profiles as patient')
                        ->whereColumn('patient.patient_id', 'appointment.patient_id')->where('patient.demo_code', 'like', 'DEMO-UAT-%');
                })->whereExists(function ($scope): void {
                    $scope->selectRaw('1')->from('patient_practitioner_assignments as assignment')
                        ->join('practitioner_profiles as practitioner', 'practitioner.id', '=', 'appointment.practitioner_profile_id')
                        ->join('service_catalog as service', 'service.id', '=', 'appointment.service_id')
                        ->whereColumn('assignment.id', 'appointment.assignment_id')->whereColumn('assignment.patient_id', 'appointment.patient_id')
                        ->whereColumn('assignment.practitioner_profile_id', 'appointment.practitioner_profile_id')
                        ->whereColumn('assignment.service_id', 'appointment.service_id')
                        ->where('practitioner.credential_reference', 'SYNTHETIC-UAT-ONLY')->where('service.code', 'like', 'SYN-UAT-%');
                })->count(),
            'clinical_drafts' => (function (): int {
                $drafts = DB::table('clinical_documents as document')
                    ->join('appointments as appointment', 'appointment.id', '=', 'document.appointment_id')
                    ->join('uat_patient_profiles as patient', 'patient.patient_id', '=', 'document.patient_id')
                    ->join('practitioner_profiles as practitioner', 'practitioner.id', '=', 'document.practitioner_profile_id')
                    ->join('service_catalog as service', 'service.id', '=', 'appointment.service_id')
                    ->join('template_versions as version', 'version.id', '=', 'document.template_version_id')
                    ->join('clinical_document_templates as template', 'template.id', '=', 'version.clinical_document_template_id')
                    ->where('document.status', 'draft')->where('patient.demo_code', 'like', 'DEMO-UAT-%')
                    ->where('practitioner.credential_reference', 'SYNTHETIC-UAT-ONLY')->where('service.code', 'like', 'SYN-UAT-%')
                    ->where('template.code', 'like', 'UAT-%');
                $this->applySyntheticAppointmentScope($drafts, 'appointment');

                return $drafts->count();
            })(),
        ];

        return response()->json(['data' => ['environment' => 'LOCAL SYNTHETIC UAT', 'counts' => $counts,
            'real_money' => false, 'external_messages_sent' => false, 'official_rm_issued' => false]])
            ->header('Cache-Control', 'no-store');
    }

    public function packages(Request $request): JsonResponse
    {
        $this->admin($request->user());
        $rows = DB::table('uat_therapy_packages as p')->join('uat_patient_profiles as patient', 'patient.patient_id', '=', 'p.patient_id')
            ->join('service_catalog as s', 's.id', '=', 'p.service_id')
            ->leftJoin('uat_package_ledger_events as e', 'e.package_id', '=', 'p.id')
            ->leftJoin('uat_package_catalog as c', 'c.id', '=', 'p.catalog_id')
            ->where('patient.demo_code', 'like', 'DEMO-UAT-%')->where('s.code', 'like', 'SYN-UAT-%')
            ->select('p.id', 'p.patient_id', 'p.service_id', 'p.catalog_id', 'p.package_code', 'p.sessions_allocated', 'p.status', 'p.effective_from', 'p.expires_on',
                'c.name as catalog_name',
                'patient.demo_code', 'patient.full_name', 's.code as service_code', 's.name as service_name',
                DB::raw('coalesce(sum(e.session_delta),0)::integer as remaining_sessions'))
            ->groupBy('p.id', 'p.patient_id', 'p.service_id', 'p.catalog_id', 'patient.demo_code', 'patient.full_name', 's.code', 's.name', 'c.name')
            ->orderByDesc('p.id')->paginate(20);

        $rows->getCollection()->transform(function ($row): object {
            $row->ledger = DB::table('uat_package_ledger_events')->where('package_id', $row->id)->orderByDesc('occurred_at')->limit(50)->get();
            $row->admin_events = DB::table('uat_package_admin_events')->where('entity_type', 'package')->where('entity_id', $row->id)->orderByDesc('occurred_at')->limit(20)->get();
            $reversed = $row->ledger->pluck('idempotency_key')->filter()->all();
            $row->ledger->each(function ($event) use ($reversed): void {
                $event->reversed = in_array('reverse-'.$event->id, $reversed, true);
            });
            if ($row->expires_on && $row->expires_on < now()->toDateString() && $row->status === 'active') {
                $row->status = 'expired';
            }

            return $row;
        });

        return response()->json(['data' => $rows])->header('Cache-Control', 'no-store');
    }

    public function packageCatalog(Request $request): JsonResponse
    {
        $this->admin($request->user());
        $rows = DB::table('uat_package_catalog as c')->join('service_catalog as s', 's.id', '=', 'c.service_id')
            ->where('s.code', 'like', 'SYN-UAT-%')
            ->orderBy('c.is_active', 'desc')->orderBy('s.name')->orderBy('c.name')
            ->get(['c.id', 'c.code', 'c.name', 'c.service_id', 's.name as service_name', 'c.sessions', 'c.validity_days', 'c.is_active']);

        return response()->json(['data' => $rows, 'simulation' => 'synthetic_uat_only'])->header('Cache-Control', 'no-store');
    }

    public function createPackageCatalog(Request $request): JsonResponse
    {
        $actor = $this->admin($request->user());
        $data = $request->validate(['code' => ['required', 'string', 'max:48', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]*$/', 'unique:uat_package_catalog,code'],
            'name' => ['required', 'string', 'min:2', 'max:120'], 'service_id' => ['required', 'integer', 'exists:service_catalog,id'],
            'sessions' => ['required', 'integer', 'min:1', 'max:100'], 'validity_days' => ['nullable', 'integer', 'min:1', 'max:3650']]);
        abort_unless(DB::table('service_catalog')->where('id', $data['service_id'])->where('code', 'like', 'SYN-UAT-%')->where('is_active', true)->exists(), 422,
            'Package catalog is restricted to active synthetic UAT services.');
        $id = DB::transaction(function () use ($data, $actor): int {
            $id = DB::table('uat_package_catalog')->insertGetId([...$data, 'is_active' => true, 'created_by' => $actor->id,
                'updated_by' => $actor->id, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('uat_package_admin_events')->insert(['entity_type' => 'catalog', 'entity_id' => $id,
                'event_type' => 'created', 'after_state' => json_encode($data, JSON_THROW_ON_ERROR), 'reason' => 'Synthetic UAT package catalog created.',
                'actor_id' => $actor->id, 'occurred_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

            return (int) $id;
        });

        return response()->json(['data' => DB::table('uat_package_catalog')->where('id', $id)->first(), 'simulation' => 'synthetic_uat_only'], 201);
    }

    public function updatePackageCatalog(Request $request, int $catalog): JsonResponse
    {
        $actor = $this->admin($request->user());
        $data = $request->validate(['name' => ['sometimes', 'required', 'string', 'min:2', 'max:120'],
            'sessions' => ['sometimes', 'required', 'integer', 'min:1', 'max:100'],
            'validity_days' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:3650'],
            'is_active' => ['sometimes', 'required', 'boolean'], 'reason' => ['required', 'string', 'min:5', 'max:500']]);
        $updated = DB::transaction(function () use ($catalog, $data, $actor): object {
            $before = DB::table('uat_package_catalog')->where('id', $catalog)->lockForUpdate()->firstOrFail();
            abort_unless(DB::table('service_catalog')->where('id', $before->service_id)->where('code', 'like', 'SYN-UAT-%')->exists(), 404);
            $changes = collect($data)->except('reason')->all();
            abort_if($changes === [], 422, 'At least one catalog field must change.');
            DB::table('uat_package_catalog')->where('id', $catalog)->update([...$changes, 'updated_by' => $actor->id, 'updated_at' => now()]);
            DB::table('uat_package_admin_events')->insert(['entity_type' => 'catalog', 'entity_id' => $catalog,
                'event_type' => 'updated', 'before_state' => json_encode($before, JSON_THROW_ON_ERROR), 'after_state' => json_encode($changes, JSON_THROW_ON_ERROR),
                'reason' => $data['reason'], 'actor_id' => $actor->id, 'occurred_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

            return DB::table('uat_package_catalog')->where('id', $catalog)->first();
        });

        return response()->json(['data' => $updated, 'simulation' => 'synthetic_uat_only']);
    }

    public function updatePackageExpiry(Request $request, int $package): JsonResponse
    {
        $actor = $this->admin($request->user());
        $data = $request->validate(['expires_on' => ['present', 'nullable', 'date_format:Y-m-d'], 'reason' => ['required', 'string', 'min:5', 'max:500']]);
        $updated = DB::transaction(function () use ($package, $data, $actor): object {
            $before = DB::table('uat_therapy_packages')->where('id', $package)->lockForUpdate()->firstOrFail();
            abort_unless(DB::table('uat_patient_profiles')->where('patient_id', $before->patient_id)->where('demo_code', 'like', 'DEMO-UAT-%')->exists()
                && DB::table('service_catalog')->where('id', $before->service_id)->where('code', 'like', 'SYN-UAT-%')->exists(), 404);
            abort_unless($before->status === 'active', 422, 'Only active packages can have their expiry changed.');
            abort_if($data['expires_on'] && $data['expires_on'] < $before->effective_from, 422, 'Expiry cannot precede the package start date.');
            DB::table('uat_therapy_packages')->where('id', $package)->update(['expires_on' => $data['expires_on'], 'updated_at' => now()]);
            DB::table('uat_package_admin_events')->insert(['entity_type' => 'package', 'entity_id' => $package,
                'event_type' => 'expiry_changed', 'before_state' => json_encode(['expires_on' => $before->expires_on], JSON_THROW_ON_ERROR),
                'after_state' => json_encode(['expires_on' => $data['expires_on']], JSON_THROW_ON_ERROR), 'reason' => $data['reason'],
                'actor_id' => $actor->id, 'occurred_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

            return DB::table('uat_therapy_packages')->where('id', $package)->first();
        });

        return response()->json(['data' => $updated, 'simulation' => 'synthetic_uat_only']);
    }

    public function createPackage(Request $request): JsonResponse
    {
        $actor = $this->admin($request->user());
        $data = $request->validate(['patient_id' => ['required', 'integer', 'exists:uat_patient_profiles,patient_id'],
            'service_id' => ['required', 'integer', 'exists:service_catalog,id'], 'catalog_id' => ['nullable', 'integer', 'exists:uat_package_catalog,id'],
            'sessions' => ['required_without:catalog_id', 'integer', 'min:1', 'max:100'],
            'effective_from' => ['required', 'date_format:Y-m-d'], 'expires_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:effective_from']]);
        abort_unless(DB::table('service_catalog')->where('id', $data['service_id'])->where('code', 'like', 'SYN-UAT-%')->where('is_active', true)->exists(), 422,
            'Packages are restricted to active synthetic UAT services.');
        $result = DB::transaction(function () use ($data, $actor): array {
            $catalog = isset($data['catalog_id']) ? DB::table('uat_package_catalog')->where('id', $data['catalog_id'])->where('is_active', true)->lockForUpdate()->firstOrFail() : null;
            abort_if($catalog && (int) $catalog->service_id !== (int) $data['service_id'], 422, 'Package catalog service does not match allocation service.');
            abort_unless(DB::table('uat_patient_profiles')->where('patient_id', $data['patient_id'])->where('demo_code', 'like', 'DEMO-UAT-%')->exists(), 404);
            $sessions = (int) ($catalog->sessions ?? $data['sessions']);
            $expiresOn = $data['expires_on'] ?? ($catalog?->validity_days ? Carbon::parse($data['effective_from'])->addDays($catalog->validity_days)->toDateString() : null);
            $id = (int) DB::table('uat_therapy_packages')->insertGetId([
                'patient_id' => $data['patient_id'], 'service_id' => $data['service_id'], 'catalog_id' => $catalog?->id,
                'package_code' => 'DEMO-PKG-'.Str::upper(Str::random(10)), 'sessions_allocated' => $sessions,
                'effective_from' => $data['effective_from'], 'expires_on' => $expiresOn,
                'status' => 'active', 'created_by' => $actor->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('uat_package_ledger_events')->insert([
                'package_id' => $id, 'event_type' => 'allocation', 'session_delta' => $sessions,
                'reason' => $catalog ? 'Synthetic UAT package catalog allocation: '.$catalog->code : 'Synthetic UAT custom package allocation.', 'idempotency_key' => 'allocation-'.$id,
                'actor_id' => $actor->id, 'occurred_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);

            return ['id' => $id, 'package_code' => DB::table('uat_therapy_packages')->where('id', $id)->value('package_code'),
                'catalog_id' => $catalog?->id, 'sessions_allocated' => $sessions, 'remaining_sessions' => $sessions, 'status' => 'active', 'expires_on' => $expiresOn];
        });

        return response()->json(['data' => $result, 'simulation' => 'synthetic_uat_only'], 201);
    }

    public function consumePackage(Request $request, int $package): JsonResponse
    {
        $actor = $this->admin($request->user());
        $data = $request->validate(['appointment_id' => ['required', 'integer', 'exists:appointments,id'], 'reason' => ['required', 'string', 'min:5', 'max:500']]);
        $event = DB::transaction(function () use ($package, $data, $actor): object {
            $row = DB::table('uat_therapy_packages')->where('id', $package)->lockForUpdate()->first();
            abort_unless($row && $row->status === 'active', 404);
            abort_unless(DB::table('uat_patient_profiles')->where('patient_id', $row->patient_id)->where('demo_code', 'like', 'DEMO-UAT-%')->exists()
                && DB::table('service_catalog')->where('id', $row->service_id)->where('code', 'like', 'SYN-UAT-%')->exists(), 404);
            abort_if($row->expires_on && $row->expires_on < now()->toDateString(), 422, 'Expired package cannot consume sessions.');
            $appointment = DB::table('appointments')->where('id', $data['appointment_id'])->first();
            abort_unless($appointment && (int) $appointment->patient_id === (int) $row->patient_id
                && (int) $appointment->service_id === (int) $row->service_id, 422, 'Appointment must match the package patient and service.');
            abort_unless($this->isSyntheticAppointment((int) $appointment->id), 404);
            $attendance = DB::table('appointment_attendance')->where('appointment_id', $appointment->id)->value('status');
            abort_unless(in_array($attendance, ['present', 'late'], true), 422, 'A present/late attendance record is required before session consumption.');
            $key = 'consume-appointment-'.$appointment->id;
            abort_if(DB::table('uat_package_ledger_events')->where('idempotency_key', $key)->exists(), 409, 'This appointment already consumed a package session.');
            $balance = (int) DB::table('uat_package_ledger_events')->where('package_id', $package)->sum('session_delta');
            abort_unless($balance >= 1, 422, 'Package has no remaining sessions.');
            $id = DB::table('uat_package_ledger_events')->insertGetId([
                'package_id' => $package, 'appointment_id' => $appointment->id, 'event_type' => 'consumption',
                'session_delta' => -1, 'reason' => $data['reason'], 'idempotency_key' => $key,
                'actor_id' => $actor->id, 'occurred_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);

            return DB::table('uat_package_ledger_events')->where('id', $id)->first();
        });

        return response()->json(['data' => $event, 'remaining_sessions' => (int) DB::table('uat_package_ledger_events')->where('package_id', $package)->sum('session_delta')]);
    }

    public function reversePackageEvent(Request $request, int $event): JsonResponse
    {
        $actor = $this->admin($request->user());
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $result = DB::transaction(function () use ($event, $data, $actor): array {
            $original = DB::table('uat_package_ledger_events')->where('id', $event)->lockForUpdate()->firstOrFail();
            abort_unless($original->session_delta < 0, 422, 'Only a consumption event can be reversed.');
            $package = DB::table('uat_therapy_packages')->where('id', $original->package_id)->firstOrFail();
            abort_unless(DB::table('uat_patient_profiles')->where('patient_id', $package->patient_id)->where('demo_code', 'like', 'DEMO-UAT-%')->exists()
                && DB::table('service_catalog')->where('id', $package->service_id)->where('code', 'like', 'SYN-UAT-%')->exists(), 404);
            if ($original->appointment_id !== null) {
                abort_unless($this->isSyntheticAppointment((int) $original->appointment_id), 404);
            }
            abort_if(DB::table('uat_package_ledger_events')->where('idempotency_key', 'reverse-'.$event)->exists(), 409, 'This event was already reversed.');
            DB::table('uat_package_ledger_events')->insert([
                'package_id' => $original->package_id, 'appointment_id' => $original->appointment_id,
                'event_type' => 'reversal', 'session_delta' => abs($original->session_delta),
                'reason' => $data['reason'], 'idempotency_key' => 'reverse-'.$event, 'actor_id' => $actor->id,
                'occurred_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);

            return ['package_id' => $original->package_id,
                'remaining_sessions' => (int) DB::table('uat_package_ledger_events')->where('package_id', $original->package_id)->sum('session_delta')];
        });

        return response()->json(['data' => $result]);
    }

    public function invoices(Request $request): JsonResponse
    {
        $this->admin($request->user());
        $rows = DB::table('uat_invoices as i')->join('uat_patient_profiles as p', 'p.patient_id', '=', 'i.patient_id')
            ->join('service_catalog as s', 's.id', '=', 'i.service_id')
            ->where('p.demo_code', 'like', 'DEMO-UAT-%')->where('s.code', 'like', 'SYN-UAT-%')
            ->leftJoin('uat_payment_simulations as pay', function ($join): void {
                $join->on('pay.invoice_id', '=', 'i.id')->where('pay.status', '=', 'verified');
            })
            ->select('i.id', 'i.invoice_code', 'i.total_amount_minor', 'i.currency', 'i.status', 'p.demo_code', 'p.full_name', 's.code as service_code',
                DB::raw('coalesce(sum(pay.amount_minor),0)::bigint as verified_amount_minor'))
            ->groupBy('i.id', 'p.demo_code', 'p.full_name', 's.code')->orderByDesc('i.id')->paginate(20);

        $rows->getCollection()->transform(function ($row): object {
            $row->payments = DB::table('uat_payment_simulations')->where('invoice_id', $row->id)->orderByDesc('id')->get();
            $invoiceRefunded = (int) DB::table('uat_payment_refund_simulations as refunds')
                ->join('uat_payment_simulations as payments', 'payments.id', '=', 'refunds.payment_id')
                ->where('payments.invoice_id', $row->id)->where('refunds.status', 'simulated_refunded')->sum('refunds.amount_minor');
            $row->verified_amount_minor = max(0, (int) $row->verified_amount_minor - $invoiceRefunded);
            $row->payments->each(function (object $payment): void {
                $payment->refunds = DB::table('uat_payment_refund_simulations')->where('payment_id', $payment->id)->orderByDesc('id')->get();
                $payment->refunded_amount_minor = (int) $payment->refunds->where('status', 'simulated_refunded')->sum('amount_minor');
                $payment->refundable_amount_minor = $payment->status === 'verified'
                    ? max(0, (int) $payment->amount_minor - $payment->refunded_amount_minor) : 0;
            });

            return $row;
        });

        return response()->json(['data' => $rows, 'simulation' => 'no_real_money']);
    }

    public function createInvoice(Request $request): JsonResponse
    {
        $actor = $this->admin($request->user());
        $data = $request->validate(['patient_id' => ['required', 'integer', 'exists:uat_patient_profiles,patient_id'],
            'service_id' => ['required', 'integer', 'exists:service_catalog,id'], 'amount_minor' => ['required', 'integer', 'min:1', 'max:100000000000']]);
        abort_unless(DB::table('service_catalog')->where('id', $data['service_id'])->where('code', 'like', 'SYN-UAT-%')->where('is_active', true)->exists(), 422,
            'Invoice simulation is restricted to active synthetic UAT services.');
        abort_unless(DB::table('uat_patient_profiles')->where('patient_id', $data['patient_id'])->where('demo_code', 'like', 'DEMO-UAT-%')->exists(), 404);
        $id = DB::table('uat_invoices')->insertGetId([
            'patient_id' => $data['patient_id'], 'service_id' => $data['service_id'],
            'invoice_code' => 'DEMO-INV-'.Str::upper(Str::random(10)), 'total_amount_minor' => $data['amount_minor'],
            'currency' => 'IDR', 'status' => 'open', 'created_by' => $actor->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return response()->json(['data' => DB::table('uat_invoices')->where('id', $id)->first(), 'simulation' => 'no_real_money'], 201);
    }

    public function recordPayment(Request $request, int $invoice): JsonResponse
    {
        $actor = $this->admin($request->user());
        $data = $request->validate(['amount_minor' => ['required', 'integer', 'min:1', 'max:100000000000'],
            'method_code' => ['required', 'in:synthetic_cash,synthetic_transfer,synthetic_card']]);
        $payment = DB::transaction(function () use ($invoice, $data, $actor): object {
            $bill = DB::table('uat_invoices')->where('id', $invoice)->lockForUpdate()->firstOrFail();
            abort_unless($this->hasSyntheticInvoiceReferences($bill), 404);
            $reserved = (int) DB::table('uat_payment_simulations')->where('invoice_id', $invoice)
                ->whereIn('status', ['pending_verification', 'verified'])->sum('amount_minor');
            $refunded = (int) DB::table('uat_payment_refund_simulations as refunds')
                ->join('uat_payment_simulations as payments', 'payments.id', '=', 'refunds.payment_id')
                ->where('payments.invoice_id', $invoice)->where('refunds.status', 'simulated_refunded')->sum('refunds.amount_minor');
            $reserved = max(0, $reserved - $refunded);
            abort_unless($reserved + $data['amount_minor'] <= (int) $bill->total_amount_minor, 422, 'Simulated payment exceeds invoice remainder.');
            $id = DB::table('uat_payment_simulations')->insertGetId([
                'invoice_id' => $invoice, 'amount_minor' => $data['amount_minor'], 'method_code' => $data['method_code'],
                'status' => 'pending_verification', 'simulation_reference' => 'SIM-PAY-'.Str::upper(Str::random(10)),
                'entered_by' => $actor->id, 'created_at' => now(), 'updated_at' => now(),
            ]);

            return DB::table('uat_payment_simulations')->where('id', $id)->first();
        });

        return response()->json(['data' => $payment, 'simulation' => 'no_real_money'], 201);
    }

    public function verifyPayment(Request $request, int $payment): JsonResponse
    {
        $actor = $this->admin($request->user());
        $data = $request->validate(['decision' => ['required', 'in:verify,reject,reverse'], 'reason' => ['required', 'string', 'min:5', 'max:500']]);
        $row = DB::transaction(function () use ($payment, $data, $actor): object {
            $record = DB::table('uat_payment_simulations')->where('id', $payment)->lockForUpdate()->firstOrFail();
            $bill = DB::table('uat_invoices')->where('id', $record->invoice_id)->lockForUpdate()->firstOrFail();
            abort_unless($this->hasSyntheticInvoiceReferences($bill), 404);
            $next = match ($data['decision']) {
                'verify' => 'verified', 'reject' => 'rejected', 'reverse' => 'reversed',
            };
            $allowed = $record->status === 'pending_verification' && in_array($next, ['verified', 'rejected'], true)
                || $record->status === 'verified' && $next === 'reversed';
            abort_unless($allowed, 409, 'Invalid simulated payment transition.');
            if ($next === 'reversed') {
                abort_if(DB::table('uat_payment_refund_simulations')->where('payment_id', $payment)->exists(), 409,
                    'A payment with simulated refunds cannot be fully reversed; reverse only before recording a refund.');
            }
            DB::table('uat_payment_simulations')->where('id', $payment)->update([
                'status' => $next, 'verified_by' => $actor->id, 'verified_at' => now(), 'decision_reason' => $data['reason'], 'updated_at' => now(),
            ]);
            $billId = $record->invoice_id;
            $verified = (int) DB::table('uat_payment_simulations')->where('invoice_id', $billId)->where('status', 'verified')->sum('amount_minor');
            $refunded = (int) DB::table('uat_payment_refund_simulations as refunds')
                ->join('uat_payment_simulations as payments', 'payments.id', '=', 'refunds.payment_id')
                ->where('payments.invoice_id', $billId)->where('refunds.status', 'simulated_refunded')->sum('refunds.amount_minor');
            $bill = DB::table('uat_invoices')->where('id', $billId)->first();
            $netVerified = max(0, $verified - $refunded);
            $invoiceStatus = $netVerified === 0 ? 'open' : ($netVerified >= (int) $bill->total_amount_minor ? 'paid_simulated' : 'partial');
            DB::table('uat_invoices')->where('id', $billId)->update(['status' => $invoiceStatus, 'updated_at' => now()]);

            return DB::table('uat_payment_simulations')->where('id', $payment)->first();
        });

        return response()->json(['data' => $row, 'simulation' => 'no_real_money']);
    }

    public function refundPayment(Request $request, int $payment): JsonResponse
    {
        $actor = $this->admin($request->user());
        $data = $request->validate([
            'amount_minor' => ['required', 'integer', 'min:1', 'max:100000000000'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'idempotency_key' => ['required', 'uuid'],
        ]);

        $refund = DB::transaction(function () use ($payment, $data, $actor): object {
            $existing = DB::table('uat_payment_refund_simulations')->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                abort_unless((int) $existing->payment_id === $payment
                    && (int) $existing->amount_minor === $data['amount_minor']
                    && $existing->reason === $data['reason'], 409, 'Refund idempotency key was already used for a different request.');

                $linkedPayment = DB::table('uat_payment_simulations')->where('id', $payment)->firstOrFail();
                $linkedInvoice = DB::table('uat_invoices')->where('id', $linkedPayment->invoice_id)->firstOrFail();
                abort_unless($this->hasSyntheticInvoiceReferences($linkedInvoice), 404);

                return $existing;
            }

            $record = DB::table('uat_payment_simulations')->where('id', $payment)->lockForUpdate()->firstOrFail();
            $bill = DB::table('uat_invoices')->where('id', $record->invoice_id)->lockForUpdate()->firstOrFail();
            abort_unless($this->hasSyntheticInvoiceReferences($bill), 404);
            $existing = DB::table('uat_payment_refund_simulations')->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                abort_unless((int) $existing->payment_id === $payment
                    && (int) $existing->amount_minor === $data['amount_minor']
                    && $existing->reason === $data['reason'], 409, 'Refund idempotency key was already used for a different request.');

                return $existing;
            }
            abort_unless($record->status === 'verified', 409, 'Only a verified synthetic payment can be refunded.');
            $refunded = (int) DB::table('uat_payment_refund_simulations')->where('payment_id', $payment)
                ->where('status', 'simulated_refunded')->sum('amount_minor');
            abort_unless($refunded + $data['amount_minor'] <= (int) $record->amount_minor, 422,
                'Simulated refund exceeds the remaining refundable amount.');

            $inserted = DB::table('uat_payment_refund_simulations')->insertOrIgnore([
                'payment_id' => $payment, 'amount_minor' => $data['amount_minor'],
                'simulation_reference' => 'SIM-REF-'.Str::upper(Str::random(10)),
                'idempotency_key' => $data['idempotency_key'], 'reason' => $data['reason'],
                'status' => 'simulated_refunded', 'created_by' => $actor->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($inserted === 0) {
                $duplicate = DB::table('uat_payment_refund_simulations')->where('idempotency_key', $data['idempotency_key'])->firstOrFail();
                abort_unless((int) $duplicate->payment_id === $payment
                    && (int) $duplicate->amount_minor === $data['amount_minor']
                    && $duplicate->reason === $data['reason'], 409, 'Refund idempotency key was already used for a different request.');

                return $duplicate;
            }
            $refundRow = DB::table('uat_payment_refund_simulations')->where('idempotency_key', $data['idempotency_key'])->firstOrFail();
            $verified = (int) DB::table('uat_payment_simulations')->where('invoice_id', $record->invoice_id)->where('status', 'verified')->sum('amount_minor');
            $allRefunds = (int) DB::table('uat_payment_refund_simulations as refunds')
                ->join('uat_payment_simulations as payments', 'payments.id', '=', 'refunds.payment_id')
                ->where('payments.invoice_id', $record->invoice_id)->where('refunds.status', 'simulated_refunded')->sum('refunds.amount_minor');
            $invoice = DB::table('uat_invoices')->where('id', $record->invoice_id)->first();
            $net = max(0, $verified - $allRefunds);
            DB::table('uat_invoices')->where('id', $record->invoice_id)->update([
                'status' => $net === 0 ? 'open' : ($net >= (int) $invoice->total_amount_minor ? 'paid_simulated' : 'partial'),
                'updated_at' => now(),
            ]);

            return $refundRow;
        });

        return response()->json(['data' => $refund, 'simulation' => 'no_real_money', 'append_only' => true]);
    }

    public function paymentReconciliation(Request $request): JsonResponse
    {
        $this->admin($request->user());
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'service_id' => ['nullable', 'integer', 'exists:service_catalog,id'],
        ]);
        abort_if(isset($filters['from'], $filters['to']) && $filters['from'] > $filters['to'], 422,
            'Start date must not be after end date.');

        $payments = DB::table('uat_payment_simulations')->select('invoice_id')
            ->selectRaw("sum(case when status = 'verified' then amount_minor else 0 end)::bigint as verified_amount_minor")
            ->selectRaw("sum(case when status = 'pending_verification' then amount_minor else 0 end)::bigint as pending_amount_minor")
            ->selectRaw("sum(case when status = 'reversed' then amount_minor else 0 end)::bigint as reversed_amount_minor")
            ->selectRaw("sum(case when status = 'rejected' then amount_minor else 0 end)::bigint as rejected_amount_minor")
            ->groupBy('invoice_id');
        $refunds = DB::table('uat_payment_refund_simulations as refunds')
            ->join('uat_payment_simulations as payments', 'payments.id', '=', 'refunds.payment_id')
            ->where('refunds.status', 'simulated_refunded')->select('payments.invoice_id')
            ->selectRaw('sum(refunds.amount_minor)::bigint as refunded_amount_minor')->groupBy('payments.invoice_id');
        $query = DB::table('uat_invoices as i')
            ->join('uat_patient_profiles as patient', 'patient.patient_id', '=', 'i.patient_id')
            ->join('service_catalog as service', 'service.id', '=', 'i.service_id')
            ->leftJoinSub($payments, 'payment_totals', 'payment_totals.invoice_id', '=', 'i.id')
            ->leftJoinSub($refunds, 'refund_totals', 'refund_totals.invoice_id', '=', 'i.id')
            ->where('patient.demo_code', 'like', 'DEMO-UAT-%')
            ->where('service.code', 'like', 'SYN-UAT-%')
            ->when(isset($filters['from']), fn ($q) => $q->whereDate('i.created_at', '>=', $filters['from']))
            ->when(isset($filters['to']), fn ($q) => $q->whereDate('i.created_at', '<=', $filters['to']))
            ->when(isset($filters['service_id']), fn ($q) => $q->where('i.service_id', $filters['service_id']))
            ->select('i.id', 'i.invoice_code', 'i.total_amount_minor', 'i.currency', 'i.status', 'patient.demo_code')
            ->selectRaw('coalesce(payment_totals.verified_amount_minor, 0)::bigint as verified_amount_minor')
            ->selectRaw('coalesce(refund_totals.refunded_amount_minor, 0)::bigint as refunded_amount_minor')
            ->selectRaw('coalesce(payment_totals.pending_amount_minor, 0)::bigint as pending_amount_minor')
            ->selectRaw('coalesce(payment_totals.reversed_amount_minor, 0)::bigint as reversed_amount_minor')
            ->selectRaw('coalesce(payment_totals.rejected_amount_minor, 0)::bigint as rejected_amount_minor')
            ->orderByDesc('i.id');
        $invoices = $query->get()->map(function (object $row): object {
            $row->verified_amount_minor = max(0, (int) $row->verified_amount_minor - (int) $row->refunded_amount_minor);
            $row->unpaid_amount_minor = max(0, (int) $row->total_amount_minor - (int) $row->verified_amount_minor);
            $row->reconciliation_status = match (true) {
                (int) $row->verified_amount_minor > (int) $row->total_amount_minor => 'overpaid',
                (int) $row->verified_amount_minor === (int) $row->total_amount_minor => 'reconciled',
                (int) $row->verified_amount_minor > 0 => 'partial',
                (int) $row->pending_amount_minor > 0 => 'pending_verification',
                default => 'unpaid',
            };

            return $row;
        })->values();

        $amount = fn (string $field): int => (int) $invoices->sum($field);

        return response()->json(['data' => [
            'period' => ['from' => $filters['from'] ?? null, 'to' => $filters['to'] ?? null],
            'summary' => [
                'invoice_count' => $invoices->count(), 'billed_amount_minor' => $amount('total_amount_minor'),
                'verified_amount_minor' => $amount('verified_amount_minor'), 'pending_amount_minor' => $amount('pending_amount_minor'),
                'refunded_amount_minor' => $amount('refunded_amount_minor'),
                'reversed_amount_minor' => $amount('reversed_amount_minor'), 'rejected_amount_minor' => $amount('rejected_amount_minor'),
                'unpaid_amount_minor' => $amount('unpaid_amount_minor'),
            ],
            'invoices' => $invoices,
        ], 'simulation' => 'synthetic_uat_only', 'no_real_money' => true])->header('Cache-Control', 'no-store');
    }

    public function reminders(Request $request): JsonResponse
    {
        $this->admin($request->user());
        $rows = DB::table('uat_reminder_simulations as r')->join('appointments as a', 'a.id', '=', 'r.appointment_id')
            ->join('uat_patient_profiles as p', 'p.patient_id', '=', 'a.patient_id')
            ->join('users as creator', 'creator.id', '=', 'r.created_by')
            ->leftJoin('users as simulator', 'simulator.id', '=', 'r.simulated_by')
            ->where('p.demo_code', 'like', 'DEMO-UAT-%')
            ->whereExists(function ($scope): void {
                $scope->selectRaw('1')->from('patient_practitioner_assignments as assignment')
                    ->join('practitioner_profiles as practitioner', 'practitioner.id', '=', 'a.practitioner_profile_id')
                    ->join('service_catalog as service', 'service.id', '=', 'a.service_id')
                    ->whereColumn('assignment.id', 'a.assignment_id')->whereColumn('assignment.patient_id', 'a.patient_id')
                    ->whereColumn('assignment.practitioner_profile_id', 'a.practitioner_profile_id')->whereColumn('assignment.service_id', 'a.service_id')
                    ->where('practitioner.credential_reference', 'SYNTHETIC-UAT-ONLY')->where('service.code', 'like', 'SYN-UAT-%');
            })
            ->select('r.*', 'p.demo_code', 'a.starts_at', 'creator.name as created_by_name', 'simulator.name as simulated_by_name')
            ->orderByDesc('r.id')->paginate(20);

        return response()->json(['data' => $rows, 'external_provider' => false]);
    }

    public function reminderTemplates(Request $request): JsonResponse
    {
        $this->admin($request->user());
        $rows = DB::table('uat_reminder_templates as templates')
            ->leftJoin('users as creator', 'creator.id', '=', 'templates.created_by')
            ->leftJoin('users as editor', 'editor.id', '=', 'templates.updated_by')
            ->whereRaw("left(templates.code, 4) = 'UAT_'")
            ->orderBy('templates.name')->get([
                'templates.id', 'templates.code', 'templates.name', 'templates.body', 'templates.is_active',
                'templates.created_at', 'templates.updated_at', 'creator.name as created_by_name', 'editor.name as updated_by_name',
            ])->map(function (object $row): object {
                $row->is_active = (bool) $row->is_active;

                return $row;
            });

        return response()->json(['data' => $rows, 'allowed_variables' => $this->reminderTemplateVariables(),
            'external_provider' => false, 'synthetic_only' => true])->header('Cache-Control', 'no-store');
    }

    public function createReminderTemplate(Request $request): JsonResponse
    {
        $actor = $this->admin($request->user());
        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/^UAT_[A-Z0-9_]{3,40}$/', 'unique:uat_reminder_templates,code'],
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'body' => ['required', 'string', 'min:20', 'max:1000'],
        ]);
        $this->validateReminderTemplateBody($data['body']);
        $id = DB::transaction(function () use ($data, $actor): int {
            $id = DB::table('uat_reminder_templates')->insertGetId([
                'code' => $data['code'], 'name' => trim($data['name']), 'body' => trim($data['body']), 'is_active' => true,
                'created_by' => $actor->id, 'updated_by' => $actor->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->auditReminderTemplate($actor->id, 'uat.reminder.template.created', (int) $id, [
                'code' => $data['code'], 'name' => trim($data['name']), 'is_active' => true,
            ]);

            return (int) $id;
        });

        return response()->json(['data' => DB::table('uat_reminder_templates')->where('id', $id)->first(),
            'synthetic_only' => true, 'external_provider' => false], 201)->header('Cache-Control', 'no-store');
    }

    public function updateReminderTemplate(Request $request, int $template): JsonResponse
    {
        $actor = $this->admin($request->user());
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'min:3', 'max:120'],
            'body' => ['sometimes', 'required', 'string', 'min:20', 'max:1000'],
            'is_active' => ['sometimes', 'required', 'boolean'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);
        abort_if(count(array_intersect(array_keys($data), ['name', 'body', 'is_active'])) === 0, 422,
            'At least one template field must be changed.');
        if (isset($data['body'])) {
            $this->validateReminderTemplateBody($data['body']);
        }
        $updated = DB::transaction(function () use ($template, $data, $actor): object {
            $row = DB::table('uat_reminder_templates')->where('id', $template)->whereRaw("left(code, 4) = 'UAT_'")
                ->lockForUpdate()->first();
            abort_unless($row, 404);
            $changes = array_intersect_key($data, array_flip(['name', 'body', 'is_active']));
            if (isset($changes['name'])) {
                $changes['name'] = trim($changes['name']);
            }
            if (isset($changes['body'])) {
                $changes['body'] = trim($changes['body']);
            }
            $changes = ['updated_by' => $actor->id, 'updated_at' => now(), ...$changes];
            DB::table('uat_reminder_templates')->where('id', $template)->update($changes);
            $this->auditReminderTemplate($actor->id, 'uat.reminder.template.updated', $template, [
                'fields_changed' => array_values(array_intersect(array_keys($data), ['name', 'body', 'is_active'])),
                'reason' => trim($data['reason']), 'before' => ['name' => $row->name, 'body' => $row->body, 'is_active' => (bool) $row->is_active],
                'after' => ['name' => $changes['name'] ?? $row->name, 'body' => $changes['body'] ?? $row->body,
                    'is_active' => isset($changes['is_active']) ? (bool) $changes['is_active'] : (bool) $row->is_active],
            ]);

            return DB::table('uat_reminder_templates')->where('id', $template)->first();
        });

        return response()->json(['data' => [...(array) $updated, 'is_active' => (bool) $updated->is_active],
            'synthetic_only' => true, 'external_provider' => false])->header('Cache-Control', 'no-store');
    }

    public function queueReminder(Request $request): JsonResponse
    {
        $actor = $this->admin($request->user());
        $data = $request->validate([
            'appointment_id' => ['required', 'integer', 'exists:appointments,id'],
            'template_id' => ['nullable', 'integer', 'exists:uat_reminder_templates,id'],
        ]);
        $appointment = DB::table('appointments')->where('id', $data['appointment_id'])->first();
        abort_unless($appointment && DB::table('uat_patient_profiles')->where('patient_id', $appointment->patient_id)->where('demo_code', 'like', 'DEMO-UAT-%')->exists()
            && $this->isSyntheticAppointment((int) $appointment->id), 404);
        $guardian = DB::table('uat_patient_guardians')->where('patient_id', $appointment->patient_id)->where('is_primary', true)->first();
        abort_unless($guardian, 422, 'Synthetic primary guardian contact is required.');
        abort_unless($guardian->reminder_consent === 'synthetic_opt_in', 422, 'Synthetic reminder consent must be explicitly opted in; opt-out is respected.');
        $templateQuery = DB::table('uat_reminder_templates')->whereRaw("left(code, 4) = 'UAT_'")->where('is_active', true);
        if (isset($data['template_id'])) {
            $templateQuery->where('id', $data['template_id']);
        } else {
            $templateQuery->orderByRaw("CASE WHEN code = 'UAT_APPOINTMENT_REMINDER' THEN 0 ELSE 1 END")->orderBy('id');
        }
        $template = $templateQuery->first();
        abort_unless($template, 422, 'Pilih template pengingat UAT yang aktif.');
        $patient = DB::table('uat_patient_profiles')->where('patient_id', $appointment->patient_id)->first();
        $service = DB::table('service_catalog')->where('id', $appointment->service_id)->first();
        abort_unless($patient && $service && str_starts_with($service->code, 'SYN-UAT-'), 404);
        $startsAt = Carbon::parse($appointment->starts_at)->timezone('Asia/Jakarta');
        $preview = strtr($template->body, [
            '{{guardian_name}}' => $guardian->full_name,
            '{{patient_name}}' => $patient->full_name,
            '{{appointment_date}}' => $startsAt->translatedFormat('d F Y'),
            '{{appointment_time}}' => $startsAt->format('H:i'),
            '{{service_name}}' => $service->name,
            '{{service_code}}' => $service->code,
        ]);
        $id = DB::table('uat_reminder_simulations')->insertGetId([
            'appointment_id' => $appointment->id, 'template_id' => $template->id,
            'recipient_label' => $guardian->full_name, 'recipient_phone' => $guardian->contact_phone,
            'consent_state' => $guardian->reminder_consent, 'template_code' => $template->code,
            'message_preview' => $preview,
            'status' => 'queued', 'created_by' => $actor->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return response()->json(['data' => DB::table('uat_reminder_simulations')->where('id', $id)->first(), 'external_provider' => false], 201);
    }

    /** @return list<string> */
    private function reminderTemplateVariables(): array
    {
        return ['guardian_name', 'patient_name', 'appointment_date', 'appointment_time', 'service_name', 'service_code'];
    }

    private function auditReminderTemplate(int $actorId, string $action, int $templateId, array $changes): void
    {
        DB::table('administrative_audit_events')->insert([
            'actor_id' => $actorId, 'action' => $action, 'entity' => 'reminder_template', 'entity_id' => $templateId,
            'changes' => json_encode($changes, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'created_at' => now(),
        ]);
    }

    private function validateReminderTemplateBody(string $body): void
    {
        preg_match_all('/{{\s*([^{}]+?)\s*}}/', $body, $matches);
        $unknown = array_values(array_diff(array_unique(array_map('trim', $matches[1] ?? [])), $this->reminderTemplateVariables()));
        if ($unknown !== [] || str_contains(preg_replace('/{{\s*[^{}]+?\s*}}/', '', $body) ?? $body, '{{')) {
            throw ValidationException::withMessages([
                'body' => 'Template hanya boleh memakai variabel: '.implode(', ', $this->reminderTemplateVariables()).'.',
            ]);
        }
    }

    public function simulateReminder(Request $request, int $reminder): JsonResponse
    {
        $actor = $this->admin($request->user());
        $data = $request->validate(['result' => ['required', 'in:delivered,failed']]);
        $row = DB::transaction(function () use ($reminder, $data, $actor): object {
            $queued = DB::table('uat_reminder_simulations')->where('id', $reminder)->lockForUpdate()->first();
            abort_unless($queued && $queued->status === 'queued', 404);
            abort_unless($this->isSyntheticAppointment((int) $queued->appointment_id), 404);
            $patientId = DB::table('appointments')->where('id', $queued->appointment_id)->value('patient_id');
            // Serialize consent changes against simulated delivery so this check cannot use a stale opt-in.
            $guardian = DB::table('uat_patient_guardians')->where('patient_id', $patientId)->where('is_primary', true)
                ->lockForUpdate()->first();
            abort_unless($guardian && $guardian->reminder_consent === 'synthetic_opt_in', 409,
                'Reminder simulation is blocked because current synthetic consent is not opted in.');
            DB::table('uat_reminder_simulations')->where('id', $reminder)->update([
                'consent_state' => $guardian->reminder_consent, 'status' => 'simulated_'.$data['result'],
                'simulation_result' => $data['result'], 'simulated_at' => now(), 'simulated_by' => $actor->id, 'updated_at' => now(),
            ]);

            return DB::table('uat_reminder_simulations')->where('id', $reminder)->first();
        });

        return response()->json(['data' => $row, 'external_provider' => false]);
    }

    public function report(Request $request): JsonResponse
    {
        $this->admin($request->user());
        $period = $this->validatedReportPeriod($request);
        $from = $period['from'];
        $to = $period['to'];
        abort_if($from->gt($to), 422, 'Start date must not be after end date.');
        $appointments = DB::table('appointments as a')->whereBetween('a.starts_at', [$from, $to]);
        $this->applySyntheticAppointmentScope($appointments, 'a');
        $data = [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'appointments_total' => (clone $appointments)->count(),
            'appointments_by_status' => (clone $appointments)->select('a.status', DB::raw('count(*) as total'))->groupBy('a.status')->get(),
            'attendance_by_status' => $this->syntheticAttendanceReport($from, $to),
            'service_utilization' => $this->syntheticServiceUtilizationReport($from, $to),
            'package_balances' => DB::table('uat_therapy_packages as p')->join('uat_package_ledger_events as e', 'e.package_id', '=', 'p.id')
                ->join('uat_patient_profiles as patient', 'patient.patient_id', '=', 'p.patient_id')
                ->join('service_catalog as service', 'service.id', '=', 'p.service_id')
                ->where('patient.demo_code', 'like', 'DEMO-UAT-%')->where('service.code', 'like', 'SYN-UAT-%')
                ->select('p.package_code', DB::raw('sum(e.session_delta)::integer as balance'))->groupBy('p.package_code')->get(),
            'package_movements_in_period' => DB::table('uat_therapy_packages as p')->join('uat_package_ledger_events as e', 'e.package_id', '=', 'p.id')
                ->join('uat_patient_profiles as patient', 'patient.patient_id', '=', 'p.patient_id')
                ->join('service_catalog as service', 'service.id', '=', 'p.service_id')
                ->where('patient.demo_code', 'like', 'DEMO-UAT-%')->where('service.code', 'like', 'SYN-UAT-%')
                ->whereBetween('e.occurred_at', [$from, $to])->select('e.event_type', DB::raw('count(*) as events'),
                    DB::raw('sum(e.session_delta)::integer as session_delta'))->groupBy('e.event_type')->get(),
            'simulated_payment_total_minor' => (int) DB::table('uat_payment_simulations as payment')
                ->join('uat_invoices as invoice', 'invoice.id', '=', 'payment.invoice_id')
                ->join('uat_patient_profiles as patient', 'patient.patient_id', '=', 'invoice.patient_id')
                ->join('service_catalog as service', 'service.id', '=', 'invoice.service_id')
                ->where('payment.status', 'verified')->where('patient.demo_code', 'like', 'DEMO-UAT-%')
                ->where('service.code', 'like', 'SYN-UAT-%')->whereBetween('payment.verified_at', [$from, $to])->sum('payment.amount_minor'),
            'synthetic_only' => true,
        ];

        return response()->json(['data' => $data])->header('Cache-Control', 'no-store');
    }

    public function export(Request $request): StreamedResponse
    {
        $this->admin($request->user());
        $period = $this->validatedReportPeriod($request);
        abort_if($period['from']->gt($period['to']), 422, 'Start date must not be after end date.');
        $rows = DB::table('appointments as a')->join('uat_patient_profiles as p', 'p.patient_id', '=', 'a.patient_id')
            ->join('service_catalog as s', 's.id', '=', 'a.service_id')->leftJoin('appointment_attendance as att', 'att.appointment_id', '=', 'a.id')
            ->where('p.demo_code', 'like', 'DEMO-UAT-%')->whereBetween('a.starts_at', [$period['from'], $period['to']])->orderBy('a.starts_at');
        $this->applySyntheticAppointmentScope($rows, 'a');
        $rows = $rows->orderBy('a.starts_at')
            ->get(['p.demo_code', 's.code as service_code', 'a.starts_at', 'a.status as appointment_status', 'att.status as attendance_status']);

        return response()->streamDownload(function () use ($rows): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['demo_patient_code', 'service_code', 'starts_at', 'appointment_status', 'attendance_status']);
            foreach ($rows as $row) {
                fputcsv($stream, (array) $row);
            }
            fclose($stream);
        }, 'sitara-uat-synthetic-report.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    /** @return array{from: Carbon, to: Carbon} */
    private function validatedReportPeriod(Request $request): array
    {
        $data = $request->validate([
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d'],
        ]);
        $from = isset($data['from']) ? Carbon::createFromFormat('Y-m-d', $data['from'])->startOfDay() : now()->startOfMonth();
        $to = isset($data['to']) ? Carbon::createFromFormat('Y-m-d', $data['to'])->endOfDay() : now()->endOfMonth();

        return ['from' => $from, 'to' => $to];
    }

    private function admin(?User $user): User
    {
        abort_unless($user && $user->is_active && in_array('admin_klinik', TechnicalAccess::roles($user), true)
            && TechnicalAccess::allows($user, 'patients.read'), 403);

        return $user;
    }

    private function isSyntheticAppointment(int $appointmentId): bool
    {
        $query = DB::table('appointments as a')->where('a.id', $appointmentId);
        $this->applySyntheticAppointmentScope($query, 'a');

        return $query->exists();
    }

    private function hasSyntheticInvoiceReferences(object $invoice): bool
    {
        return DB::table('uat_patient_profiles')->where('patient_id', $invoice->patient_id)->where('demo_code', 'like', 'DEMO-UAT-%')->exists()
            && DB::table('service_catalog')->where('id', $invoice->service_id)->where('code', 'like', 'SYN-UAT-%')->exists();
    }

    private function applySyntheticAppointmentScope($query, string $alias): void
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

    private function syntheticAttendanceReport(Carbon $from, Carbon $to): object
    {
        $query = DB::table('appointment_attendance as att')->join('appointments as a', 'a.id', '=', 'att.appointment_id')
            ->whereBetween('a.starts_at', [$from, $to]);
        $this->applySyntheticAppointmentScope($query, 'a');

        return $query->select('att.status', DB::raw('count(*) as total'))->groupBy('att.status')->get();
    }

    private function syntheticServiceUtilizationReport(Carbon $from, Carbon $to): object
    {
        $query = DB::table('appointments as a')->join('service_catalog as s', 's.id', '=', 'a.service_id')
            ->whereBetween('a.starts_at', [$from, $to]);
        $this->applySyntheticAppointmentScope($query, 'a');

        return $query->select('s.code', 's.name', DB::raw('count(*) as appointments'))->groupBy('s.code', 's.name')->get();
    }
}
