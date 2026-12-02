<?php

namespace Tekwing\Msg91Notifier\Services;

use Tekwing\Msg91Notifier\Models\NotificationTemplate;
use Throwable;

class NotificationDispatcher
{
    public function __construct(protected Msg91Client $client) {}

    public function trigger(string $eventKey, array $recipient, array $data = []): array
    {
        $templates = NotificationTemplate::where('event_key', $eventKey)
            ->where('is_enabled', true)
            ->get();

        if ($templates->isEmpty()) {
            return [
                'status' => 'skipped',
                'reason' => 'No active templates configured for this event.',
            ];
        }

        $results = [];

        foreach ($templates as $template) {
            $mappedVars = $this->mapVariables($template->variable_mapping ?? [], $data);

            try {
                $results[$template->channel] = match ($template->channel) {
                    'sms' => ! empty($recipient['phone'])
                        ? $this->client->sendSms((string) $recipient['phone'], $template->msg91_template_id, $mappedVars)
                        : ['status' => 'skipped', 'reason' => 'Missing phone number'],

                    'whatsapp' => ! empty($recipient['phone'])
                        ? $this->client->sendWhatsApp(
                            (string) $recipient['phone'],
                            $template->msg91_template_id,
                            $this->formatWhatsAppComponents($mappedVars)
                        )
                        : ['status' => 'skipped', 'reason' => 'Missing phone number'],

                    'email' => ! empty($recipient['email'])
                        ? $this->client->sendEmail(
                            (string) $recipient['email'],
                            (string) ($recipient['name'] ?? ''),
                            $template->msg91_template_id,
                            $mappedVars,
                            $template->subject
                        )
                        : ['status' => 'skipped', 'reason' => 'Missing email address'],
                };
            } catch (Throwable $e) {
                $results[$template->channel] = [
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    protected function mapVariables(array $mapping, array $data): array
    {
        if (empty($mapping)) {
            return $data;
        }

        $mapped = [];

        foreach ($mapping as $templateVar => $dataKey) {
            $mapped[(string) $templateVar] = data_get($data, (string) $dataKey, '');
        }

        return $mapped;
    }

    protected function formatWhatsAppComponents(array $mappedVars): array
    {
        $components = [];

        foreach ($mappedVars as $key => $value) {
            $components[(string) $key] = [
                'type' => 'text',
                'value' => (string) $value,
            ];
        }

        return $components;
    }
}