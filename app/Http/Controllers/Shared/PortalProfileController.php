<?php
namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

/**
 * Desktop-portal account page for admin / HR / manager users.
 *
 * Same underlying data as the employee PWA profile, but rendered inside the
 * admin panel layout so back-office users never get bounced into the mobile UI.
 */
class PortalProfileController extends Controller {

    public function show() {
        $employee = auth()->user()->employee()
            ->with(['company', 'departmentRef', 'designationRef', 'location', 'shift', 'manager.user'])
            ->first();

        return view('admin.profile', compact('employee'));
    }

    public function update(Request $request) {
        $user     = auth()->user();
        $employee = $user->employee;

        // Named bag so the profile card — not the password card — shows the errors.
        $data = Validator::make($request->all(), [
            'name'                    => 'required|string|max:255',
            'phone'                   => 'nullable|string|max:15',
            'address'                 => 'nullable|string|max:500',
            'emergency_contact_name'  => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:15',
            'photo'                   => 'nullable|image|max:2048',
        ])->validateWithBag('profile');

        if ($employee) {
            if ($request->hasFile('photo')) {
                if ($employee->photo) {
                    Storage::disk('public')->delete($employee->photo);
                }
                $employee->photo = $request->file('photo')->store('employees', 'public');
            }

            $old = $employee->only(['phone', 'address', 'emergency_contact_name', 'emergency_contact_phone']);

            $employee->update([
                'phone'                   => $data['phone'] ?? null,
                'address'                 => $data['address'] ?? null,
                'emergency_contact_name'  => $data['emergency_contact_name'] ?? null,
                'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
                'photo'                   => $employee->photo,
            ]);

            AuditService::log('profile.updated', 'App\Models\Employee', $employee->id, $old, $employee->only(array_keys($old)));
        }

        // The display name lives on the user record, not the employee record.
        $user->update(['name' => $data['name']]);

        return back()->with('success', 'Profile updated.');
    }

    public function updatePassword(Request $request) {
        $user = auth()->user();

        Validator::make($request->all(), [
            'current_password' => 'required|current_password',
            'password'         => 'required|string|min:8|confirmed|different:current_password',
        ], [
            'current_password.current_password' => 'That is not your current password.',
            'password.confirmed'                => 'The new password and confirmation do not match.',
            'password.different'                => 'The new password must differ from your current one.',
        ])->validateWithBag('password');

        // 'password' is cast to 'hashed' on the User model, so assign the plain value.
        $user->update([
            'password'             => $request->password,
            'must_change_password' => false,
        ]);

        AuditService::log('password.changed', 'App\Models\User', $user->id);

        // No #password fragment here — it would re-open the modal on success.
        return back()->with('success', 'Password changed successfully.');
    }
}
