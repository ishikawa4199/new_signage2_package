<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Advertisement extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'name',
        'content_type',
        'file_type',
        'file_path',
        'layout_image',
        'layout_video',
        'layout_location',
        'layout_comment',
        'layout_type',
        'layout_qr_data',
        'text_align',
        'custom_display_duration',
        'approval_status',
        'rejection_reason',
        'approved_at',
        'is_scheduled',
        'scheduled_start_at',
        'scheduled_end_at',
        'scheduled_play_count',
        'actual_play_count',
        'scheduled_positions',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'scheduled_start_at' => 'datetime',
            'scheduled_end_at' => 'datetime',
            'scheduled_positions' => 'array',
            'is_scheduled' => 'boolean',
        ];
    }

    /**
     * 広告を作成したユーザー
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * この広告が表示されるポジション
     */
    public function positions()
    {
        return $this->belongsToMany(Position::class, 'advertisement_position')
            ->withPivot('display_order', 'is_active')
            ->withTimestamps()
            ->orderBy('advertisement_position.display_order');
    }

    /**
     * 承認済みかどうか
     */
    public function isApproved(): bool
    {
        return $this->approval_status === 'approved';
    }

    /**
     * 承認待ちかどうか
     */
    public function isPending(): bool
    {
        return $this->approval_status === 'pending';
    }

    /**
     * 却下されているかどうか
     */
    public function isRejected(): bool
    {
        return $this->approval_status === 'rejected';
    }

    /**
     * アップロードタイプかどうか
     */
    public function isUploadType(): bool
    {
        return $this->content_type === 'upload';
    }

    /**
     * レイアウトタイプかどうか
     */
    public function isLayoutType(): bool
    {
        return $this->content_type === 'layout';
    }
}
