<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeetingParticipant extends Model
{
    protected $fillable = ['meeting_id','user_id','partner_id','email','role','attended'];
    protected function casts(): array { return ['attended'=>'boolean']; }
    public function meeting(): BelongsTo { return $this->belongsTo(Meeting::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function partner(): BelongsTo { return $this->belongsTo(Partner::class); }
}
