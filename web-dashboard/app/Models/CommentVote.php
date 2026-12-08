<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommentVote extends Model
{
    use HasFactory;

    protected $table = 'comment_votes';

    protected $fillable = [
        'comment_id',
        'user_id',
        'vote',
    ];

    public function comment()
    {
        return $this->belongsTo(Comments::class, 'comment_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
