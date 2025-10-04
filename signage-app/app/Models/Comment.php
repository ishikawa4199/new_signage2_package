<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'position_id',
        'username',
        'content',
        'is_approved',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_approved' => 'boolean',
        ];
    }

    /**
     * このコメントが属するポジション
     */
    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    /**
     * 承認済みかどうか
     */
    public function isApproved(): bool
    {
        return $this->is_approved === true;
    }
}
