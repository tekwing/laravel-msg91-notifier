<?php

namespace YourVendor\Msg91Notifier\Services;

use Illuminate\Support\Facades\Http;

class Msg91Client
{
    protected string $authKey;
    protected string $baseUrl;

    public function __construct()
    {
        $this->authKey = config('msg91-notifier.auth_key');
        $this->baseUrl = config('msg91-notifier.base_url');
    }

    protected function client()
    {
        return Http::withHeaders([
            'authkey' => $this->authKey,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])->baseUrl($this->baseUrl);
    }

    public function sendSms(string $mobile, string $flowId, array $variables = []): array
    {
        $payload = [
            'template_id' => $flowId,
            'short_url' => '0',
            'recipients' => [
                array_merge(['mobiles' => $mobile], $variables)
            ]
        ];

        return $this->client()->post('/flow/', $payload)->json();
    }

    public function sendWhatsApp(string $mobile, string $templateName, array $components = []): array
    {
        $payload = [
            'integrated_number' => config('msg91-notifier.defaults.whatsapp_integrated_number'),
            'content_type' => 'template',
            'payload' => [
                'messaging_product' => 'whatsapp',
                'type' => 'template',
                'template' => [
                    'name' => $templateName,
                    'language' => ['code' => 'en', 'policy' => 'deterministic'],
                    'to_and_components' => [
                        [
                            'to' => [$mobile],
                            'components' => $components,
                        ]
                    ]
                ]
            ]
        ];

        return $this->client()->post('/whatsapp/whatsapp-outbound-message/bulk/', $payload)->json();
    }

    public function sendEmail(string $toEmail, string $toName, string $templateId, array $variables = []): array
    {
        $payload = [
            'recipients' => [
                [
                    'to' => [['email' => $toEmail, 'name' => $toName]],
                    'variables' => $variables,
                ]
            ],
            'from' => [
                'email' => config('msg91-notifier.defaults.email_from'),
                'name' => config('msg91-notifier.defaults.email_from_name'),
            ],
            'template_id' => $templateId,
        ];

        return $this->client()->post('/email/send', $payload)->json();
    }
}