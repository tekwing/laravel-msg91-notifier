<?php

namespace Tekwing\Msg91Notifier\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class Msg91Client
{
    protected string $authKey;
    protected string $baseUrl;
    protected string $whatsappBaseUrl;

    public function __construct()
    {
        $this->authKey = (string) config('msg91-notifier.auth_key', '');
        $this->baseUrl = rtrim((string) config('msg91-notifier.base_url', 'https://control.msg91.com/api/v5'), '/');
        $this->whatsappBaseUrl = rtrim((string) config('msg91-notifier.whatsapp_base_url', 'https://api.msg91.com/api/v5'), '/');
    }

    protected function client(?string $baseUrl = null): PendingRequest
    {
        if (empty($this->authKey)) {
            throw new RuntimeException('MSG91 auth key is not configured. Set MSG91_AUTH_KEY in your .env file.');
        }

        return Http::withOptions([
            'verify' => (bool) config('msg91-notifier.verify_ssl', true),
        ])
            ->timeout((int) config('msg91-notifier.timeout', 10))
            ->connectTimeout((int) config('msg91-notifier.connect_timeout', 5))
            ->withHeaders([
                'authkey' => $this->authKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])
            ->baseUrl($baseUrl ?? $this->baseUrl);
    }

    public function sendSms(string|array $mobiles, string $templateId, array $variables = [], array $settings = []): array
    {
        $numbers = $this->normalizePhones($mobiles);

        if (empty($numbers)) {
            throw new InvalidArgumentException('At least one valid mobile number is required to send SMS.');
        }

        $recipients = array_map(
            fn (string $mobile) => array_merge(['mobiles' => $mobile], $variables),
            $numbers
        );

        $payload = [
            'template_id' => $templateId,
            'recipients' => $recipients,
        ];

        if (! empty($settings['sender_id'])) {
            $payload['sender'] = $settings['sender_id'];
        }

        $response = $this->client()->post('/flow', $payload);

        return $this->formatResponse($response);
    }

    /**
     * @param  string|array<int, string>|array<int, array{to: array<int, string>, components: array<string, mixed>}>  $recipients
     */
    public function sendWhatsApp(
        string|array $recipients,
        string $templateName,
        array $components = [],
        array $settings = []
    ): array {
        $toAndComponents = $this->normalizeWhatsAppRecipients($recipients, $components);

        if (empty($toAndComponents)) {
            throw new InvalidArgumentException('At least one valid WhatsApp recipient number is required.');
        }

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

        $response = $this->client($this->whatsappBaseUrl)->post('/whatsapp/whatsapp-outbound-message/bulk', $payload);

        return $this->formatResponse($response);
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

        if (! empty($settings['subject'])) {
            $payload['subject'] = $settings['subject'];
        }

        $response = $this->client()->post('/email/send', $payload);

        return $this->formatResponse($response);
    }

    protected function normalizePhones(string|array $mobiles): array
    {
        $list = is_array($mobiles) ? $mobiles : [$mobiles];

        return array_values(array_filter(
            array_map(fn ($num) => trim((string) $num), $list),
            fn (string $num) => $num !== ''
        ));
    }

    protected function normalizeWhatsAppRecipients(string|array $recipients, array $components): array
    {
        if (is_array($recipients) && isset($recipients[0]) && is_array($recipients[0]) && isset($recipients[0]['to'])) {
            return $recipients;
        }

        $numbers = $this->normalizePhones($recipients);

        if (empty($numbers)) {
            return [];
        }

        return [[
            'to' => $numbers,
            'components' => $components,
        ]];
    }

    protected function formatResponse(Response $response): array
    {
        return $response->json() ?? [
            'http_status' => $response->status(),
            'raw_body' => $response->body(),
        ];
    }
}