<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** Module 19/20 - REST API auth (mobile app / third-party integrations) using Sanctum tokens. */
class AuthController extends Controller {

    public function login(Request $request) {
        $request->validate(['login' => 'required|string', 'password' => 'required']);
        $user = User::findForLogin($request->login);

        if (!$user || !$user->canLogin() || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $token = $user->createToken($request->input('device_name', 'mobile'))->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => [
                // users.email stores the Employee ID, so expose the real contact address.
                'id' => $user->id, 'name' => $user->name, 'email' => $user->contactEmail(),
                'role' => $user->role, 'employee_id' => $user->employee?->employee_id,
            ],
        ]);
    }

    public function logout(Request $request) {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out']);
    }

    public function me(Request $request) {
        return response()->json($request->user()->load('employee.departmentRef', 'employee.designationRef'));
    }
}
