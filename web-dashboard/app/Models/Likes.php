<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Likes extends Model
{
    use HasFactory;

    protected $table = 'likes';

    protected $fillable = [
        'content_id',
        'user_id'
    ];
    
    public function content()
    {
        return $this->belongsTo(Content::class, 'content_id');
    }
}
