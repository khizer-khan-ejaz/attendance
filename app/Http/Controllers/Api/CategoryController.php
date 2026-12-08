<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{Category };
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Hash, Validator};

class CategoryController extends Controller {

    public function upsert(Request $request): JsonResponse {
        $records = $this->extractRecords($request);

        if ($records === null) {
            return response()->json([
                'success' => false,
                'message' => 'Send a single category object or an "categories" array.',
            ], 422);
        }
        if ($records === []) {
            return response()->json([
                'success' => false,
                'message' => 'No category records were supplied.',
            ], 422);
        }

        $cat=Category::where('id', $records[0]['id'] ?? '')->first();
        if($cat){
            $cat->update([
                'name' => $records[0]['name'] ?? null,
            ]);
        }
        else{
            Category::create([
                'name' => $records[0]['name'] ?? null,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Category record processed successfully.',
        ]);
    }

    protected function extractRecords(Request $request): ?array {
        if ($request->has('categories')) {
            $batch = $request->input('categories');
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
