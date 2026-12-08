<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Models\Comments;
use App\Models\CommentVote;
use App\Models\Likes;
use App\Models\Votes;
use App\Models\CommunityMember;

class Content extends Model
{
    use HasFactory;

    protected $table = 'content';

    protected $fillable = [
        'user_id',
        'categories_id',
        'title',
        'type',
        'media',
        'content',
        'content_type',
        'folder_id',
        'sentiment',
        'tags',
        'moderation_status',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function categories()
    {
        return $this->belongsTo(Categories::class, 'categories_id');
    }

    public function folder()
    {
        return $this->belongsTo(Folder::class, 'folder_id');
    }

    public function comments()
    {
        return $this->hasMany(Comments::class, 'content_id');
    }

    public function likes()
    {
        return $this->hasMany(Likes::class, 'content_id');
    }

    public function votes()
    {
        return $this->hasMany(Votes::class, 'content_id');
    }

    public function members()
    {
        return $this->hasMany(CommunityMember::class, 'content_id');
    }

    /** Exclude content hidden by moderation (feeds/forum/profile public API). */
    public function scopeNotHidden($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('moderation_status')
              ->orWhere('moderation_status', '!=', 'hidden');
        });
    }

    /** Moderation review queue: negative sentiment, not yet handled. */
    public function scopeNegativeSentiment($query)
    {
        return $query->where(DB::raw('LOWER(COALESCE(sentiment, \'\'))'), 'negative');
    }

    /** Delete content + all dependents (likes, votes, comments, comment_votes) in one transaction. */
    public function deleteWithDependents(): bool
    {
        return DB::transaction(function () {
            $commentIds = Comments::where('content_id', $this->id)->pluck('id');

            CommentVote::whereIn('comment_id', $commentIds)->delete();
            Likes::where('content_id', $this->id)->delete();
            Votes::where('content_id', $this->id)->delete();
            Comments::where('content_id', $this->id)->delete();

            return $this->delete();
        });
    }

    /**
     * Computed `rating` for ranking: engagement (forum: votes; feeds: likes)
     * + comment count + sentiment bonus (post +3/-3, each comment +1/-1).
     * Computed in SQL so it's always fresh. $type: 'forum' | 'feeds'.
     */
    public function scopeWithRating($query, string $type)
    {
        $engagement = $type === 'forum'
            ? '(SELECT COALESCE(SUM(CASE WHEN v.vote = 1 THEN 1 WHEN v.vote = -1 THEN -1 ELSE 0 END), 0)
                  FROM votes v WHERE v.content_id = content.id)'
            : '(SELECT COUNT(*) FROM likes l WHERE l.content_id = content.id)';

        $rating = "(
            $engagement
            + (SELECT COUNT(*) FROM comments c WHERE c.content_id = content.id)
            + (CASE LOWER(COALESCE(content.sentiment, ''))
                    WHEN 'positive' THEN 5 WHEN 'negative' THEN -5 ELSE 0 END)
            + (SELECT COALESCE(SUM(CASE LOWER(COALESCE(c.sentiment, ''))
                    WHEN 'positive' THEN 1 WHEN 'negative' THEN -1 ELSE 0 END), 0)
                  FROM comments c WHERE c.content_id = content.id)
        )";

        return $query->select('content.*')->selectRaw("$rating as rating");
    }
}
