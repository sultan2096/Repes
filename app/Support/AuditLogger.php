<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    private const REDACTED_KEYS = ['password', 'password_confirmation', 'token', 'secret', 'code', 'content', 'body'];

    public static function record(string $action, ?Model $object = null, array $metadata = [], ?int $userId = null): AuditLog
    {
        $request = app()->bound('request') ? request() : null;

        foreach (self::REDACTED_KEYS as $key) {
            if (array_key_exists($key, $metadata)) {
                $metadata[$key] = '[redacted]';
            }
        }

        return AuditLog::create([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'object_type' => $object ? $object::class : null,
            'object_id' => $object?->getKey(),
            'ip' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 500) : null,
            'metadata' => $metadata ?: null,
        ]);
    }
}
