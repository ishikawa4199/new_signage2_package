<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Position extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'url_token',
        'status',
        'is_user_selectable',
        'display_duration',
        'last_activity_at',
        'heartbeat_interval',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        // URLトークンが設定されていない場合は自動生成
        static::creating(function ($position) {
            if (empty($position->url_token)) {
                $position->url_token = Str::random(32);
            }
        });
    }

    /**
     * このポジションで表示される広告
     */
    public function advertisements()
    {
        return $this->belongsToMany(Advertisement::class, 'advertisement_position')
            ->withPivot('display_order', 'is_active')
            ->withTimestamps()
            ->orderBy('advertisement_position.display_order');
    }

    /**
     * このポジションのコメント
     */
    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * 承認済みのコメント
     */
    public function approvedComments()
    {
        return $this->hasMany(Comment::class)->where('is_approved', true);
    }

    /**
     * アクティブかどうか
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * 非アクティブかどうか
     */
    public function isInactive(): bool
    {
        return $this->status === 'inactive';
    }

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'is_user_selectable' => 'boolean',
        ];
    }

    /**
     * ユーザーが選択可能なポジションを取得
     */
    public static function getUserSelectablePositions()
    {
        return self::where('is_user_selectable', true)
            ->where('status', 'active')
            ->get();
    }
}
