<?php

namespace aledaas\LoggerDb\Services;

use aledaas\LoggerDb\Models\ProcessLog;

class DbLogger
{
    /**
     * Log genérico en base de datos.
     *
     * @param string      $processType   Nombre del proceso (ej: 'onboarding_topii', 'payout_webhook')
     * @param string|null $processId     ID de la instancia del proceso/correlation_id (verificationId, paymentId, etc.)
     * @param string      $level         'info' | 'warning' | 'error' | 'debug'
     * @param string      $message       Mensaje legible
     * @param string|null $step          Paso del flujo (ej: 'webhook_received', 'user_updated')
     * @param array       $context       Datos extra (request/response, ids, etc.)
     * @param bool|null   $outcome       Resultado del paso (true/false), null si no aplica
     * @param string|null $errorCode     Código de error interno (p. ej., 'WEBHOOK_SEND_ERROR')
     * @param string|null $actorType     Tipo de actor (p.ej., 'job' | 'webhook' | 'system' | 'user')
     * @param string|null $actorId       Identificador del actor (clase del job, user_id, etc.)
     * @param string|null $correlationId Identificador de correlación cross-component
     */
    public function log(
        string $processType,
        ?string $processId,
        string $level,
        string $message,
        ?string $step = null,
        array $context = [],
        ?bool $outcome = null,
        ?string $errorCode = null,
        ?string $actorType = null,
        ?string $actorId = null,
        ?string $correlationId = null
    ): void {
        $context = $this->sanitizeContext($context);

        ProcessLog::create([
            'process_type'   => $processType,
            'process_id'     => (string) $processId,
            'level'          => $level,
            'message'        => $message,
            'step'           => $step,
            'context'        => $context,
            'outcome'        => $outcome,
            'error_code'     => $errorCode,
            'actor_type'     => $actorType,
            'actor_id'       => $actorId,
            'correlation_id' => $correlationId,
        ]);
    }

    public function info(string $processType, ?string $processId, string $message, ?string $step = null, array $context = [], ?bool $outcome = null): void
    {
        $this->log($processType, $processId, 'info', $message, $step, $context, $outcome);
    }

    public function warning(string $processType, ?string $processId, string $message, ?string $step = null, array $context = [], ?bool $outcome = null): void
    {
        $this->log($processType, $processId, 'warning', $message, $step, $context, $outcome);
    }

    public function error(string $processType, ?string $processId, string $message, ?string $step = null, array $context = [], ?string $errorCode = null): void
    {
        $this->log($processType, $processId, 'error', $message, $step, $context, false, $errorCode);
    }

    public function started(string $processType, ?string $processId, string $step = 'started', array $context = []): void
    {
        $this->info($processType, $processId, 'Process started', $step, $context, null);
    }

    public function succeeded(string $processType, ?string $processId, string $step = 'succeeded', array $context = []): void
    {
        $this->info($processType, $processId, 'Process succeeded', $step, $context, true);
    }

    public function failed(string $processType, ?string $processId, string $step = 'failed', array $context = [], ?string $errorCode = null): void
    {
        $this->error($processType, $processId, 'Process failed', $step, $context, $errorCode);
    }

    private function sanitizeContext(array $context): array
    {
        $block = (array) (config('loggerdb.sanitize.block_keys') ?? []);
        $truncateAt = (int) (config('loggerdb.sanitize.truncate_at') ?? 5000);

        // Block sensitive keys
        $lower = array_change_key_case($context, CASE_LOWER);
        foreach ($block as $key) {
            if (array_key_exists($key, $lower)) {
                $context[$key] = '***';
            }
        }

        // Truncate large strings
        array_walk_recursive($context, function (&$v) use ($truncateAt) {
            if (is_string($v) && strlen($v) > $truncateAt) {
                $v = substr($v, 0, $truncateAt) . '... [truncated]';
            }
        });

        return $context;
    }
}
