<?php

namespace Alejandro\LoggerDb\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;

class ProcessLog extends Model
{
    protected $table = 'process_logs';

    protected $fillable = [
        'process_type', 'process_id', 'level', 'step', 'message', 'context',
        'outcome', 'error_code', 'actor_type', 'actor_id', 'correlation_id',
    ];

    protected $casts = [
        'context' => 'array',
        'outcome' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::created(function (ProcessLog $log) {
            // Config
            $cfg = config('loggerdb.alerts');

            if (!$cfg['enabled']) {
                return;
            }

            $levels = array_map('strtolower', (array) ($cfg['levels'] ?? []));
            $isLevelToAlert = in_array(strtolower((string)$log->level), $levels, true);
            $isOutcomeFalse = ($cfg['alert_on_outcome_false'] ?? true) && ($log->outcome === false);

            if (!($isLevelToAlert || $isOutcomeFalse)) {
                return;
            }

            $emails = (array) ($cfg['emails'] ?? []);
            if (empty($emails)) {
                return;
            }

            // De-duplicación
            $ttl = (int) ($cfg['dedup_seconds'] ?? 60);
            $fingerprint = sha1(implode('|', [
                (string)$log->process_type,
                (string)$log->process_id,
                (string)$log->step,
                (string)$log->level,
                (string)$log->message,
            ]));

            if (!Cache::add('loggerdb:alert:'.$fingerprint, 1, $ttl)) {
                return; // recently sent
            }

            $subject = sprintf(
                '[ALERT][%s] %s:%s — %s',
                strtoupper((string)$log->level),
                (string)$log->process_type,
                (string)$log->process_id,
                (string)($log->step ?? 'event')
            );

            $context = $log->context ?? [];
            $contextJson = json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            if (is_string($contextJson) && strlen($contextJson) > 8000) {
                $contextJson = substr($contextJson, 0, 8000) . '... [truncated]';
            }

            $lines = [
                'Process Type: ' . (string)$log->process_type,
                'Process ID:   ' . (string)$log->process_id,
                'Level:        ' . strtoupper((string)$log->level),
                'Step:         ' . (string)($log->step ?? '-'),
                'Outcome:      ' . (is_null($log->outcome) ? 'n/a' : (($log->outcome === true) ? 'true' : 'false')),
                'Error Code:   ' . (string)($log->error_code ?? '-'),
                'Actor:        ' . trim(((string)($log->actor_type ?? '-')) . ' ' . ((string)($log->actor_id ?? ''))),
                'Correlation:  ' . (string)($log->correlation_id ?? '-'),
                '',
                'Message:',
                (string)$log->message,
                '',
                'Context:',
                (string)$contextJson,
                '',
                'Occurred At:  ' . optional($log->created_at)->toDateTimeString(),
            ];

            $body = implode("\n", $lines);

            foreach ($emails as $recipient) {
                Mail::raw($body, function ($message) use ($recipient, $subject) {
                    $message->to($recipient)->subject($subject);
                });
            }
        });
    }
}
