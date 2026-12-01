<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AvancementAttachment extends Model
{
    protected $fillable = ['avancement_id', 'path', 'original_name', 'mime', 'size', 'uploaded_by'];

    public function avancement(): BelongsTo
    {
        return $this->belongsTo(Avancement::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
