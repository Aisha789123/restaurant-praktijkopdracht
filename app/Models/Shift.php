<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Een dienst: deze medewerker werkt op deze dag
#[Fillable(['user_id', 'date'])]
class Shift extends Model
{
    /**
     * De medewerker van deze dienst.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
