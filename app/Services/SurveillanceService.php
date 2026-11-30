<?php

namespace App\Services;

use App\Models\SurveillanceReport;
use App\Models\User;
use App\Support\AuditLogger;
use DomainException;

class SurveillanceService
{
    public function validateReport(SurveillanceReport $report, User $validator, ?string $comment = null): SurveillanceReport
    {
        if ($report->status !== 'pending') throw new DomainException('Ce signalement a déjà été traité.');
        $report->forceFill([
            'status'=>'validated', 'validated_by'=>$validator->id, 'validated_at'=>now(),
            'validation_comment'=>$comment, 'user_id'=>null, 'contact_hash'=>null, 'anonymized'=>true,
        ])->save();
        AuditLogger::record('surveillance.validated', $report, [], $validator->id);
        return $report;
    }

    public function reject(SurveillanceReport $report, User $validator, string $comment): SurveillanceReport
    {
        if (trim($comment) === '') throw new DomainException('Le motif est obligatoire.');
        if ($report->status !== 'pending') throw new DomainException('Ce signalement a déjà été traité.');
        $report->forceFill([
            'status'=>'rejected', 'validated_by'=>$validator->id, 'validated_at'=>now(),
            'validation_comment'=>$comment, 'user_id'=>null, 'contact_hash'=>null, 'anonymized'=>true,
        ])->save();
        AuditLogger::record('surveillance.rejected', $report, [], $validator->id);
        return $report;
    }
}
