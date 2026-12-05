<?php

namespace App\Core\AuthRbac\Models;

use App\Core\AuthRbac\Enums\PasswordResetStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PasswordResetRequest extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'identifier',
        'note',
        'user_id',
        'status',
        'resolved_by',
        'resolved_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => PasswordResetStatus::Pending->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PasswordResetStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
