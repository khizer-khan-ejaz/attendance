<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Employee category master (Permanent, Trainee, Internship, …). */
class Category extends Model {
    protected $fillable = ['name'];
}
