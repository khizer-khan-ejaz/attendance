<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IntegrationSetting extends Model {
    protected $fillable = ['key', 'config', 'is_enabled'];
    protected $casts = ['config' => 'array', 'is_enabled' => 'boolean'];

    public static function get(string $key): ?self {
        return static::where('key', $key)->first();
    }

    /** Global toggle: capture a face photo on punch. Default ON when unset. */
    public static function faceCaptureEnabled(): bool {
        $s = static::get('attendance');
        return $s ? (bool) ($s->config['face_capture'] ?? true) : true;
    }
}
