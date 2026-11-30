<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SurveillanceReport extends Model
{
    use SoftDeletes;

    protected $fillable = ['user_id','type','description','latitude','longitude','photo_path','status','contact_hash','anonymized','validated_by','validated_at','validation_comment','submitted_at'];
    protected function casts(): array { return ['anonymized'=>'boolean','validated_at'=>'datetime','submitted_at'=>'datetime']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function validator(): BelongsTo { return $this->belongsTo(User::class,'validated_by'); }
}
