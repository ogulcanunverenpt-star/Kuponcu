<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['blog_post_id', 'user_id', 'type'])]
class BlogReaction extends Model
{
    public const LIKE = 'like';

    public const DISLIKE = 'dislike';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
