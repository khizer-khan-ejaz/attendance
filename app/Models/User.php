<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable {
    use Notifiable, HasApiTokens;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'phone', 'avatar', 'is_active',
        'must_change_password', 'google_id', 'microsoft_id',
        'two_factor_secret', 'two_factor_enabled', 'last_login_at', 'last_login_ip',
    ];
    protected $hidden = ['password', 'remember_token', 'two_factor_secret'];
    protected $casts  = [
        'password'            => 'hashed',
        'is_active'           => 'boolean',
        'must_change_password'=> 'boolean',
        'two_factor_enabled'  => 'boolean',
        'last_login_at'       => 'datetime',
    ];

    public function employee() { return $this->hasOne(Employee::class); }

    /**
     * Resolve a sign-in identifier to a user.
     * users.email stores the Employee ID for staff accounts, so a single lookup
     * covers both employees (EMP001) and any account created with a plain address.
     */
    public static function findForLogin(?string $identifier): ?self {
        $identifier = trim((string) $identifier);
        if ($identifier === '') return null;

        return static::where('email', $identifier)->first();
    }

    /** The real contact address, which lives on the employee record. */
    public function contactEmail(): ?string {
        return $this->employee?->email;
    }

    /**
     * Mail must never go to users.email - that column stores the Employee ID
     * (the login credential), which is not a deliverable address.
     * Returning null makes the mail channel skip this notifiable entirely.
     */
    public function routeNotificationForMail(): ?string {
        $address = $this->contactEmail() ?? $this->email;

        return filter_var($address, FILTER_VALIDATE_EMAIL) ? $address : null;
    }

    /**
     * A user may sign in only when the account itself is active AND, for staff
     * accounts, the linked employee record has not been deactivated/resigned.
     */
    public function canLogin(): bool {
        if (!$this->is_active) return false;

        $employee = $this->relationLoaded('employee') ? $this->employee : $this->employee()->first();

        return $employee === null || $employee->status === 'active';
    }

    public function isAdmin()    { return $this->role === 'admin'; }
    public function isHr()       { return $this->role === 'hr'; }
    public function isManager()  { return $this->role === 'manager'; }
    public function isEmployee() { return $this->role === 'employee'; }

    /** Admin & HR can act as approvers on module-13 style master screens */
    public function isBackOffice(): bool {
        return in_array($this->role, ['admin', 'hr'], true);
    }

    public function homeRoute(): string {
        return match ($this->role) {
            'admin'   => 'admin.dashboard',
            'hr'      => 'hr.dashboard',
            'manager' => 'manager.dashboard',
            default   => 'employee.home',
        };
    }
}
