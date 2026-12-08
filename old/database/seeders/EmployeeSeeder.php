<?php
namespace Database\Seeders;

use App\Models\{Company, Department, Designation, Employee, Location, Shift, User};
use Database\Seeders\Concerns\ReadsCsv;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Imports the staff roster (database/seeders/data/emp.csv).
 *
 * Each row produces a User (login) + an Employee record:
 *   users.email      = the Employee ID (SKY…/TRN…/INT…) — the login credential
 *   employees.email  = the real contact address, when the legacy value is valid
 *
 * The designation column holds a job title from jobtitles.csv, so each row is
 * linked to the Designation master by name. The department follows the CSV when
 * it names one and otherwise falls back to the department that title belongs to.
 *
 * Everyone gets the same starter password and must_change_password = true.
 * Re-running updates existing rows instead of duplicating them.
 */
class EmployeeSeeder extends Seeder {

    use ReadsCsv;

    private const DEFAULT_PASSWORD = 'Skyper@123';

    /** Employee ID prefix => employment type. Trainees map to the intern enum. */
    private const PREFIX_EMPLOYMENT = ['INT' => 'intern', 'TRN' => 'intern'];

    public function run(): void {
        $this->callOnce(DesignationSeeder::class);

        $company   = Company::where('code', 'SKYPER')->first() ?? Company::first();
        $locations = Location::pluck('id', 'id');
        $shifts    = Shift::pluck('id', 'id');
        $fallbackLocation = Location::where('company_id', $company?->id)->value('id');
        $fallbackShift    = Shift::where('company_id', $company?->id)->value('id');
        $password  = Hash::make(self::DEFAULT_PASSWORD);

        // Job titles are matched case-insensitively — the export writes some of
        // them upper-cased ("SAP FICO TRAINEE") against a mixed-case master.
        $designations = Designation::with('department')->get()
            ->keyBy(fn ($d) => strtolower(trim($d->name)));
        $departments  = Department::pluck('id', 'name')
            ->keyBy(fn ($id, $name) => strtolower(trim($name)));

        // employees.email is unique, so track who already owns each address.
        // Keyed by address => employee_id, so a re-run keeps its own row's email.
        $emailOwners = Employee::whereNotNull('email')->get()
            ->mapWithKeys(fn ($e) => [strtolower($e->email) => $e->employee_id]);

        $created = 0; $updated = 0; $skipped = 0;

        // employee_id => [manager_id, hr_id] from the CSV. Both are foreign keys
        // into this same table, so they are applied once every row exists.
        $reporting = [];

        foreach ($this->csv('emp.csv') as $row) {
            // The export has shipped the code under both names.
            $empCode = trim($row['emp_code'] ?? $row['employee_id'] ?? '');
            if ($empCode === '') { $skipped++; continue; }

            $contactEmail = $this->contactEmail($row['email'], $empCode, $emailOwners);
            $status       = strtolower(trim($row['status'])) === 'inactive' ? 'inactive' : 'active';
            $phone        = $this->phone($row['phone']);

            // Match the title to the master; an unknown one is still kept as
            // free text so no employee silently loses their job title.
            $title       = $this->text($row['designation']);
            $designation = $title ? ($designations[strtolower($title)] ?? null) : null;

            $departmentName = $this->text($row['department']) ?? $designation?->department?->name;
            $departmentId   = $departmentName ? ($departments[strtolower($departmentName)] ?? null) : null;

            $employee = Employee::where('employee_id', $empCode)->first();
            $user     = $employee?->user ?? User::where('email', $empCode)->first();

            $userAttributes = [
                'name'      => $this->displayName($row['name'], $row['email'], $empCode),
                'email'     => $empCode,
                'role'      => $this->roleFor($title),
                'phone'     => $phone,
                'is_active' => $status === 'active',
            ];

            if ($user) {
                $user->fill($userAttributes)->save();
            } else {
                $user = User::create($userAttributes + [
                    'password'             => $password,
                    'must_change_password' => true,
                ]);
            }

            $employeeAttributes = [
                'user_id'                 => $user->id,
                'employee_id'             => $empCode,
                'email'                   => $contactEmail,
                'company_id'              => $company?->id,
                'department_id'           => $departmentId,
                'designation_id'          => $designation?->id,
                'location_id'             => $locations[(int) $row['location_id']] ?? $fallbackLocation,
                'shift_id'                => $shifts[(int) $row['shift_id']] ?? $fallbackShift,
                'phone'                   => $phone,
                'department'              => $departmentName ?? 'Unassigned',
                'designation'             => $designation?->name ?? $title ?? 'Unassigned',
                'joining_date'            => $this->date($row['joining_date']) ?? now()->toDateString(),
                'date_of_birth'           => $this->date($row['date_of_birth']),
                'gender'                  => $this->gender($row['gender']),
                'employment_type'         => $this->employmentType($row['employment_type'], $empCode),
                'address'                 => $this->text($row['address']),
                'office_lat'              => $this->text($row['office_lat']),
                'office_lng'              => $this->text($row['office_lng']),
                'geo_radius'              => (int) ($this->text($row['geo_radius']) ?? 200),
                'geo_radius_check'        => (bool) (int) ($this->text($row['geo_radius_check']) ?? 1),
                'emergency_contact_name'  => $this->text($row['emergency_contact_name']),
                'emergency_contact_phone' => $this->phone($row['emergency_contact_phone']),
                'status'                  => $status,
            ];

            if ($employee) {
                $employee->fill($employeeAttributes)->save();
                $updated++;
            } else {
                Employee::create($employeeAttributes);
                $created++;
            }

            $reporting[$empCode] = [
                'manager_id' => (int) $this->text($row['manager_id'] ?? '') ?: null,
                'hr_id'      => (int) $this->text($row['hr_id'] ?? '') ?: null,
            ];
        }

        $linked = $this->linkReporting($reporting);

        $this->command?->info("  Employees: {$created} created, {$updated} updated, {$skipped} skipped.");
        $this->command?->info("  Reporting lines: {$linked} employees linked to a manager/HR.");
        $this->command?->info('  Login: Employee ID (e.g. SKY1090169) / ' . self::DEFAULT_PASSWORD);
    }

    /**
     * Applies the CSV's manager_id / hr_id once every employee row exists.
     *
     * The CSV keeps the ids from the legacy table, which line up with a fresh
     * seed (rows are imported in file order). Anything pointing at a missing
     * row — or at the employee themselves — is left null rather than breaking
     * the foreign key.
     *
     * @param  array<string, array{manager_id: ?int, hr_id: ?int}>  $reporting
     */
    private function linkReporting(array $reporting): int {
        $ids    = Employee::whereIn('employee_id', array_keys($reporting))->pluck('id', 'employee_id');
        $exists = Employee::pluck('id', 'id');
        $linked = 0;

        foreach ($reporting as $empCode => $line) {
            if (!$id = $ids[$empCode] ?? null) continue;

            $managerId = $exists[$line['manager_id']] ?? null;
            $hrId      = $exists[$line['hr_id']] ?? null;

            if ($managerId === $id) $managerId = null;
            if ($hrId === $id)      $hrId      = null;

            Employee::where('id', $id)->update(['manager_id' => $managerId, 'hr_id' => $hrId]);

            if ($managerId || $hrId) $linked++;
        }

        return $linked;
    }

    /**
     * The login name. Rows carry a real name, so that wins; a blank one is
     * rebuilt from the email local part instead (separators become spaces,
     * digits are dropped, each word capitalised: kaushal.kumar747@… =>
     * "Kaushal Kumar"). With neither, the Employee ID stands in.
     */
    private function displayName(string $name, string $email, string $empCode): string {
        if (($name = $this->text($name) ?? '') !== '') return $name;

        $local = trim(strstr(trim($email), '@', true) ?: trim($email));
        $name  = preg_replace('/[._+\-\d]+/', ' ', $local);
        $name  = ucwords(strtolower(trim(preg_replace('/\s+/', ' ', $name))));

        return $name !== '' ? $name : $empCode;
    }

    /**
     * Legacy emails include typos, stray spaces and shared mailboxes; and
     * employees.email is unique, so anything invalid or owned by another
     * employee becomes null.
     */
    private function contactEmail(string $email, string $empCode, \Illuminate\Support\Collection $owners): ?string {
        $email = preg_replace('/\s+/', '', trim($email));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) return null;

        $key = strtolower($email);
        if (($owners[$key] ?? $empCode) !== $empCode) return null;

        $owners->put($key, $empCode);

        return $email;
    }

    private function gender(string $value): ?string {
        return match (strtolower(trim($value))) {
            'male'   => 'male',
            'female' => 'female',
            'other'  => 'other',
            default  => null,
        };
    }

    /** Heads/managers get elevated roles so approval flows have approvers. */
    private function roleFor(?string $title): string {
        $t = strtolower((string) $title);

        // An "HR Intern" or "SAP SD Trainee" is still a plain employee.
        if (str_contains($t, 'intern') || str_contains($t, 'trainee')) return 'employee';

        return match (true) {
            str_contains($t, 'hr')                                    => 'hr',
            str_contains($t, 'head') || str_contains($t, 'lead')
                || str_contains($t, 'manager')                        => 'manager',
            default                                                   => 'employee',
        };
    }

    /** emp.csv leaves this blank, so it is inferred from the Employee ID prefix. */
    private function employmentType(string $value, string $empCode): string {
        $value = strtolower(trim($value));
        if (in_array($value, ['full_time', 'part_time', 'contract', 'intern'], true)) return $value;

        return self::PREFIX_EMPLOYMENT[strtoupper(substr($empCode, 0, 3))] ?? 'full_time';
    }
}
