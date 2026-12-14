<?php

namespace App\Models;

use Database\Factories\LineupPredictionCommentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['lineup_prediction_id', 'user_id', 'body'])]
class LineupPredictionComment extends Model
{
    /** @use HasFactory<LineupPredictionCommentFactory> */
    use HasFactory;

    public function lineupPrediction(): BelongsTo
    {
        return $this->belongsTo(LineupPrediction::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
