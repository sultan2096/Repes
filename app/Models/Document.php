<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use SoftDeletes;

    protected $fillable = ['title','category','visibility','file_path','original_name','mime_type','size','current_version','status','uploaded_by','metadata'];
    protected function casts(): array { return ['metadata'=>'array']; }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class,'uploaded_by'); }
    public function versions(): HasMany { return $this->hasMany(DocumentVersion::class); }
    public function canBeReadBy(User $user): bool
    {
        if ($this->visibility === 'public') return true;
        if ($this->visibility === 'parliamentary') return $user->hasPermission('documents.parliamentary');
        return $user->hasPermission('documents.internal');
    }
}
