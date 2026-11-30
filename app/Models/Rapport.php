<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class Rapport extends Model
{
    protected $fillable = [
        'programme_id', 'report_template_id', 'type', 'title', 'period_start', 'period_end',
        'file_pdf', 'file_excel', 'file_word', 'generated_by', 'generated_at', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'generated_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $report) {
            if ($report->getOriginal('generated_at') !== null) {
                throw new LogicException('Un rapport généré est figé et ne peut plus être modifié.');
            }
        });
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ReportTemplate::class, 'report_template_id');
    }
}
