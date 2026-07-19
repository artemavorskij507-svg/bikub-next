<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\RewardAdminAudit;
use App\Models\User;

final class RewardAdminAuditService
{
    private const STATE_FIELDS = ['id','version','state','rules','created_by','submitted_by','submitted_at','approved_by','approved_at','activated_by','activated_at','retired_by','retired_at','effective_from'];
    private const CONTEXT_FIELDS = ['route','method','ip','user_agent'];
    private const SENSITIVE = ['password','token','api_token','secret','raw_notification_secret','card_number','barcode','image_url','media_path','storage_path','credential','authorization','cookie','csrf','private_key'];

    public function record(User $actor, string $action, string $entityType, int|string $entityId, array $before, array $after, string $reasonCode, ?string $internalNote, string $correlationId, ?string $idempotencyKey, array $requestContext = []): RewardAdminAudit
    {
        if ($this->containsSensitive($internalNote ?? '')) throw new RewardPolicyLifecycleException('AUDIT_NOTE_SENSITIVE_CONTENT');
        return RewardAdminAudit::create(['actor_id' => $actor->id, 'action' => $action, 'entity_type' => $entityType, 'entity_id' => (string) $entityId, 'before_state' => $this->safe($before, self::STATE_FIELDS), 'after_state' => $this->safe($after, self::STATE_FIELDS), 'reason_code' => $reasonCode, 'internal_note' => $internalNote, 'correlation_id' => $correlationId, 'idempotency_key' => $idempotencyKey, 'request_context' => $this->safe($requestContext, self::CONTEXT_FIELDS)]);
    }

    private function safe(array $value, array $allowed): array
    {
        $clean = [];
        foreach ($value as $key => $item) {
            if (! in_array((string) $key, $allowed, true) || $this->sensitiveKey((string) $key)) continue;
            $clean[$key] = is_array($item) ? $this->nested($item) : $item;
        }
        return $clean;
    }
    private function nested(array $value): array
    {
        $clean = []; foreach ($value as $key => $item) { if ($this->sensitiveKey((string) $key)) continue; $clean[$key] = is_array($item) ? $this->nested($item) : $item; } return $clean;
    }
    private function sensitiveKey(string $key): bool { $key = strtolower($key); foreach (self::SENSITIVE as $sensitive) if (str_contains($key, $sensitive)) return true; return false; }
    private function containsSensitive(string $note): bool { return (bool) preg_match('/(password|token|secret|card[_ -]?number|barcode|authorization|cookie|csrf|private[_ -]?key)/i', $note); }
}
