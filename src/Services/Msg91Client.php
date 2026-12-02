<?php

namespace Tekwing\Msg91Notifier\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class Msg91Client
{
    protected string $authKey;
    protected string $baseUrl;

    public function __construct()
    {
        $this->authKey = (string) config('msg91-notifier.auth_key', '');
        $this->baseUrl = rtrim((string) config('msg91-notifier.base_url', 'https://control.msg91.com/api/v5'), '/');
    }

    protected function client(): PendingRequest
    {
        return Http::withOptions([
            'verify' => (bool) config('msg91-notifier.verify_ssl', true),
        ])->withHeaders([
            'authkey' => $this->authKey,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])->baseUrl($this->baseUrl);
    }

    public function sendSms(string|array $mobiles, string $flowId, array $variables = [], array $settings = []): array
    {
        $numbers = is_array($mobiles)
            ? array_values(array_filter($mobiles, fn ($num) => filled($num)))
            : [trim((string) $mobiles)];

        $recipients = array_map(
            fn ($mobile) => array_merge(['mobiles' => (string) $mobile], $variables),
            $numbers
        );

        $payload = [
            'flow_id'    => $flowId,
            'recipients' => $recipients,
        ];

        if (! empty($settings['sender_id'])) {
            $payload['sender'] = $settings['sender_id'];
        }

        $response = $this->client()->post('https://control.msg91.com/api/v5/flow/', $payload);

        return $response->json() ?? [
            'http_status' => $response->status(),
            'raw_body'    => $response->body(),
        ];
    }

    /**
     * @param  string|array<int, array{to: array<int, string>, components: array<string, mixed>}>  $recipients
     */
    public function sendWhatsApp(
        string|array $recipients,
        string $templateName,
        array $components = [],
        array $settings = []
    ): array {
        $toAndComponents = is_array($recipients)
            ? $recipients
            : [[
                'to' => [$recipients],
                'components' => $components,
            ]];

        $template = [
            'name' => $templateName,
            'language' => [
                'code' => $settings['language_code'] ?? 'en',
                'policy' => 'deterministic',
            ],
            'to_and_components' => $toAndComponents,
        ];

        if (! empty($settings['namespace'])) {
            $template['namespace'] = $settings['namespace'];
        }

        $payload = [
            'integrated_number' => $settings['integrated_number'] ?? '',
            'content_type' => 'template',
            'payload' => [
                'messaging_product' => 'whatsapp',
                'type' => 'template',
                'template' => $template,
            ],
        ];

        $response = $this->client()->post('https://api.msg91.com/api/v5/whatsapp/whatsapp-outbound-message/bulk/', $payload);

        return $response->json() ?? [
            'http_status' => $response->status(),
            'raw_body'    => $response->body(),
        ];
    }

    public function sendEmail(string $toEmail, string $toName, string $templateId, array $variables = [], array $settings = []): array
    {
        $recipient = [
            'to' => [
                ['email' => $toEmail, 'name' => $toName],
            ],
        ];

        if (! empty($variables)) {
            $recipient['variables'] = $variables;
        }

        $payload = [
            'recipients' => [$recipient],
            'from' => [
                'email' => $settings['from_email'] ?? '',
                'name' => $settings['from_name'] ?? '',
            ],
            'template_id' => $templateId,
        ];

        if (! empty($settings['domain'])) {
            $payload['domain'] = $settings['domain'];
        }

        return $this->client()->post('/email/send', $payload)->json() ?? [];
    }
}