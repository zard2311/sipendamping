<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Hash;

class PasswordHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'password',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(User $user, string $hashedPassword): void
    {
        static::create([
            'user_id' => $user->id,
            'password' => $hashedPassword,
            'created_at' => now(),
        ]);

        // Pertahankan maksimal 5 riwayat terakhir per user
        $keepIds = static::where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(5)
            ->pluck('id');

        if ($keepIds->isNotEmpty()) {
            static::where('user_id', $user->id)
                ->whereNotIn('id', $keepIds)
                ->delete();
        }
    }

    public static function wasRecentlyUsed(User $user, string $plainPassword, int $limit = 5): bool
    {
        if (Hash::check($plainPassword, $user->password)) {
            return true;
        }

        $histories = static::where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        foreach ($histories as $history) {
            if (Hash::check($plainPassword, $history->password)) {
                return true;
            }
        }

        return false;
    }
}
