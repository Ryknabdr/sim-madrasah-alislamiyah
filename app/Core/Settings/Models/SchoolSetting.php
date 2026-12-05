<?php

namespace App\Core\Settings\Models;

use App\Core\Settings\Enums\SettingGroup;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SchoolSetting extends Model
{
    public const CACHE_KEY = 'core.school_settings.all';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
        'group',
        'updated_by',
    ];

    protected static function booted(): void
    {
        $flushCache = static function (): void {
            Cache::forget(self::CACHE_KEY);
            DB::afterCommit(static function (): void {
                Cache::forget(self::CACHE_KEY);
            });
        };

        static::saved($flushCache);
        static::deleted($flushCache);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'group' => SettingGroup::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
