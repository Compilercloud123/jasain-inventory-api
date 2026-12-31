<?php

namespace App\Services;

use Aws\Sqs\SqsClient;
use Illuminate\Support\Facades\Log;

class SQSService
{
    protected ?SqsClient $client = null;
    protected string $queueUrl;

    public function __construct()
    {
        $this->queueUrl = config('services.sqs.queue_url');
        $region = config('services.sqs.region', 'ap-southeast-3');
        $key = config('services.sqs.key');
        $secret = config('services.sqs.secret');

        $this->client = new SqsClient([
            'version' => 'latest',
            'region' => $region,
            'credentials' => [
                'key' => $key,
                'secret' => $secret,
            ],
        ]);
    }

    public function sendInventoryEvent(array $event): bool
    {
        try {
            $result = $this->client->sendMessage([
                'QueueUrl' => $this->queueUrl,
                'MessageBody' => json_encode([
                    'event_type' => 'inventory_updated',
                    'timestamp' => now()->toIso8601String(),
                    'data' => $event,
                ]),
                'MessageGroupId' => 'inventory-events',
            ]);

            Log::info('Inventory event sent to SQS', [
                'message_id' => $result->get('MessageId'),
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send inventory event to SQS', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
}
