<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $type
 * @property string $identifier_hash
 * @property string|null $identifier_label
 * @property string $reason
 * @property int $offense_count
 * @property bool $is_permanent
 * @property Carbon|null $banned_until
 * @property int|null $user_id
 * @property string|null $last_seen_ip
 * @property array<string, mixed>|null $metadata
 */
class SecurityBan extends Model
{
    use MassPrunable;

    public const TYPE_IP = 'ip';

    public const TYPE_DEVICE = 'device';

    public const TYPE_USER = 'user';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'type',
        'identifier_hash',
        'identifier_label',
        'reason',
        'offense_count',
        'is_permanent',
        'banned_until',
        'user_id',
        'last_seen_ip',
        'metadata',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'offense_count' => 'integer',
            'is_permanent' => 'boolean',
            'banned_until' => 'datetime',
            'user_id' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function isActive(): bool
    {
        return $this->is_permanent || ($this->banned_until !== null && $this->banned_until->isFuture());
    }

    /**
     * Prune expired temporary bans older than 30 days while retaining all permanent bans.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return static::where('is_permanent', false)
            ->whereNotNull('banned_until')
            ->where('banned_until', '<', now()->subDays(30));
    }
}
