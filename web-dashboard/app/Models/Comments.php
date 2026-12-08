<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Comments extends Model
{
    use HasFactory;

    protected $table = 'comments';

    protected $fillable = [
        'content_id',
        'user_id',
        'comment',
        'sentiment',
    ];

    /** Delete comment + its comment_votes atomically (no orphaned votes). */
    public function deleteWithDependents(): bool
    {
        return DB::transaction(function () {
            CommentVote::where('comment_id', $this->id)->delete();

            return $this->delete();
        });
    }

    public function content()
    {
        return $this->belongsTo(Content::class, 'content_id');
    }
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function votes()
    {
        return $this->hasMany(CommentVote::class, 'comment_id');
    }
}
