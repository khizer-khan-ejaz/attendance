<?php
namespace Database\Seeders;

use App\Models\{Company, Department, Designation};
use Database\Seeders\Concerns\ReadsCsv;
use Illuminate\Database\Seeder;

/**
 * Imports the legacy job-title master (database/seeders/data/jobtitles.csv)
 * into departments + designations.
 *
 * The legacy table only stored a name, so the department and grade are derived
 * from keywords in the title. Titles are deduplicated on name (the export has
 * a few repeats, e.g. "Sr. HR Executive" twice), and re-running is safe:
 * everything is matched on name and updated in place.
 */
class DesignationSeeder extends Seeder {

    use ReadsCsv;

    /** Department name/code inferred from keywords in the job title. */
    public const DEPARTMENTS = [
        'IT'    => ['Information Technology', 'IT'],
        'HR'    => ['Human Resources', 'HR'],
        'SALES' => ['Sales & Marketing', 'SALES'],
        'OPS'   => ['Operations', 'OPS'],
        'ACC'   => ['Accounts', 'ACC'],
        'CONS'  => ['Consultant', 'CONS'],
    ];

    public function run(): void {
        $company = self::company();

        $departments = [];
        foreach (self::DEPARTMENTS as $key => [$name, $code]) {
            $departments[$key] = Department::firstOrCreate(
                ['company_id' => $company->id, 'name' => $name],
                ['code' => $code],
            );
        }

        $created = 0;
        foreach ($this->jobTitles() as $title) {
            $designation = Designation::firstOrNew(['name' => $title]);
            $designation->department_id = $departments[self::departmentKeyFor($title)]->id;
            $designation->grade = self::gradeFor($title);

            if (!$designation->exists) $created++;
            $designation->save();
        }

        $this->command?->info("  Designations: {$created} created, " . Designation::count() . ' total.');
    }

    /**
     * The company every master record hangs off, and the single place it is
     * defined — DatabaseSeeder resolves it through here rather than creating
     * its own, so a re-run cannot collide on companies.code.
     */
    public static function company(): Company {
        return Company::firstOrCreate(
            ['code' => 'SKYPER'],
            [
                'name'     => 'Skyper Business Solutions',
                'timezone' => 'Asia/Kolkata',
                'address'  => 'H-89 Ground Floor, Sec-63 Noida, Uttar Pradesh, India',
                'email'    => 'hr@skypersolutions.com',
                'phone'    => '+91 1204567890',
            ],
        );
    }

    /** legacy jobtitle id => job name, deduplicated on name. */
    public function jobTitles(): array {
        $titles = [];
        foreach ($this->csv('jobtitles.csv') as $row) {
            $name = trim($row['job_name'] ?? '');
            if ($name !== '') $titles[(int) $row['id']] = $name;
        }

        return array_unique($titles);
    }

    /** Which department a job title belongs to; every key of DEPARTMENTS is reachable. */
    public static function departmentKeyFor(string $title): string {
        $t = strtolower(trim($title));

        return match (true) {
            // Only the unqualified title lands in Consultant — "SAP MM Consultant"
            // and friends stay in IT.
            $t === 'consultant'                                          => 'CONS',
            str_contains($t, 'hr') || str_contains($t, 'human resource') => 'HR',
            str_contains($t, 'sales') || str_contains($t, 'business development')
                || in_array($t, ['bde', 'bdm'], true)                    => 'SALES',
            str_contains($t, 'account')                                  => 'ACC',
            str_contains($t, 'driver') || str_contains($t, 'pantry')
                || str_contains($t, 'office boy')
                || str_contains($t, 'delivery')                          => 'OPS',
            default                                                      => 'IT',
        };
    }

    /** Department display name a job title belongs to. */
    public static function departmentNameFor(string $title): string {
        return self::DEPARTMENTS[self::departmentKeyFor($title)][0];
    }

    /** Seniority grade derived from the title (G1 junior … G6 leadership). */
    public static function gradeFor(string $title): string {
        $t = strtolower($title);

        return match (true) {
            str_contains($t, 'intern')                                   => 'G1',
            str_contains($t, 'trainee')                                  => 'G1',
            str_contains($t, 'head') || str_contains($t, 'principle')    => 'G6',
            str_contains($t, 'manager')                                  => 'G5',
            str_contains($t, 'lead')                                     => 'G5',
            str_contains($t, 'sr.') || str_contains($t, 'senior')        => 'G4',
            str_contains($t, 'associate')                                => 'G2',
            default                                                      => 'G3',
        };
    }
}
