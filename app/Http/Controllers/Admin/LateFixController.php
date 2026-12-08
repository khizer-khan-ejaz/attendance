<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\{AuditService, LateStatusFixService};

/** Admin tool: preview and apply the late-status repair (present → late after grace). */
class LateFixController extends Controller {

    public function index(LateStatusFixService $service) {
        return view('admin.tools.fix-late', ['result' => $service->run(false), 'applied' => false]);
    }

    public function apply(LateStatusFixService $service) {
        $result = $service->run(true);
        AuditService::log('attendance_late_fix', null, null);

        return view('admin.tools.fix-late', ['result' => $result, 'applied' => true]);
    }
}
