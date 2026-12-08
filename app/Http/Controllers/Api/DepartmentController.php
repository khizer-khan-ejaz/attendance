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
class DepartmentController extends Controller {

    public function upsert(Request $request): JsonResponse {
        $records = $this->extractRecords($request);

        if ($records === null) {
            return response()->json([
                'success' => false,
                'message' => 'Send a single department object or an "departments" array.',
            ], 422);
        }
        if ($records === []) {
            return response()->json([
                'success' => false,
                'message' => 'No department records were supplied.',
            ], 422);
        }

        $dept=Department::where('id', $records[0]['id'] ?? '')->first();
        if($dept){
            $dept->update([
                'name' => $records[0]['name'] ?? null,
                'code' => $records[0]['code'] ?? null,
            ]);
        }
        else{
            Department::create([
                'name' => $records[0]['name'] ?? null,
                'code' => $records[0]['code'] ?? null,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Department record processed successfully.',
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
