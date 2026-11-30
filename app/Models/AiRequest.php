<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiRequest extends Model
{
    protected $fillable = ['user_id','feature','provider','model','status','input_hash','input_summary','output_text','sources','validated_by','validated_at'];
    protected function casts(): array { return ['sources'=>'array','validated_at'=>'datetime']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function validator(): BelongsTo { return $this->belongsTo(User::class,'validated_by'); }
}
