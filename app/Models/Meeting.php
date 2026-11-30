<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Meeting extends Model
{
    protected $fillable = ['title','type','starts_at','location','agenda','status','organizer_id'];
    protected function casts(): array { return ['starts_at'=>'datetime']; }
    public function organizer(): BelongsTo { return $this->belongsTo(User::class,'organizer_id'); }
    public function participants(): HasMany { return $this->hasMany(MeetingParticipant::class); }
    public function minutes(): HasOne { return $this->hasOne(Minute::class); }
    public function actions(): HasMany { return $this->hasMany(MeetingAction::class); }
}
