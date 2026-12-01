<?php

namespace YourVendor\Msg91Notifier\Services;

use YourVendor\Msg91Notifier\Models\NotificationTemplate;

class NotificationDispatcher
{
    public function __construct(protected Msg91Client $client) {}

    /**
     * Trigger notifications for a given event if enabled in the admin panel.
     *
     * @param string $eventKey e.g. 'order_confirmed'
     * @param array $recipient ['phone' => '919876543210', 'email' => 'john@example.com', 'name' => 'John']
     * @param array $data ['user_name' => 'John', 'order_id' => '#1024']
     */
    public function trigger(string $eventKey, array $recipient, array $data = []): array
    {
        // Fetch ONLY enabled templates for this event
        $templates = NotificationTemplate::where('event_key', $eventKey)
            ->where('is_enabled', true)
            ->get();

        if ($templates->isEmpty()) {
            return ['status' => 'skipped', 'reason' => 'No active templates configured for this event.'];
        }

        $results = [];

        foreach ($templates as $template) {
            $mappedVars = $this->mapVariables($template->variable_mapping ?? [], $data);

            $results[$template->channel] = match ($template->channel) {
                'sms' => !empty($recipient['phone']) 
                    ? $this->client->sendSms($recipient['phone'], $template->msg91_template_id, $mappedVars)
                    : 'Missing phone number',

                'whatsapp' => !empty($recipient['phone']) 
                    ? $this->client->sendWhatsApp($recipient['phone'], $template->msg91_template_id, $this->formatWhatsAppComponents($mappedVars))
                    : 'Missing phone number',

                'email' => !empty($recipient['email']) 
                    ? $this->client->sendEmail($recipient['email'], $recipient['name'] ?? '', $template->msg91_template_id, $mappedVars)
                    : 'Missing email address',
            };
        }

        return $results;
    }

    protected function mapVariables(array $mapping, array $data): array
    {
        if (empty($mapping)) {
            return $data;
        }

        $result = [];
        foreach ($mapping as $msg91Var => $appDataKey) {
            $result[$msg91Var] = $data[$appDataKey] ?? '';
        }
        return $result;
    }

    protected function formatWhatsAppComponents(array $mappedVars): array
    {
        $components = [];
        foreach ($mappedVars as $key => $value) {
            $components[$key] = ['type' => 'text', 'value' => (string) $value];
        }
        return $components;
    }
}