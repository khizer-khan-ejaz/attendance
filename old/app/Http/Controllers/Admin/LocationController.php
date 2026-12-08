<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Company, Location};
use Illuminate\Http\Request;

/** Module 13/9 - Admin: Location master (also used for holiday & geofence scoping) */
class LocationController extends Controller {
    public function index() {
        return view('admin.master.locations', [
            'locations' => Location::with('company')->latest()->get(),
            'companies' => Company::all(),
        ]);
    }

    public function store(Request $request) {
        $request->validate([
            'company_id' => 'required|exists:companies,id',
            'name'       => 'required|string|max:255',
            'code'       => 'required|string|max:50|unique:locations,code',
            'lat'        => 'nullable|numeric',
            'lng'        => 'nullable|numeric',
            'geo_radius' => 'nullable|integer|min:50',
        ]);
        Location::create($request->only('company_id', 'name', 'code', 'address', 'lat', 'lng', 'geo_radius', 'state', 'country'));
        return back()->with('success', 'Location added.');
    }

    public function update(Request $request, Location $location) {
        $location->update($request->only('name', 'address', 'lat', 'lng', 'geo_radius', 'state', 'country'));
        return back()->with('success', 'Location updated.');
    }

    public function destroy(Location $location) {
        $location->delete();
        return back()->with('success', 'Location removed.');
    }

    /** Module 3 - Generates a short-lived QR check-in token for this location (10 hours). */
    public function generateQr(Location $location) {
        $token = base64_encode($location->id . '|' . now()->addHours(10)->timestamp);
        return response()->json(['token' => $token, 'expires_in_hours' => 10]);
    }
}
