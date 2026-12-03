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

    public function triggerSms(string $eventKey, string|array $mobiles, array $data = []): array
    {
        return $this->dispatchForChannel(
            channel: 'sms',
            eventKey: $eventKey,
            recipient: ['phone' => $mobiles],
            data: $data
        );
    }

    public function triggerWhatsApp(string $eventKey, string|array $recipients, array $data = []): array
    {
        return $this->dispatchForChannel(
            channel: 'whatsapp',
            eventKey: $eventKey,
            recipient: ['phone' => $recipients],
            data: $data
        );
    }

    public function triggerEmail(string $eventKey, string $toEmail, string $toName = '', array $data = []): array
    {
        return $this->dispatchForChannel(
            channel: 'email',
            eventKey: $eventKey,
            recipient: [
                'email' => $toEmail,
                'name' => $toName,
            ],
            data: $data
        );
    }

    /**
     * Optional multi-channel helper: fires all active channels configured for an event.
     */
    public function trigger(string $eventKey, array $recipient, array $data = []): array
    {
        $enabledChannels = Msg91Channel::enabled()
            ->pluck('channel')
            ->all();

        if (empty($enabledChannels)) {
            return ['status' => 'skipped', 'reason' => 'All MSG91 channels are disabled.'];
        }

        $results = [];

        if (in_array('sms', $enabledChannels, true)) {
            $results['sms'] = $this->triggerSms($eventKey, $recipient['phone'] ?? '', $data);
        }

        if (in_array('whatsapp', $enabledChannels, true)) {
            $results['whatsapp'] = $this->triggerWhatsApp($eventKey, $recipient['phone'] ?? '', $data);
        }

        if (in_array('email', $enabledChannels, true)) {
            $results['email'] = $this->triggerEmail(
                $eventKey,
                (string) ($recipient['email'] ?? ''),
                (string) ($recipient['name'] ?? ''),
                $data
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

    protected function dispatchForChannel(
        string $channel,
        string $eventKey,
        array $recipient,
        array $data
    ): array {
        $channelConfig = Msg91Channel::where('channel', $channel)->first();

        if (! $channelConfig || ! $channelConfig->is_enabled) {
            return [
                'status' => 'skipped',
                'reason' => "Channel [{$channel}] is disabled.",
            ];
        }

        if (! $channelConfig->isReady()) {
            return [
                'status' => 'skipped',
                'reason' => "Channel [{$channel}] is enabled but missing required credentials.",
            ];
        }

        $template = NotificationTemplate::enabled()
            ->where('event_key', $eventKey)
            ->where('channel', $channel)
            ->first();

        if (! $template) {
            return [
                'status' => 'skipped',
                'reason' => "No active [{$channel}] template configured for event [{$eventKey}].",
            ];
        }

        return $this->dispatchTemplate($template, $recipient, $data, $channelConfig->settings ?? []);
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