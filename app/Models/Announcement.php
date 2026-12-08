<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model {
    protected $fillable = ['company_id', 'title', 'body', 'is_active', 'published_at', 'expires_at', 'created_by'];
    protected $casts = ['is_active' => 'boolean', 'published_at' => 'datetime', 'expires_at' => 'datetime'];

    public function company() { return $this->belongsTo(Company::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    public function scopeCurrent($query) {
        return $query->where('is_active', true)
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()));
    }
}
