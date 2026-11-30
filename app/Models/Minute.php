<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class Minute extends Model
{
    protected $fillable = ['meeting_id','content','status','created_by','approved_by','approved_at'];
    protected function casts(): array { return ['approved_at'=>'datetime']; }
    protected static function booted(): void
    {
        static::updating(function (self $minute) {
            if ($minute->getOriginal('status') === 'approved' && $minute->isDirty('content')) {
                throw new LogicException('Un compte rendu approuvé est figé.');
            }
        });
    }
    public function meeting(): BelongsTo { return $this->belongsTo(Meeting::class); }
}
