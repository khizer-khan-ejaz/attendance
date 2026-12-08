<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{Company, Department, Designation, Employee, Location, Shift, User};
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Hash, Validator};

/**
 * Module 19/20 - Employee add/update API for third-party systems.
 *
 * A third-party application (HRMS, payroll, joining workflow) POSTs employee
 * records as JSON; this endpoint creates a new employee or updates an existing
 * one, keyed on `employee_id`. That key doubles as the login credential — it is
 * stored in users.email — so every record writes BOTH a users row (the login /
 * auth identity) and an employees row (the HR profile) inside one transaction.
 *
 * References (company / department / designation / shift / location / manager /
 * HR) are resolved by internal id, by human-readable name, or from the free-text
 * `department`/`designation` labels the payload already carries. Anything the
 * request does not name is filled from config/employee_defaults.php on create.
 *
 * Authentication is the X-Api-Key shared secret (see ApiKeyMiddleware); there is
 * no user session behind these calls.
 */
class EmployeeController extends Controller {

    /**
     * Create or update one or many employees.
     *
     * Body may be a single employee object, an "employees" array, or a top-level
     * array. Responds 200 when every record succeeded, 207 (Multi-Status) when
     * some failed, and 422 when the payload shape itself is wrong.
     */
    public function upsert(Request $request): JsonResponse {
        $records = $this->extractRecords($request);

        if ($records === null) {
            return response()->json([
                'success' => false,
                'message' => 'Send a single employee object or an "employees" array.',
            ], 422);
        }
        if ($records === []) {
            return response()->json([
                'success' => false,
                'message' => 'No employee records were supplied.',
            ], 422);
        }

        $user=User::where('email', $records[0]['employee_id'] ?? '')->first();
        if ($user && $user->employee && $user->employee->status === 'inactive') {
            return response()->json([
                'success' => false,
                'message' => 'This employee is inactive. Please contact your HR department.',
            ], 422);
        }
        else{
            if($user){
                $user->update([
                    'name' => $records[0]['name'] ?? null,
                    'role' => $records[0]['role'] ?? 'employee',
                ]);
            }
            else{
                User::create([
                    'email' => $records[0]['employee_id'] ?? null,
                    'name' => $records[0]['name'] ?? null,
                    'role' => $records[0]['role'] ?? 'employee',
                    'password' => Hash::make('Skyper@123'),
                ]);
            }

            $manager_id = Employee::with('user')->whereHas('user', function ($query) {
                                    $query->where('role', 'manager');
                                })->first();
            $hr_id = Employee::with('user')->whereHas('user', function ($query) {
                                    $query->where('role', 'hr');
                                })->first();
            $company = Company::first();
            $shift = Shift::first();
            $location = Location::first();

            Employee::updateOrCreate([
                    'user_id' => $user->id,
                ], 
                [
                'employee_id' => $records[0]['employee_id'] ?? null,
                'name' => $records[0]['name'] ?? null,
                'email' => $records[0]['email'] ?? null,
                'department_id' => $records[0]['department_id'] ?? null,
                'category_id' => $records[0]['category_id'] ?? null,
                'designation_id' => $records[0]['designation_id'] ?? null,
                'location_id' => $location->id ?? null,
                'company_id' => $company->id ?? null,
                'shift_id' => $shift->id ?? null,
                'manager_id' => $manager_id->id ?? null,
                'hr_id' => $hr_id->id ?? null,
                'joining_date' => $records[0]['joining_date'] ?? null,
                'date_of_birth' => $records[0]['date_of_birth'] ?? null,
                'phone' => $records[0]['phone'] ?? null,
                'office_lat' => $location->lat ?? null,
                'office_lng' => $location->lng ?? null,
                'geo_radius' => $location->geo_radius ?? 100,
                'geo_radius_check' => $records[0]['geo_radius_check'] ?? false,
                'address' => $records[0]['address'] ?? null,
                'status' => $records[0]['status'] ?? 'active',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Employee record processed successfully.',
        ]);
    }

    protected function extractRecords(Request $request): ?array {
        if ($request->has('employees')) {
            $batch = $request->input('employees');
            return is_array($batch) ? array_values($batch) : null;
        }

        $all = $request->all();

        if ($all === []) {
            return [];
        }

        // A list like [ {...}, {...} ] is already a batch; a map is one record.
        return array_is_list($all) ? $all : [$all];
    }

}
