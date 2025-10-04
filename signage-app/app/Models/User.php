<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_type',
        'name',
        'furigana',
        'student_number',
        'company_name',
        'email',
        'payment_location',
    ];

    /**
     * ユーザーが持つ広告掲載物
     */
    public function advertisements()
    {
        return $this->hasMany(Advertisement::class);
    }

    /**
     * 学生かどうか
     */
    public function isStudent(): bool
    {
        return $this->user_type === 'student';
    }

    /**
     * 企業かどうか
     */
    public function isCompany(): bool
    {
        return $this->user_type === 'company';
    }
}
