<?php

namespace Tekwing\Msg91Notifier\Services;

use Tekwing\Msg91Notifier\Models\Msg91Channel;
use Tekwing\Msg91Notifier\Models\NotificationTemplate;
use Throwable;

class NotificationDispatcher
{
    public function __construct(protected Msg91Client $client) {}

    public function client(): Msg91Client
    {
        return $this->client;
    }

    public function trigger(string $eventKey, array $recipient, array $data = []): array
    {
        $enabledChannels = Msg91Channel::enabled()
            ->get()
            ->keyBy('channel');

        if ($enabledChannels->isEmpty()) {
            return ['status' => 'skipped', 'reason' => 'All MSG91 channels are disabled.'];
        }

        $templates = NotificationTemplate::enabled()
            ->where('event_key', $eventKey)
            ->whereIn('channel', $enabledChannels->keys())
            ->get();

        if ($templates->isEmpty()) {
            return ['status' => 'skipped', 'reason' => 'No active templates configured for this event.'];
        }

        $results = [];

        foreach ($templates as $template) {
            /** @var Msg91Channel $channelConfig */
            $channelConfig = $enabledChannels->get($template->channel);

            if (! $channelConfig->isReady()) {
                $results[$template->channel] = [
                    'status' => 'skipped',
                    'reason' => "Channel [{$template->channel}] is enabled but missing required credentials.",
                ];
                continue;
            }

            $results[$template->channel] = $this->dispatchTemplate(
                $template,
                $recipient,
                $data,
                $channelConfig->settings ?? []
            );
        }

        return $results;
    }

    public function sendTest(
        NotificationTemplate $template,
        array $recipient,
        array $sampleData = [],
        array $overrideSettings = []
    ): array {
        $channelSettings = $template->channelConfig?->settings ?? [];
        $settings = array_merge($channelSettings, $overrideSettings);

        return $this->dispatchTemplate($template, $recipient, $sampleData, $settings);
    }

    protected function dispatchTemplate(
        NotificationTemplate $template,
        array $recipient,
        array $data,
        array $settings
    ): array {
        $mappedVars = $this->mapVariables($template->variable_mapping ?? [], $data);

        try {
            return match ($template->channel) {
                'sms' => ! empty($recipient['phone'])
                    ? $this->client->sendSms(
                        $recipient['phone'],
                        $template->msg91_template_id,
                        $mappedVars,
                        $settings
                    )
                    : ['status' => 'skipped', 'reason' => 'Missing phone number'],

                'whatsapp' => ! empty($recipient['phone'])
                    ? $this->client->sendWhatsApp(
                        $recipient['phone'],
                        $template->msg91_template_id,
                        $this->formatWhatsAppComponents($mappedVars),
                        $settings
                    )
                    : ['status' => 'skipped', 'reason' => 'Missing phone number'],

                'email' => ! empty($recipient['email'])
                    ? $this->client->sendEmail(
                        (string) $recipient['email'],
                        (string) ($recipient['name'] ?? ''),
                        $template->msg91_template_id,
                        $mappedVars,
                        array_filter(
                            array_merge($settings, ['subject' => $template->subject]),
                            fn ($value) => $value !== null && $value !== ''
                        )
                    )
                    : ['status' => 'skipped', 'reason' => 'Missing email address'],

                default => ['status' => 'skipped', 'reason' => "Unsupported channel [{$template->channel}]."],
            };
        } catch (Throwable $e) {
            return [
                'status' => 'error',
                'message' => $e->getMessage(),
            ];
        }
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
            if (is_array($value) && isset($value['type'])) {
                $components[(string) $key] = $value;
                continue;
            }

            $components[(string) $key] = [
                'type' => 'text',
                'value' => (string) $value,
            ];
        }

        return $components;
    }
}