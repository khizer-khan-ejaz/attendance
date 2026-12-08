<?php

/*
|--------------------------------------------------------------------------
| Employee defaults (Module 19/20 - third-party Employee API)
|--------------------------------------------------------------------------
|
| When the Employee API CREATES a new employee and the payload does not name a
| shift / location / manager / HR, these defaults are applied. They are ignored
| when the request DOES specify the field (an explicit value always wins) and on
| UPDATE (patching one field never re-assigns a default to the others).
|
| Set the exact ids you want as the default. Leave a value blank to fall back to
| the first record in that table (for shift and location) — controlled by
| `use_first_as_fallback`. Manager and HR have NO first-record fallback: a
| default reporting line is only ever set when you pin an id here, so employees
| are never silently given a manager you did not choose.
|
| A default location also carries its geo-fence (office_lat / office_lng /
| geo_radius) onto the employee, exactly as an explicit location_id would.
|
*/

return [

    'company_id'     => env('EMPLOYEE_DEFAULT_COMPANY_ID'),
    'department_id'  => env('EMPLOYEE_DEFAULT_DEPARTMENT_ID'),
    'designation_id' => env('EMPLOYEE_DEFAULT_DESIGNATION_ID'),
    'shift_id'       => env('EMPLOYEE_DEFAULT_SHIFT_ID'),
    'location_id'    => env('EMPLOYEE_DEFAULT_LOCATION_ID'),
    'manager_id'     => env('EMPLOYEE_DEFAULT_MANAGER_ID'),
    'hr_id'          => env('EMPLOYEE_DEFAULT_HR_ID'),

    // When shift_id / location_id above are blank, use the first row in the
    // shifts / locations table as the default. Manager and HR are never guessed.
    'use_first_as_fallback' => (bool) env('EMPLOYEE_DEFAULT_USE_FIRST', true),
];
