<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

/**
 * Employees sign in with their Employee ID, so users.email holds the Employee ID
 * and the real contact address moves to employees.email.
 */
return new class extends Migration {
    public function up(): void {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('email')->nullable()->unique()->after('employee_id');
        });

        // Move each existing account's real address onto the employee row,
        // then swap the Employee ID into users.email as the login credential.
        foreach (DB::table('employees')->select('id', 'user_id', 'employee_id')->get() as $row) {
            $currentEmail = DB::table('users')->where('id', $row->user_id)->value('email');

            DB::table('employees')->where('id', $row->id)->update(['email' => $currentEmail]);
            DB::table('users')->where('id', $row->user_id)->update(['email' => $row->employee_id]);
        }
    }

    public function down(): void {
        // Put the real address back on the user row before dropping the column.
        foreach (DB::table('employees')->select('user_id', 'email')->whereNotNull('email')->get() as $row) {
            DB::table('users')->where('id', $row->user_id)->update(['email' => $row->email]);
        }

        Schema::table('employees', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->dropColumn('email');
        });
    }
};
