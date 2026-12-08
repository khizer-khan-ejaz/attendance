<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\{AmPmFixService, AuditService};

/** Admin tool: preview and apply the AM/PM correction-time repair. */
class AmPmFixController extends Controller {

    public function index(AmPmFixService $service) {
        return view('admin.tools.fix-ampm', ['result' => $service->run(false), 'applied' => false]);
    }

    public function apply(AmPmFixService $service) {
        $result = $service->run(true);
        AuditService::log('attendance_ampm_fix', null, null);

        return view('admin.tools.fix-ampm', ['result' => $result, 'applied' => true]);
    }
}
