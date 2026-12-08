<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Folder extends Model
{
    use HasFactory;
    
    protected $table = 'folder';

    protected $fillable = [
        'user_id',
        'dir',
        'status'
    ];

    public function content()
    {
        return $this->hasMany(Content::class, 'folder_id');
    }
}
