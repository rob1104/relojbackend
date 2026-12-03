<?php

namespace App\Services;

use App\Models\Area;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceCorrectionLog;
use App\Models\AttendanceEvent;
use App\Models\BreakRule;
use App\Models\Company;
use App\Models\Department;
use App\Models\DepartmentSchedule;
use App\Models\Device;
use App\Models\Employee;
use App\Models\EmployeeLeave;
use App\Models\EmployeeSchedule;
use App\Models\Holiday;
use App\Models\ImportBatch;
use App\Models\Position;
use App\Models\Shift;
use App\Models\Timetable;
use App\Models\User;
use App\Models\WeekLock;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoModeService
{
    public const DEMO_EMAIL = 'demo@timexis.mx';
    public const DEMO_USERNAME = 'demo';
    public const DEMO_PASSWORD = 'Demo2026!';

    public function ensureDemoAccount(): array
    {
        $company = Company::where('is_demo', true)->first();
        if (! $company) {
            $company = Company::create([
                'business_name' => 'EMPRESA DEMOSTRACIÓN TIMEXIS S.A. DE C.V.',
                'rfc' => 'DEM010101AAA',
                'imss_employer_registration' => 'Y99-12345-10-1',
                'workplace_address' => 'Av. Innovación 100, Parque Industrial Demo, Monterrey, N.L.',
                'device_identifier' => 'Simulador Biométrico BioTime Pro · Modo Demo',
                'legal_representative' => 'Lic. Roberto Demo (Representante)',
                'week_start_day' => 1,
                'notes' => 'Empresa temporal exclusiva para demostraciones del sistema TimeXis.',
                'active' => true,
                'is_demo' => true,
            ]);
        }

        $user = User::where('is_demo', true)->orWhere('email', self::DEMO_EMAIL)->first();
        if (! $user) {
            $user = User::create([
                'name' => 'Usuario Demostración',
                'username' => self::DEMO_USERNAME,
                'email' => self::DEMO_EMAIL,
                'password' => Hash::make(self::DEMO_PASSWORD),
                'role' => 'Administrador',
                'position' => 'Evaluación / Demostración',
                'department' => 'Dirección General',
                'company_id' => $company->id,
                'active' => true,
                'is_demo' => true,
                'notes' => 'Cuenta aislada de Modo Demo con datos temporales y sincronización simulada.',
            ]);
        } else {
            $user->forceFill([
                'company_id' => $company->id,
                'is_demo' => true,
                'role' => 'Administrador',
                'active' => true,
            ])->saveQuietly();
        }

        if (Employee::where('company_id', $company->id)->count() === 0 || Department::where('is_demo', true)->count() === 0) {
            $this->resetDemoData($user);
        }

        return ['company' => $company, 'user' => $user];
    }

    public function resetDemoData(User $demoUser): array
    {
        $company = Company::where('id', $demoUser->company_id)->where('is_demo', true)->first();
        if (! $company) {
            $ensured = $this->ensureDemoAccount();
            $company = $ensured['company'];
            $demoUser = $ensured['user'];
        }

        return DB::transaction(function () use ($company, $demoUser) {
            $demoEmpIds = Employee::where('company_id', $company->id)->pluck('id')->all();
            $demoBiotimeIds = Employee::where('company_id', $company->id)->pluck('biotime_id')->all();

            if (! empty($demoEmpIds)) {
                AttendanceEvent::whereIn('employee_id', $demoEmpIds)->delete();
                AttendanceCorrection::whereIn('employee_id', $demoEmpIds)->delete();
                AttendanceCorrectionLog::whereIn('employee_id', $demoEmpIds)->delete();
                EmployeeLeave::whereIn('employee_id', $demoEmpIds)->delete();
                EmployeeSchedule::whereIn('employee_id', $demoEmpIds)->delete();
            }
            if (! empty($demoBiotimeIds)) {
                AttendanceCorrection::whereIn('biotime_id', $demoBiotimeIds)->delete();
                AttendanceCorrectionLog::whereIn('biotime_id', $demoBiotimeIds)->delete();
            }

            ImportBatch::where('company_id', $company->id)->orWhere('user_id', $demoUser->id)->delete();
            WeekLock::where('company_id', $company->id)->delete();
            Employee::where('company_id', $company->id)->delete();

            // Limpiar catálogos demo aislados
            DepartmentSchedule::where('is_demo', true)->delete();
            Shift::where('is_demo', true)->delete();
            Timetable::where('is_demo', true)->delete();
            BreakRule::where('is_demo', true)->delete();
            Holiday::where('is_demo', true)->delete();
            Device::where('is_demo', true)->delete();
            Position::where('is_demo', true)->delete();
            Area::where('is_demo', true)->delete();
            Department::where('is_demo', true)->delete();

            // Sembrar catálogos ficticios exclusivos del Modo Demo
            $demoDepts = [
                ['code' => 'DEMO-D1', 'name' => 'ADMINISTRACIÓN', 'employee_count' => 3],
                ['code' => 'DEMO-D2', 'name' => 'OPERACIONES', 'employee_count' => 3],
                ['code' => 'DEMO-D3', 'name' => 'VENTAS', 'employee_count' => 2],
                ['code' => 'DEMO-D4', 'name' => 'LOGÍSTICA', 'employee_count' => 2],
            ];
            foreach ($demoDepts as $d) {
                Department::create(array_merge($d, ['is_demo' => true, 'needs_push' => false]));
            }

            $demoAreas = [
                ['code' => 'DEMO-A1', 'name' => 'OFICINA CENTRAL', 'device_count' => 1, 'employee_count' => 3],
                ['code' => 'DEMO-A2', 'name' => 'PLANTA NORTE', 'device_count' => 1, 'employee_count' => 2],
                ['code' => 'DEMO-A3', 'name' => 'PLANTA SUR', 'device_count' => 0, 'employee_count' => 1],
                ['code' => 'DEMO-A4', 'name' => 'SUCURSAL CENTRO', 'device_count' => 0, 'employee_count' => 2],
                ['code' => 'DEMO-A5', 'name' => 'ALMACÉN GENERAL', 'device_count' => 0, 'employee_count' => 2],
            ];
            foreach ($demoAreas as $a) {
                Area::create(array_merge($a, ['is_demo' => true, 'needs_push' => false]));
            }

            $demoPositions = [
                ['code' => 'DEMO-P01', 'name' => 'GERENTE ADMINISTRATIVO'],
                ['code' => 'DEMO-P02', 'name' => 'ANALISTA DE NÓMINA'],
                ['code' => 'DEMO-P03', 'name' => 'SUPERVISOR DE PLANTA'],
                ['code' => 'DEMO-P04', 'name' => 'OPERADOR TÉCNICO'],
                ['code' => 'DEMO-P05', 'name' => 'INSPECTOR DE CALIDAD'],
                ['code' => 'DEMO-P06', 'name' => 'EJECUTIVO COMERCIAL'],
                ['code' => 'DEMO-P07', 'name' => 'COORDINADOR DE VENTAS'],
                ['code' => 'DEMO-P08', 'name' => 'JEFE DE ALMACÉN'],
                ['code' => 'DEMO-P09', 'name' => 'VELADOR / DESPACHO NOCTURNO'],
                ['code' => 'DEMO-P10', 'name' => 'AUXILIAR DE RECURSOS HUMANOS'],
            ];
            foreach ($demoPositions as $p) {
                Position::create(array_merge($p, ['employee_count' => 1, 'is_demo' => true, 'needs_push' => false]));
            }

            Device::create([
                'serial_number' => 'DEMO-SN-001',
                'name' => 'Checador Entrada Principal (Demo)',
                'terminal_name' => 'DEMO-ENTRADA',
                'area' => 'OFICINA CENTRAL',
                'ip_address' => '10.0.0.101',
                'state' => 1,
                'users_count' => 10,
                'fingerprints_count' => 10,
                'faces_count' => 10,
                'is_demo' => true,
                'needs_push' => false,
            ]);
            Device::create([
                'serial_number' => 'DEMO-SN-002',
                'name' => 'Checador Planta Norte (Demo)',
                'terminal_name' => 'DEMO-PLANTA',
                'area' => 'PLANTA NORTE',
                'ip_address' => '10.0.0.102',
                'state' => 1,
                'users_count' => 6,
                'fingerprints_count' => 6,
                'faces_count' => 6,
                'is_demo' => true,
                'needs_push' => false,
            ]);

            $br60 = BreakRule::create([
                'name' => 'Comida 60m (Demo)',
                'start_time' => '13:00',
                'end_time' => '14:00',
                'duration_minutes' => 60,
                'calculation_type' => 'Auto-deduct',
                'is_demo' => true,
                'needs_push' => false,
            ]);
            $br45 = BreakRule::create([
                'name' => 'Comida 45m (Demo)',
                'start_time' => '18:00',
                'end_time' => '18:45',
                'duration_minutes' => 45,
                'calculation_type' => 'Auto-deduct',
                'is_demo' => true,
                'needs_push' => false,
            ]);
            $br30 = BreakRule::create([
                'name' => 'Descanso 30m (Demo)',
                'start_time' => '10:00',
                'end_time' => '10:30',
                'duration_minutes' => 30,
                'calculation_type' => 'Auto-deduct',
                'is_demo' => true,
                'needs_push' => false,
            ]);

            $ttDiurno = Timetable::create([
                'name' => 'Diurno 08:00-17:00 (Demo)',
                'check_in' => '08:00',
                'check_out' => '17:00',
                'work_time_minutes' => 480,
                'break_minutes' => 60,
                'break_rule_id' => $br60->id,
                'break_rule_ids' => [$br60->id],
                'break_mode' => 'fixed',
                'work_day' => 1.0,
                'is_demo' => true,
                'needs_push' => false,
            ]);
            $ttMatutino = Timetable::create([
                'name' => 'Matutino 06:00-14:30 (Demo)',
                'check_in' => '06:00',
                'check_out' => '14:30',
                'work_time_minutes' => 480,
                'break_minutes' => 30,
                'break_rule_id' => $br30->id,
                'break_rule_ids' => [$br30->id],
                'break_mode' => 'fixed',
                'work_day' => 1.0,
                'is_demo' => true,
                'needs_push' => false,
            ]);
            $ttVespertino = Timetable::create([
                'name' => 'Vespertino 14:00-22:00 (Demo)',
                'check_in' => '14:00',
                'check_out' => '22:00',
                'work_time_minutes' => 450,
                'break_minutes' => 45,
                'break_rule_id' => $br45->id,
                'break_rule_ids' => [$br45->id],
                'break_mode' => 'fixed',
                'work_day' => 1.0,
                'is_demo' => true,
                'needs_push' => false,
            ]);
            $ttNocturno = Timetable::create([
                'name' => 'Nocturno 22:00-06:00 (Demo)',
                'check_in' => '22:00',
                'check_out' => '06:00',
                'cross_day' => 1,
                'work_time_minutes' => 420,
                'break_minutes' => 35,
                'break_mode' => 'fixed',
                'work_day' => 1.0,
                'is_demo' => true,
                'needs_push' => false,
            ]);

            $shiftByName = [];
            foreach ([
                ['Turno Diurno 08:00-17:00', $ttDiurno],
                ['Turno Matutino 06:00-14:30', $ttMatutino],
                ['Turno Vespertino 14:00-22:00', $ttVespertino],
                ['Turno Nocturno 22:00-06:00', $ttNocturno],
            ] as [$sName, $tt]) {
                $shiftByName[$sName] = Shift::create([
                    'name' => "{$sName} (Demo)",
                    'timetable' => $tt->name,
                    'unit' => 'Semana',
                    'cycle' => 1,
                    'work_weekend' => true,
                    'weekly_schedule' => [
                        'sun' => null,
                        'mon' => $tt->id,
                        'tue' => $tt->id,
                        'wed' => $tt->id,
                        'thu' => $tt->id,
                        'fri' => $tt->id,
                        'sat' => $tt->id,
                    ],
                    'is_demo' => true,
                    'needs_push' => false,
                ]);
            }

            $yr = now()->year;
            foreach ([
                ['name' => 'Año Nuevo (Demo LFT)', 'start_date' => "{$yr}-01-01"],
                ['name' => 'Día del Trabajo (Demo LFT)', 'start_date' => "{$yr}-05-01"],
                ['name' => 'Día de la Independencia (Demo LFT)', 'start_date' => "{$yr}-09-16"],
                ['name' => 'Navidad (Demo LFT)', 'start_date' => "{$yr}-12-25"],
            ] as $hol) {
                Holiday::create(array_merge($hol, ['duration_days' => 1, 'is_demo' => true, 'needs_push' => false]));
            }

            $roster = $this->demoRosterDefinitions();
            $createdEmployees = [];
            $yearStart = now()->startOfYear()->format('Y-m-d');
            $yearEnd = now()->endOfYear()->format('Y-m-d');

            foreach ($roster as $item) {
                $emp = Employee::create([
                    'biotime_id' => $item['biotime_id'],
                    'payroll_num' => $item['payroll_num'],
                    'biotime_pk' => null,
                    'needs_push' => false,
                    'first_name' => $item['first_name'],
                    'last_name' => $item['last_name'],
                    'name' => trim($item['first_name'].' '.$item['last_name']),
                    'department' => $item['department'],
                    'position' => $item['position'],
                    'area' => $item['area'],
                    'company_id' => $company->id,
                    'hire_date' => $item['hire_date'],
                    'gender' => $item['gender'],
                    'ssn' => $item['ssn'],
                    'email' => $item['email'],
                    'device_privilege' => 'Empleado',
                    'app_status' => 'Habilitar',
                    'enable_att' => true,
                    'enable_overtime' => true,
                    'enable_holiday' => true,
                    'active' => true,
                ]);
                $createdEmployees[$item['biotime_id']] = $emp;

                $demoShift = $shiftByName[$item['shift_name']] ?? null;
                EmployeeSchedule::create([
                    'employee_id' => $emp->id,
                    'biotime_emp_code' => $emp->biotime_id,
                    'shift_id' => $demoShift?->id,
                    'shift_name' => $demoShift?->name ?? $item['shift_name'],
                    'timetable_name' => $item['timetable_name'],
                    'check_in' => $item['check_in'],
                    'check_out' => $item['check_out'],
                    'break_mode' => 'fixed',
                    'break_minutes' => $item['break_minutes'],
                    'break_start_time' => $item['break_start_time'],
                    'break_end_time' => $item['break_end_time'],
                    'auto_deduct_break' => false,
                    'start_date' => $yearStart,
                    'end_date' => $yearEnd,
                    'notes' => 'Horario de demostración',
                ]);
            }

            // 2 incidencias de ejemplo (Vacaciones e Incapacidad IMSS) en la semana actual
            $weekStart = now()->startOfWeek(Carbon::MONDAY);
            if (isset($createdEmployees['DEMO-110'])) {
                $emp10 = $createdEmployees['DEMO-110'];
                EmployeeLeave::create([
                    'employee_id' => $emp10->id,
                    'biotime_emp_code' => $emp10->biotime_id,
                    'leave_type' => 'vacaciones',
                    'category_name' => 'Vacaciones (Art. 76 LFT)',
                    'start_date' => $weekStart->copy()->addDays(2)->format('Y-m-d'),
                    'end_date' => $weekStart->copy()->addDays(3)->format('Y-m-d'),
                    'days_count' => 2,
                    'status' => 'Aprobada',
                    'reason' => 'Vacaciones anuales de ejemplo (Modo Demo)',
                    'created_by' => $demoUser->id,
                ]);
            }
            if (isset($createdEmployees['DEMO-102'])) {
                $emp2 = $createdEmployees['DEMO-102'];
                EmployeeLeave::create([
                    'employee_id' => $emp2->id,
                    'biotime_emp_code' => $emp2->biotime_id,
                    'leave_type' => 'incapacidad',
                    'category_name' => 'Incapacidad IMSS (Enfermedad General)',
                    'imss_folio' => 'IMSS-DEMO-9042',
                    'incapacity_type' => 'Enfermedad General',
                    'start_date' => $weekStart->copy()->addDays(4)->format('Y-m-d'),
                    'end_date' => $weekStart->copy()->addDays(4)->format('Y-m-d'),
                    'days_count' => 1,
                    'status' => 'Aprobada',
                    'reason' => 'Incapacidad médica de ejemplo (Modo Demo)',
                    'created_by' => $demoUser->id,
                ]);
            }

            return [
                'employees_count' => count($createdEmployees),
                'departments_count' => 4,
                'schedules_count' => count($createdEmployees),
                'leaves_count' => 2,
            ];
        });
    }

    public function simulateSyncTransactions(
        User $demoUser,
        string $dateFrom,
        string $dateTo,
        array $departments = [],
        string $empCode = '',
        string $notes = ''
    ): array {
        $companyId = (int) $demoUser->company_id;
        if (Employee::where('company_id', $companyId)->count() === 0) {
            $this->resetDemoData($demoUser);
        }

        $empQuery = Employee::where('company_id', $companyId)->where('active', true);
        if (! empty($departments)) {
            $empQuery->whereIn('department', $departments);
        }
        if ($empCode !== '') {
            $empQuery->where('biotime_id', $empCode);
        }
        $employees = $empQuery->orderBy('biotime_id')->get();

        $from = Carbon::parse($dateFrom)->startOfDay();
        $to = Carbon::parse($dateTo)->startOfDay();
        if ($to->diffInDays($from) > 31) {
            $to = $from->copy()->addDays(31);
        }

        $batch = ImportBatch::create([
            'user_id' => $demoUser->id,
            'company_id' => $companyId,
            'filenames' => ["Simulación BioTime Pro ({$from->format('d/m/Y')} al {$to->format('d/m/Y')})"],
            'source_type' => 'demo_sync',
            'total_rows' => 0,
            'inserted_events' => 0,
            'duplicate_events' => 0,
            'employees_touched' => 0,
            'date_from' => $from->format('Y-m-d'),
            'date_to' => $to->format('Y-m-d'),
            'notes' => $notes !== '' ? $notes : "Sincronización Demo ({$from->format('d/m/Y')} - {$to->format('d/m/Y')})",
            'is_visible' => true,
        ]);

        $inserted = 0;
        $duplicates = 0;
        $totalRows = 0;
        $touched = [];

        $leavesByEmp = EmployeeLeave::whereIn('employee_id', $employees->pluck('id')->all())
            ->get()
            ->groupBy('employee_id');

        for ($cursor = $from->copy(); $cursor->lte($to); $cursor->addDay()) {
            // Domingo descanso general
            if ($cursor->dayOfWeek === Carbon::SUNDAY) {
                continue;
            }
            $dateStr = $cursor->format('Y-m-d');
            $dayIndex = (int) $cursor->dayOfWeek; // 1=Lun .. 6=Sab

            foreach ($employees as $emp) {
                // Saltar si tiene incapacidad o vacaciones ese día
                $empLeaves = $leavesByEmp->get($emp->id, collect());
                $hasLeave = $empLeaves->contains(fn ($l) => $l->start_date->format('Y-m-d') <= $dateStr && $dateStr <= $l->end_date->format('Y-m-d'));
                if ($hasLeave) {
                    continue;
                }

                $punches = $this->generateSimulatedPunchesForDay($emp->biotime_id, $dateStr, $dayIndex);
                if (empty($punches)) {
                    continue;
                }

                foreach ($punches as [$pDate, $pTime]) {
                    $totalRows++;
                    $exists = AttendanceEvent::where('biotime_id', $emp->biotime_id)
                        ->where('event_date', $pDate)
                        ->where('event_time', $pTime)
                        ->first();

                    if ($exists) {
                        $duplicates++;
                        if (! $exists->is_visible) {
                            $exists->update(['is_visible' => true]);
                        }
                    } else {
                        AttendanceEvent::create([
                            'employee_id' => $emp->id,
                            'biotime_id' => $emp->biotime_id,
                            'import_batch_id' => $batch->id,
                            'event_date' => $pDate,
                            'event_time' => $pTime,
                            'attendance_status' => 'Entrada',
                            'data_source' => 'Simulador Demo BioTime Pro',
                            'is_visible' => true,
                        ]);
                        $inserted++;
                    }
                    $touched[$emp->biotime_id] = true;
                }
            }
        }

        $batch->update([
            'total_rows' => $totalRows,
            'inserted_events' => $inserted,
            'duplicate_events' => $duplicates,
            'employees_touched' => count($touched),
        ]);

        return [
            'message' => "Sincronización simulada (Modo Demo): {$inserted} marcas generadas para ".count($touched)." empleados ({$duplicates} duplicadas).",
            'batch' => $batch,
            'inserted' => $inserted,
            'duplicates' => $duplicates,
            'employees_touched' => count($touched),
            'demo_mode' => true,
        ];
    }

    private function generateSimulatedPunchesForDay(string $biotimeId, string $dateStr, int $dayIndex): array
    {
        $nextDate = Carbon::parse($dateStr)->addDay()->format('Y-m-d');

        // Sábado medio día o descanso para administrativos
        if ($dayIndex === Carbon::SATURDAY && in_array($biotimeId, ['DEMO-101', 'DEMO-102', 'DEMO-110'], true)) {
            return [];
        }

        return match ($biotimeId) {
            'DEMO-101' => [
                [$dateStr, '07:57'], [$dateStr, '13:02'], [$dateStr, '14:01'], [$dateStr, '17:04'],
            ],
            'DEMO-102' => $dayIndex === Carbon::TUESDAY
                ? [[$dateStr, '08:23'], [$dateStr, '13:05'], [$dateStr, '14:04'], [$dateStr, '17:02']] // Retardo +23m
                : [[$dateStr, '07:59'], [$dateStr, '13:00'], [$dateStr, '14:00'], [$dateStr, '17:03']],
            'DEMO-103' => [ // Entrada anticipada 05:48 (tolerancia Diurna para turno 06:00) + extra
                [$dateStr, '05:48'], [$dateStr, '10:00'], [$dateStr, '10:35'], [$dateStr, $dayIndex === Carbon::THURSDAY ? '16:10' : '14:35'],
            ],
            'DEMO-104' => $dayIndex === Carbon::WEDNESDAY
                ? [[$dateStr, '08:01'], [$dateStr, '13:00'], [$dateStr, '13:22'], [$dateStr, '18:30']] // Descanso < 30m + extra
                : [[$dateStr, '07:56'], [$dateStr, '13:01'], [$dateStr, '14:00'], [$dateStr, '17:15']],
            'DEMO-105' => $dayIndex === Carbon::THURSDAY
                ? [[$dateStr, '08:02'], [$dateStr, '13:05'], [$dateStr, '17:06']] // 3 marcas (falta fin comida -> probar Completar)
                : [[$dateStr, '07:58'], [$dateStr, '13:00'], [$dateStr, '14:02'], [$dateStr, '17:05']],
            'DEMO-106' => $dayIndex === Carbon::FRIDAY
                ? [[$dateStr, '08:04'], [$dateStr, '16:30']] // 2 marcas + salida anticipada
                : [[$dateStr, '08:00'], [$dateStr, '13:10'], [$dateStr, '14:08'], [$dateStr, '17:02']],
            'DEMO-107' => [ // Horas extra dobles y triples
                [$dateStr, '07:55'], [$dateStr, '13:00'], [$dateStr, '14:00'], [$dateStr, in_array($dayIndex, [1, 2, 3, 4], true) ? '20:15' : '17:30'],
            ],
            'DEMO-108' => [ // Turno Vespertino / Mixta
                [$dateStr, '13:58'], [$dateStr, '18:02'], [$dateStr, '18:45'], [$dateStr, '22:08'],
            ],
            'DEMO-109' => [ // Turno Nocturno (cruza medianoche)
                [$dateStr, '21:58'], [$nextDate, '02:00'], [$nextDate, '02:35'], [$nextDate, '06:04'],
            ],
            'DEMO-110' => [
                [$dateStr, '08:02'], [$dateStr, '13:04'], [$dateStr, '14:03'], [$dateStr, '17:01'],
            ],
            default => [
                [$dateStr, '08:00'], [$dateStr, '13:00'], [$dateStr, '14:00'], [$dateStr, '17:00'],
            ],
        };
    }

    private function demoRosterDefinitions(): array
    {
        return [
            [
                'biotime_id' => 'DEMO-101', 'payroll_num' => 'NOM-101',
                'first_name' => 'CARLOS ALBERTO', 'last_name' => 'MENDOZA RUIZ',
                'department' => 'ADMINISTRACIÓN', 'position' => 'GERENTE ADMINISTRATIVO', 'area' => 'OFICINA CENTRAL',
                'hire_date' => '2021-03-15', 'gender' => 'M', 'ssn' => '49880101011', 'email' => 'cmendoza@demo.mx',
                'shift_name' => 'Turno Diurno 08:00-17:00', 'timetable_name' => 'Diurno 08:00-17:00',
                'check_in' => '08:00', 'check_out' => '17:00', 'break_minutes' => 60, 'break_start_time' => '13:00', 'break_end_time' => '14:00',
            ],
            [
                'biotime_id' => 'DEMO-102', 'payroll_num' => 'NOM-102',
                'first_name' => 'MARIA FERNANDA', 'last_name' => 'LOPEZ CASTILLO',
                'department' => 'ADMINISTRACIÓN', 'position' => 'ANALISTA DE NÓMINA', 'area' => 'OFICINA CENTRAL',
                'hire_date' => '2022-06-01', 'gender' => 'F', 'ssn' => '49880101022', 'email' => 'mlopez@demo.mx',
                'shift_name' => 'Turno Diurno 08:00-17:00', 'timetable_name' => 'Diurno 08:00-17:00',
                'check_in' => '08:00', 'check_out' => '17:00', 'break_minutes' => 60, 'break_start_time' => '13:00', 'break_end_time' => '14:00',
            ],
            [
                'biotime_id' => 'DEMO-103', 'payroll_num' => 'NOM-103',
                'first_name' => 'JOSE LUIS', 'last_name' => 'HERNANDEZ VERA',
                'department' => 'OPERACIONES', 'position' => 'SUPERVISOR DE PLANTA', 'area' => 'PLANTA NORTE',
                'hire_date' => '2019-11-10', 'gender' => 'M', 'ssn' => '49880101033', 'email' => 'jhernandez@demo.mx',
                'shift_name' => 'Turno Matutino 06:00-14:30', 'timetable_name' => 'Matutino 06:00-14:30',
                'check_in' => '06:00', 'check_out' => '14:30', 'break_minutes' => 30, 'break_start_time' => '10:00', 'break_end_time' => '10:30',
            ],
            [
                'biotime_id' => 'DEMO-104', 'payroll_num' => 'NOM-104',
                'first_name' => 'RICARDO', 'last_name' => 'SANCHEZ ORTIZ',
                'department' => 'OPERACIONES', 'position' => 'OPERADOR TÉCNICO', 'area' => 'PLANTA NORTE',
                'hire_date' => '2023-02-20', 'gender' => 'M', 'ssn' => '49880101044', 'email' => 'rsanchez@demo.mx',
                'shift_name' => 'Turno Diurno 08:00-17:00', 'timetable_name' => 'Diurno 08:00-17:00',
                'check_in' => '08:00', 'check_out' => '17:00', 'break_minutes' => 60, 'break_start_time' => '13:00', 'break_end_time' => '14:00',
            ],
            [
                'biotime_id' => 'DEMO-105', 'payroll_num' => 'NOM-105',
                'first_name' => 'ANA PAOLA', 'last_name' => 'GARZA MORALES',
                'department' => 'OPERACIONES', 'position' => 'INSPECTOR DE CALIDAD', 'area' => 'PLANTA SUR',
                'hire_date' => '2022-09-05', 'gender' => 'F', 'ssn' => '49880101055', 'email' => 'agarza@demo.mx',
                'shift_name' => 'Turno Diurno 08:00-17:00', 'timetable_name' => 'Diurno 08:00-17:00',
                'check_in' => '08:00', 'check_out' => '17:00', 'break_minutes' => 60, 'break_start_time' => '13:00', 'break_end_time' => '14:00',
            ],
            [
                'biotime_id' => 'DEMO-106', 'payroll_num' => 'NOM-106',
                'first_name' => 'DIEGO ALEJANDRO', 'last_name' => 'TORRES SALINAS',
                'department' => 'VENTAS', 'position' => 'EJECUTIVO COMERCIAL', 'area' => 'SUCURSAL CENTRO',
                'hire_date' => '2024-01-10', 'gender' => 'M', 'ssn' => '49880101066', 'email' => 'dtorres@demo.mx',
                'shift_name' => 'Turno Diurno 08:00-17:00', 'timetable_name' => 'Diurno 08:00-17:00',
                'check_in' => '08:00', 'check_out' => '17:00', 'break_minutes' => 60, 'break_start_time' => '13:00', 'break_end_time' => '14:00',
            ],
            [
                'biotime_id' => 'DEMO-107', 'payroll_num' => 'NOM-107',
                'first_name' => 'SOFIA', 'last_name' => 'RAMIREZ DELGADO',
                'department' => 'VENTAS', 'position' => 'COORDINADOR DE VENTAS', 'area' => 'SUCURSAL CENTRO',
                'hire_date' => '2020-08-18', 'gender' => 'F', 'ssn' => '49880101077', 'email' => 'sramirez@demo.mx',
                'shift_name' => 'Turno Diurno 08:00-17:00', 'timetable_name' => 'Diurno 08:00-17:00',
                'check_in' => '08:00', 'check_out' => '17:00', 'break_minutes' => 60, 'break_start_time' => '13:00', 'break_end_time' => '14:00',
            ],
            [
                'biotime_id' => 'DEMO-108', 'payroll_num' => 'NOM-108',
                'first_name' => 'HECTOR MANUEL', 'last_name' => 'FLORES TREVINO',
                'department' => 'LOGÍSTICA', 'position' => 'JEFE DE ALMACÉN', 'area' => 'ALMACÉN GENERAL',
                'hire_date' => '2021-05-12', 'gender' => 'M', 'ssn' => '49880101088', 'email' => 'hflores@demo.mx',
                'shift_name' => 'Turno Vespertino 14:00-22:00', 'timetable_name' => 'Vespertino 14:00-22:00',
                'check_in' => '14:00', 'check_out' => '22:00', 'break_minutes' => 45, 'break_start_time' => '18:00', 'break_end_time' => '18:45',
            ],
            [
                'biotime_id' => 'DEMO-109', 'payroll_num' => 'NOM-109',
                'first_name' => 'MIGUEL ANGEL', 'last_name' => 'CRUZ VAZQUEZ',
                'department' => 'LOGÍSTICA', 'position' => 'VELADOR / DESPACHO NOCTURNO', 'area' => 'ALMACÉN GENERAL',
                'hire_date' => '2023-07-03', 'gender' => 'M', 'ssn' => '49880101099', 'email' => 'mcruz@demo.mx',
                'shift_name' => 'Turno Nocturno 22:00-06:00', 'timetable_name' => 'Nocturno 22:00-06:00',
                'check_in' => '22:00', 'check_out' => '06:00', 'break_minutes' => 35, 'break_start_time' => '02:00', 'break_end_time' => '02:35',
            ],
            [
                'biotime_id' => 'DEMO-110', 'payroll_num' => 'NOM-110',
                'first_name' => 'LAURA ELENA', 'last_name' => 'CANTU VILLARREAL',
                'department' => 'ADMINISTRACIÓN', 'position' => 'AUXILIAR DE RECURSOS HUMANOS', 'area' => 'OFICINA CENTRAL',
                'hire_date' => '2022-04-25', 'gender' => 'F', 'ssn' => '49880101100', 'email' => 'lcantu@demo.mx',
                'shift_name' => 'Turno Diurno 08:00-17:00', 'timetable_name' => 'Diurno 08:00-17:00',
                'check_in' => '08:00', 'check_out' => '17:00', 'break_minutes' => 60, 'break_start_time' => '13:00', 'break_end_time' => '14:00',
            ],
        ];
    }
}
