<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IntegrationSetting;
use Illuminate\Http\Request;

/** Attendance-wide settings (global toggles), stored on the 'attendance' key. */
class SettingController extends Controller {

    public function index() {
        return view('admin.master.settings', [
            'setting' => IntegrationSetting::get('attendance'),
        ]);
    }

    public function update(Request $request) {
        $setting = IntegrationSetting::get('attendance');
        $config  = $setting->config ?? [];
        $config['face_capture'] = $request->boolean('face_capture');

        IntegrationSetting::updateOrCreate(
            ['key' => 'attendance'],
            ['config' => $config, 'is_enabled' => true]
        );

        return back()->with('success', 'Attendance settings saved.');
    }
}
