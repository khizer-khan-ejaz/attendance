<?php
namespace App\Models\Concerns;

use App\Models\Employee;

/**
 * Shared listing order for any record that belongs to an employee:
 * the house code order (SKY, TRN, ..., INT, EMP), then a column of the
 * record's own.
 *
 * Ordering runs through correlated subqueries rather than a join on purpose.
 * employees carries `status` and `employee_id` columns that several of these
 * tables also have, so a join would make existing where() clauses ambiguous
 * and would need every caller rewritten to qualify its columns.
 */
trait OrdersByEmployeeCode {

    public function scopeOrderByEmployeeCode($query, ?string $then = 'date', string $direction = 'asc') {
        $table = $this->getTable();

        foreach (Employee::codeOrderRaw('employees.employee_id') as $fragment) {
            $query->orderByRaw(
                "(SELECT {$fragment} FROM employees WHERE employees.id = {$table}.employee_id)"
            );
        }

        return $then ? $query->orderBy("{$table}.{$then}", $direction) : $query;
    }
}
