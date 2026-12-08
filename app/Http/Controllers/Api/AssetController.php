<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{Asset, AssetIssueLog, Employee};
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Validator};

/**
 * Asset issue / return API for the portal (secured by X-Api-Key, see ApiKeyMiddleware).
 *
 * Assets are keyed on `asset_tag` and employees on `employee_id` (the employee code),
 * same as the employee API. Body may be a single object, an "assets" array, or a
 * top-level array. Responds 200 when every record succeeded, 207 when some failed,
 * 422 when the payload shape is wrong.
 */
class AssetController extends Controller {

    /** Issue an asset to an employee. Creates the asset if the tag is new. */
    public function issue(Request $request): JsonResponse {
        return $this->batch($request, function (array $r) {
            $v = Validator::make($r, [
                'asset_portal_id' => 'required|max:100',
                'asset_tag'     => 'required|string|max:100',
                'employee_id'   => 'required|string',
                'name'          => 'nullable|string|max:255',
                'type'          => 'nullable|string|max:100',
                'bag'           => 'nullable|in:Yes,No,yes,no,YES,NO',
                'mouse'         => 'nullable|in:Yes,No,yes,no,YES,NO',
                'issue_date'    => 'nullable|date',
                'remarks'       => 'nullable|string|max:1000',
            ]);
            if ($v->fails()) return $v->errors()->first();

            $employee = Employee::where('employee_id', $r['employee_id'])->first();
            if (!$employee) return "Employee {$r['employee_id']} not found.";

            // Find by the portal id; an older asset with the same tag but no portal id gets linked.
            $portalId = (string) $r['asset_portal_id'];
            $asset = Asset::where('asset_portal_id', $portalId)->first()
                ?? Asset::where('asset_tag', $r['asset_tag'])->whereNull('asset_portal_id')->first()
                ?? new Asset();
            if (Asset::where('asset_tag', $r['asset_tag'])->where('id', '!=', $asset->id ?? 0)->exists()) {
                return "Asset tag {$r['asset_tag']} already belongs to another asset.";
            }
            if (!$asset->exists && empty($r['name'])) return 'name is required for a new asset.';
            if ($asset->exists && $asset->status === 'issued' && $asset->assigned_to !== $employee->id) {
                return "Asset {$r['asset_tag']} is already issued to another employee. Return it first.";
            }

            DB::transaction(function () use ($asset, $employee, $r, $portalId) {
                $asset->asset_portal_id = $portalId;
                $asset->asset_tag = $r['asset_tag'];
                $asset->fill(array_filter([
                    'name'          => $r['name'] ?? null,
                    'type'          => $r['type'] ?? null,
                    'with_bag'      => isset($r['bag'])   ? strtolower($r['bag']) === 'yes'   : null,
                    'with_mouse'    => isset($r['mouse']) ? strtolower($r['mouse']) === 'yes' : null,
                ], fn ($x) => $x !== null));
                $issueDate = $r['issue_date'] ?? now()->toDateString();
                $asset->assigned_to = $employee->id;
                $asset->status = 'issued';
                $asset->issue_date = $issueDate;
                $asset->return_date = null;
                $asset->save();

                AssetIssueLog::create([
                    'asset_id'    => $asset->id,
                    'employee_id' => $employee->id,
                    'action'      => 'issue',
                    'action_date' => $issueDate,
                    'remarks'     => $r['remarks'] ?? null,
                ]);
            });
            return null;
        });
    }

    /** Return an asset from an employee. Status becomes "returned"; the last holder is kept for history. */
    public function return(Request $request): JsonResponse {
        return $this->batch($request, function (array $r) {
            $v = Validator::make($r, [
                'asset_portal_id' => 'required|max:100',
                'employee_id' => 'nullable|string',
                'return_date' => 'nullable|date',
                'status'      => 'nullable|string',
                'remarks'     => 'nullable|string|max:1000',
            ]);
            if ($v->fails()) return $v->errors()->first();
            if (!empty($r['status']) && strtolower($r['status']) !== 'returned') {
                return 'status must be "Returned".';
            }

            $pid = (string) $r['asset_portal_id'];
            $asset = Asset::where('asset_portal_id', $pid)->first();
            if (!$asset) return "Asset with asset_portal_id {$pid} not found.";
            if ($asset->status !== 'issued') return "Asset {$pid} is already returned.";

            if (!empty($r['employee_id'])) {
                $employee = Employee::where('employee_id', $r['employee_id'])->first();
                if (!$employee || $employee->id !== $asset->assigned_to) {
                    return "Asset {$pid} is not issued to {$r['employee_id']}.";
                }
            }

            DB::transaction(function () use ($asset, $r) {
                $returnDate = $r['return_date'] ?? now()->toDateString();
                AssetIssueLog::create([
                    'asset_id'    => $asset->id,
                    'employee_id' => $asset->assigned_to,
                    'action'      => 'return',
                    'action_date' => $returnDate,
                    'remarks'     => $r['remarks'] ?? null,
                ]);
                $asset->update(['return_date' => $returnDate, 'status' => 'returned']);
            });
            return null;
        });
    }

    /**
     * The portal sometimes sends JS-style JSON — 'single quoted' keys/values and a
     * trailing comma — which json_decode rejects, leaving the request empty. When the
     * body did not parse, normalise those two things and merge the result in.
     */
    protected function mergeLooseJson(Request $request): void {
        $raw = trim((string) $request->getContent());
        if ($raw === '' || $request->all() !== [] || json_decode($raw) !== null) return;

        $fixed = preg_replace("/'([^'\\\\]*)'/", '"$1"', $raw);   // 'x' → "x"
        $fixed = preg_replace('/,\s*([}\]])/', '$1', $fixed);      // trailing commas
        $data  = json_decode($fixed, true);
        if (is_array($data)) $request->merge($data);
    }

    /**
     * Run $handle on every record. $handle returns null on success or an error message.
     */
    protected function batch(Request $request, callable $handle): JsonResponse {
        $this->mergeLooseJson($request);
        $records = $request->has('assets') ? $request->input('assets') : $request->all();
        if (!is_array($records) || $records === []) {
            return response()->json(['success' => false, 'message' => 'Send a single asset object or an "assets" array.'], 422);
        }
        if (!array_is_list($records)) $records = [$records];

        $results = [];
        $failed = 0;
        foreach ($records as $i => $r) {
            $error = is_array($r) ? $handle($r) : 'Record must be an object.';
            if ($error) $failed++;
            $results[] = [
                'index'     => $i,
                'asset_portal_id' => $r['asset_portal_id'] ?? null,
                'asset_tag' => $r['asset_tag'] ?? null,
                'success'   => !$error,
                'message'   => $error ?? 'Processed successfully.',
            ];
        }

        $code = $failed === 0 ? 200 : ($failed === count($records) ? 422 : 207);
        return response()->json([
            'success' => $failed === 0,
            'message' => $failed === 0 ? 'Asset record(s) processed successfully.' : "{$failed} of " . count($records) . ' record(s) failed.',
            'results' => $results,
        ], $code);
    }
}
