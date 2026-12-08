<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeneralRequest extends Model {
    protected $fillable = ['employee_id', 'category', 'remarks', 'status'];

    public static function categories(): array {
        return [
            'salary_payroll'   => 'Salary & Payroll',
            'increment'        => 'Increment / Promotion',
            'reimbursement'    => 'Reimbursement',
            'documents'        => 'Documents & Letters',
            'personal_details' => 'Personal Details',
            'benefits'         => 'Benefits & Insurance',
            'travel'           => 'Travel & Official Work',
            'training'         => 'Training & Development',
            'hr_policy'        => 'HR Policy / General Query',
            'grievance'        => 'Grievance / Complaint',
            'other'            => 'Other',
        ];
    }

    public function employee()   { return $this->belongsTo(Employee::class); }
    public function statusLogs() { return $this->hasMany(GeneralRequestStatusLog::class)->latest(); }

    /** General requests have their own, shorter status set. 'fulfilled' is final. */
    public static function statusLabels(): array {
        return [
            'pending'   => 'Pending',
            'rejected'  => 'Rejected',
            'cancelled' => 'Cancelled',
            'wip'       => 'WIP',
            'fulfilled' => 'Fulfilled',
        ];
    }

    public static function statusColors(): array {
        return [
            'pending'   => '#f59e0b', // amber
            'rejected'  => '#ef4444', // red
            'cancelled' => '#6b7280', // grey
            'wip'       => '#3b82f6', // blue
            'fulfilled' => '#22c55e', // green
        ];
    }

    public static function labelFor(?string $status): string {
        return static::statusLabels()[$status] ?? AssetRequest::labelFor($status);
    }

    public static function colorFor(?string $status): string {
        return static::statusColors()[$status] ?? AssetRequest::colorFor($status);
    }

    public function statusLabel(): string {
        return static::labelFor($this->status);
    }

    public function categoryLabel(): string {
        return static::categories()[$this->category] ?? ucfirst($this->category);
    }
}
