<?php

namespace Tekwing\Msg91Notifier\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Tekwing\Msg91Notifier\Facades\Msg91Notifier;
use Tekwing\Msg91Notifier\Models\Msg91Channel;
use Tekwing\Msg91Notifier\Models\NotificationTemplate;

class Msg91SettingsController extends Controller
{
    public function index(): View
    {
        $channels = Msg91Channel::with(['templates' => fn ($q) => $q->orderBy('event_key')])
            ->orderBy('id')
            ->get();

        $templates = NotificationTemplate::with('channelConfig')
            ->orderBy('channel')
            ->orderBy('event_key')
            ->get();

        $events = config('msg91-notifier.events', []);
        $hasAuthKey = ! empty(config('msg91-notifier.auth_key'));

        return view('msg91-notifier::index', compact('channels', 'templates', 'events', 'hasAuthKey'));
    }

    public function updateChannel(Request $request, Msg91Channel $channel): RedirectResponse
    {
        $validated = $request->validate([
            'is_enabled' => ['nullable', 'boolean'],
            'settings' => ['nullable', 'array'],
            'settings.*' => ['nullable', 'string', 'max:255'],
        ]);

        $existingSettings = $channel->settings ?? [];
        $updatedSettings = array_merge($existingSettings, $validated['settings'] ?? []);

        $channel->update([
            'is_enabled' => $request->boolean('is_enabled'),
            'settings' => $updatedSettings,
        ]);

        return back()->with('success', "{$channel->label} settings updated.");
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'channel' => ['required', Rule::in(['sms', 'whatsapp', 'email'])],
            'event_key' => ['required', 'string', 'max:100'],
            'custom_event_key' => ['nullable', 'string', 'max:100', 'alpha_dash'],
            'name' => ['required', 'string', 'max:150'],
            'msg91_template_id' => ['required', 'string', 'max:150'],
            'mapping_keys' => ['nullable', 'array'],
            'mapping_keys.*' => ['nullable', 'string', 'max:100'],
            'mapping_values' => ['nullable', 'array'],
            'mapping_values.*' => ['nullable', 'string', 'max:100'],
            'is_enabled' => ['nullable', 'boolean'],
        ]);

        $eventKey = $validated['event_key'] === '__custom__'
            ? trim((string) $validated['custom_event_key'])
            : $validated['event_key'];

        if ($eventKey === '') {
            return back()
                ->withErrors(['custom_event_key' => 'Please enter a custom event key.'])
                ->withInput();
        }

        $variableMapping = $this->buildVariableMapping(
            $validated['mapping_keys'] ?? [],
            $validated['mapping_values'] ?? []
        );

        NotificationTemplate::updateOrCreate(
            [
                'event_key' => $eventKey,
                'channel' => $validated['channel'],
            ],
            [
                'name' => $validated['name'],
                'msg91_template_id' => trim($validated['msg91_template_id']),
                'subject' => null,
                'variable_mapping' => $variableMapping,
                'is_enabled' => $request->boolean('is_enabled', true),
            ]
        );

        return back()->with('success', "Template saved for [{$eventKey}] on " . strtoupper($validated['channel']) . '.');
    }

    public function toggleTemplate(NotificationTemplate $template): RedirectResponse
    {
        $template->update([
            'is_enabled' => ! $template->is_enabled,
        ]);

        $state = $template->is_enabled ? 'enabled' : 'disabled';

        return back()->with('success', "Template \"{$template->name}\" {$state}.");
    }

    public function destroyTemplate(NotificationTemplate $template): RedirectResponse
    {
        $template->delete();

        return back()->with('success', 'Template deleted.');
    }

    public function sendTest(Request $request, NotificationTemplate $template): RedirectResponse
    {
        $rules = [
            'sample_data' => ['nullable', 'array'],
            'sample_data.*' => ['nullable', 'string', 'max:255'],
        ];

        if ($template->channel === 'email') {
            $rules['email'] = ['required', 'email'];
            $rules['name'] = ['nullable', 'string', 'max:100'];
        } else {
            $rules['phone'] = ['required', 'string', 'max:25'];
        }

        $validated = $request->validate($rules);

        $recipient = [
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'name' => $validated['name'] ?? 'Test User',
        ];

        $response = Msg91Notifier::sendTest(
            $template,
            $recipient,
            $validated['sample_data'] ?? []
        );

        return back()
            ->with('success', "Test request sent for \"{$template->name}\" (" . strtoupper($template->channel) . ').')
            ->with('test_response', $response);
    }

    protected function buildVariableMapping(array $keys, array $values): array
    {
        $mapping = [];

        foreach ($keys as $index => $templateVar) {
            $var = trim((string) $templateVar, " \t\n\r\0\x0B#{}");
            $dataKey = trim((string) ($values[$index] ?? ''));

            if ($var !== '' && $dataKey !== '') {
                $mapping[$var] = $dataKey;
            }
        }

        return $mapping;
    }
}