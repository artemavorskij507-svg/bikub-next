<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\RewardAdminAudit;
use App\Models\User;

final class RewardAdminAuditService
{
    private const SENSITIVE = ['card_number', 'barcode', 'image_url', 'image_path', 'media_url', 'note', 'password', 'secret', 'token', 'credential'];

    public function record(User $actor, string $action, string $entityType, int|string $entityId, array $before, array $after, string $reasonCode, ?string $internalNote, string $correlationId, ?string $idempotencyKey, array $requestContext = []): RewardAdminAudit
    {
        return RewardAdminAudit::create([
            'actor_id' => $actor->id, 'action' => $action, 'entity_type' => $entityType, 'entity_id' => (string) $entityId,
            'before_state' => $this->redact($before), 'after_state' => $this->redact($after), 'reason_code' => $reasonCode,
            'internal_note' => $internalNote, 'correlation_id' => $correlationId, 'idempotency_key' => $idempotencyKey,
            'request_context' => $this->redact($requestContext),
        ]);
    }

    private function redact(array $value): array
    {
        $clean = [];
        foreach ($value as $key => $item) {
            if (in_array(strtolower((string) $key), self::SENSITIVE, true)) continue;
            $clean[$key] = is_array($item) ? $this->redact($item) : $item;
        }
        return $clean;
    }
}
