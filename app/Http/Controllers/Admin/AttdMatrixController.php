<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Services\AuditService;
use App\Services\Integrations\{AttdMatrixClient, AttdMatrixSyncService};
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/** Admin screen for the Attd_Matrix punch feed — pull, review and push by date. */
class AttdMatrixController extends Controller {

    public function __construct(
        protected AttdMatrixSyncService $sync,
        protected AttdMatrixClient $client,
    ) {}

    public function index(Request $request) {
        $date = $this->resolveDate($request);

        $punches = $this->sync->stored($date);
        $codes   = $punches->pluck('employee_code')->unique();

        // employee_id is the device code; map it once so the table can show names.
        $employees = Employee::with('user')
            ->whereIn('employee_id', $codes)
            ->get()
            ->keyBy('employee_id');

        return view('admin.master.attd_matrix', [
            'date'        => $date,
            'punches'     => $punches,
            'employees'   => $employees,
            'endpoint'     => $this->client->endpoint(),
            'pushEndpoint' => $this->client->pushEndpoint(),
            'pushEnabled'  => $this->client->pushEnabled(),
            'outbound'    => $this->sync->outboundEvents($date),
        ]);
    }

    /** Pull from the vendor feed for the selected date. */
    public function pull(Request $request) {
        $date = $this->resolveDate($request);

        try {
            $result = $this->sync->sync($date);
        } catch (\Throwable $e) {
            return $this->back($date)->with('error', 'Sync failed: ' . $e->getMessage());
        }

        $message = "Fetched {$result['fetched']} punch(es) for {$result['date']} — "
            . "{$result['imported']} imported, {$result['duplicates']} already on record.";

        if ($result['backfilled']) {
            $message .= " {$result['backfilled']} existing punch(es) updated with the reader's MID.";
        }

        if ($result['unmatched']) {
            $message .= ' Unmatched device codes: ' . implode(', ', $result['unmatched']) . '.';
        }
        if ($result['fetched'] === 0) {
            return $this->back($date)->with('error',
                'The vendor feed returned no punches for ' . $result['date'] . '.');
        }

        return $this->back($date)->with('success', $message);
    }

    /** Send our computed attendance for the selected date back to the vendor. */
    public function push(Request $request) {
        $date   = $this->resolveDate($request);
        $events = $this->sync->outboundEvents($date);

        if (!$events) {
            return $this->back($date)->with('error', 'No attendance events to send for ' . $date->toDateString() . '.');
        }

        try {
            $result = $this->client->push($events);
        } catch (\Throwable $e) {
            return $this->back($date)->with('error', $e->getMessage());
        }

        AuditService::log('attd_matrix.pushed', 'App\Models\Attendance', null, null, [
            'date'     => $date->toDateString(),
            'sent'     => $result['sent'],
            'inserted' => $result['inserted'],
            'failed'   => $result['failed'],
        ]);

        $message = 'Sent ' . $result['sent'] . ' event(s) for ' . $date->toDateString()
            . ' — vendor reported ' . $result['inserted'] . ' inserted, ' . $result['failed'] . ' failed.';

        // The vendor's counters are advisory, so keep the raw per-batch replies
        // for the screen to render — they are the only real evidence of a push.
        $redirect = $this->back($date)->with('push_batches', $result['batches']);

        if ($result['failed'] > 0) {
            return $redirect->with('error', $message);
        }
        if ($result['inserted'] === 0) {
            $message .= ' The endpoint returns a zero insert count even on success, so confirm the rows landed in Mx_ATDEventTrn.';
        }

        return $redirect->with('success', $message);
    }

    /**
     * Turn synced punches into attendance rows via the existing processor.
     *
     * Scoped to the selected date so the button rebuilds the day on screen —
     * first punch per device code becomes check-in, last becomes check-out —
     * rather than only sweeping up whatever is still unprocessed.
     */
    public function process(Request $request) {
        $date = $this->resolveDate($request);
        Artisan::call('attendance:process-biometric', ['--date' => $date->toDateString()]);

        return $this->back($date)->with('success',
            'Punches processed into attendance for ' . $date->toDateString()
            . ' — first punch per device code as check-in, last as check-out.');
    }

    protected function resolveDate(Request $request): Carbon {
        try {
            return $request->filled('date') ? Carbon::parse($request->input('date')) : Carbon::today();
        } catch (\Throwable) {
            return Carbon::today();
        }
    }

    protected function back(Carbon $date) {
        return redirect()->route('admin.attd-matrix.index', ['date' => $date->toDateString()]);
    }
}
