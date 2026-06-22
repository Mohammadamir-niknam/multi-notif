<?php

namespace MultiNotif\Support;

use MultiNotif\Domain\Logs\DeliveryLogRepository;

if (! defined('ABSPATH')) exit;

class DeliveryTracker
{
    private DeliveryLogRepository $repo;

    public function __construct(?DeliveryLogRepository $repo = null)
    {
        $this->repo = $repo ?: new DeliveryLogRepository();
    }

    public function logAttempt(string $context, int $refId, string $destination, array $payload, array $response): int
    {
        $ok = !empty($response['ok']);
        return $this->repo->add([
            'context' => $context,
            'reference_id' => $refId,
            'destination' => $destination,
            'provider' => 'bale',
            'payload' => $payload,
            'response' => $response,
            'status' => $ok ? 'sent' : 'failed',
            'error_code' => $ok ? '' : (string)($response['error_code'] ?? 'api_error'),
            'error_message' => $ok ? '' : (string)($response['description'] ?? 'Unknown error'),
        ]);
    }
}
