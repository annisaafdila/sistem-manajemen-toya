<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Schema;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'user_name',
        'user_role',
        'module',
        'action',
        'target_ref',
        'description',
        'obstacle',
        'ip_address',
    ];

    public static function record(
        string $module,
        string $action,
        string $description,
        ?string $targetRef = null
    ): void {
        try {
            if (! Schema::hasTable('activity_logs')) {
                return;
            }

            $user = Auth::user();

            self::create([
                'user_id' => $user?->id,
                'user_name' => $user?->name ?? 'Sistem / Pelanggan',
                'user_role' => $user?->role ?? 'system',
                'module' => $module,
                'action' => $action,
                'target_ref' => $targetRef,
                'description' => $description,
                'ip_address' => Request::ip(),
            ]);
        } catch (\Throwable) {
            // Jangan gagalkan transaksi utama jika pencatatan log terkendala
        }
    }
}
