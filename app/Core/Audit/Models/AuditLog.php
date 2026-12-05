<?php

namespace App\Core\Audit\Models;

use App\Core\Audit\Enums\AuditModule;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new LogicException('Catatan audit bersifat immutable dan tidak dapat diubah.');
        });

        static::deleting(static function (): never {
            throw new LogicException('Catatan audit bersifat immutable dan tidak dapat dihapus.');
        });
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'module',
        'action',
        'target_type',
        'target_id',
        'old_values',
        'new_values',
        'reason',
        'ip_address',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'module' => AuditModule::class,
            'target_id' => 'integer',
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
