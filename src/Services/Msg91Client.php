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

    public function sendSms(string $mobile, string $flowId, array $variables = [], array $settings = []): array
    {
        $payload = [
            'template_id' => $flowId,
            'short_url' => '0',
            'recipients' => [
                array_merge(['mobiles' => $mobile], $variables),
            ],
        ];

        if (! empty($settings['sender_id'])) {
            $payload['sender'] = $settings['sender_id'];
        }

        return $this->client()->post('/flow/', $payload)->json() ?? [];
    }

    public function sendWhatsApp(string $mobile, string $templateName, array $components = [], array $settings = []): array
    {
        $template = [
            'name' => $templateName,
            'language' => [
                'code' => $settings['language_code'] ?? 'en',
                'policy' => 'deterministic',
            ],
            'to_and_components' => [
                [
                    'to' => [$mobile],
                    'components' => $components,
                ],
            ],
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