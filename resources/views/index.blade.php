<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>MSG91 Notification Settings</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
</head>
<body class="bg-gray-50 text-gray-900 antialiased min-h-screen">

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">MSG91 Notification Settings</h1>
            <p class="text-sm text-gray-500 mt-1">
                Enable channels, configure sender credentials, and map templates to application events.
            </p>
        </div>

        <div>
            @if($hasAuthKey)
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    MSG91 Auth Key Configured
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                    <span class="w-2 h-2 rounded-full bg-red-500"></span>
                    Missing MSG91_AUTH_KEY in .env
                </span>
            @endif
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg bg-red-50 border border-red-200 p-4 text-sm text-red-800">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- MSG91 API Test Response Output --}}
    @if(session('test_response'))
        <div class="rounded-lg bg-slate-900 text-slate-100 p-4 shadow">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-amber-400">MSG91 API Test Response</span>
            </div>
            <pre class="text-xs overflow-x-auto leading-relaxed">{{ json_encode(session('test_response'), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
        </div>
    @endif

    {{-- 1. Channels Grid --}}
    <section>
        <h2 class="text-lg font-semibold text-gray-900 mb-4">1. Notification Channels</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach($channels as $channel)
                <form method="POST" action="{{ route('admin.msg91.channels.update', $channel) }}"
                      class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 flex flex-col justify-between">
                    @csrf
                    @method('PUT')

                    <div>
                        <div class="flex items-start justify-between gap-2 mb-4">
                            <div>
                                <h3 class="text-base font-semibold text-gray-900">{{ $channel->label }}</h3>
                                <span class="text-xs uppercase tracking-wide text-gray-400">{{ $channel->channel }}</span>
                            </div>

                            {{-- Toggle Switch --}}
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="is_enabled" value="1" class="sr-only peer"
                                       {{ $channel->is_enabled ? 'checked' : '' }}>
                                <div class="w-11 h-6 bg-gray-200 rounded-full peer peer-checked:bg-indigo-600
                                            after:content-[''] after:absolute after:top-0.5 after:left-[2px]
                                            after:bg-white after:border-gray-300 after:border after:rounded-full
                                            after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full">
                                </div>
                            </label>
                        </div>

                        {{-- Readiness Status Badge --}}
                        <div class="mb-4">
                            @if($channel->isReady())
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">
                                    Ready
                                </span>
                            @elseif($channel->is_enabled)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
                                    Enabled — Missing Credentials
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">
                                    Disabled
                                </span>
                            @endif
                        </div>

                        {{-- Dynamic Channel Settings Inputs --}}
                        <div class="space-y-3">
                            @foreach(($channel->settings ?? []) as $settingKey => $settingValue)
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">
                                        {{ ucwords(str_replace('_', ' ', $settingKey)) }}
                                    </label>
                                    <input type="text"
                                           name="settings[{{ $settingKey }}]"
                                           value="{{ old("settings.{$settingKey}", $settingValue) }}"
                                           placeholder="Enter {{ str_replace('_', ' ', $settingKey) }}"
                                           class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t border-gray-100 flex items-center justify-between">
                        <span class="text-xs text-gray-500">
                            {{ $channel->templates->count() }} {{ Str::plural('template', $channel->templates->count()) }}
                        </span>
                        <button type="submit"
                                class="px-4 py-2 bg-gray-900 hover:bg-gray-800 text-white text-xs font-medium rounded-lg transition">
                            Save Channel
                        </button>
                    </div>
                </form>
            @endforeach
        </div>
    </section>

    {{-- 2. Create Template Form --}}
    <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-1">2. Add Channel Template</h2>
        <p class="text-xs text-gray-500 mb-5">
            Create a new template mapping for a channel and event. Use the Edit button in the table below to modify existing templates.
        </p>

        <form method="POST" action="{{ route('admin.msg91.templates.store') }}" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Channel *</label>
                    <select name="channel" id="template-channel" required
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @foreach($channels as $channel)
                            <option value="{{ $channel->channel }}" {{ old('channel') === $channel->channel ? 'selected' : '' }}>
                                {{ $channel->label }} ({{ strtoupper($channel->channel) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Event Trigger *</label>
                    <select name="event_key" id="event-key-select" required
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @foreach($events as $key => $label)
                            <option value="{{ $key }}" {{ old('event_key') === $key ? 'selected' : '' }}>
                                {{ $label }} ({{ $key }})
                            </option>
                        @endforeach
                        <option value="__custom__" {{ old('event_key') === '__custom__' ? 'selected' : '' }}>
                            + Custom Event Key...
                        </option>
                    </select>
                </div>

                <div id="custom-event-wrapper" class="{{ old('event_key') === '__custom__' ? '' : 'hidden' }}">
                    <label class="block text-xs font-medium text-gray-700 mb-1">Custom Event Key *</label>
                    <input type="text" name="custom_event_key" value="{{ old('custom_event_key') }}"
                           placeholder="e.g. payment_received"
                           class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Internal Template Name *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           placeholder="e.g. Order Confirmation SMS"
                           class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">MSG91 Template / Flow ID *</label>
                    <input type="text" name="msg91_template_id" value="{{ old('msg91_template_id') }}" required
                           placeholder="e.g. 65f1a2b3c4d5e6f7a8b9c0d1"
                           class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
            </div>

            {{-- Dynamic Variable Mapping Rows --}}
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-xs font-medium text-gray-700">
                        Variable Mapping <span class="text-gray-400 font-normal">(MSG91 Template Variable &rarr; App Data Key)</span>
                    </label>
                    <button type="button" id="add-mapping-row"
                            class="text-xs font-medium text-indigo-600 hover:text-indigo-800">
                        + Add Variable
                    </button>
                </div>

                <div id="mapping-rows" class="space-y-2">
                    <div class="grid grid-cols-12 gap-2 mapping-row">
                        <input type="text" name="mapping_keys[]" placeholder="MSG91 var (e.g. VAR1 or body_1)"
                               class="col-span-5 rounded-lg border-gray-300 text-sm shadow-sm">
                        <input type="text" name="mapping_values[]" placeholder="App payload key (e.g. customer_name)"
                               class="col-span-6 rounded-lg border-gray-300 text-sm shadow-sm">
                        <button type="button" onclick="this.closest('.mapping-row').remove()"
                                class="col-span-1 text-xs text-red-500 hover:text-red-700">
                            Remove
                        </button>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between pt-2">
                <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                    <input type="hidden" name="is_enabled" value="0">
                    <input type="checkbox" name="is_enabled" value="1" checked
                           class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    Enable template immediately
                </label>

                <button type="submit"
                        class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg shadow-sm transition">
                    Save Template
                </button>
            </div>
        </form>
    </section>

    {{-- 3. Configured Templates List --}}
    <section class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">3. Configured Templates</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-6 py-3 text-left">Channel</th>
                        <th class="px-6 py-3 text-left">Event Key</th>
                        <th class="px-6 py-3 text-left">Template &amp; MSG91 ID</th>
                        <th class="px-6 py-3 text-left">Variable Mapping</th>
                        <th class="px-6 py-3 text-left">Status</th>
                        <th class="px-6 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    @forelse($templates as $template)
                        <tr>
                            <td class="px-6 py-4 font-semibold uppercase text-xs text-gray-700">
                                {{ $template->channel }}
                            </td>
                            <td class="px-6 py-4 font-mono text-xs text-indigo-700">
                                {{ $template->event_key }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-medium text-gray-900">{{ $template->name }}</div>
                                <div class="text-xs font-mono text-gray-500">{{ $template->msg91_template_id }}</div>
                            </td>
                            <td class="px-6 py-4">
                                @if(!empty($template->variable_mapping))
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($template->variable_mapping as $var => $key)
                                            <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-700 font-mono text-xs">
                                                {{ $var }} &rarr; {{ $key }}
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400">Pass-through ($data)</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <form method="POST" action="{{ route('admin.msg91.templates.toggle', $template) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="px-2.5 py-1 rounded-full text-xs font-medium {{ $template->is_enabled ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                                        {{ $template->is_enabled ? 'Active' : 'Inactive' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-6 py-4 text-right space-x-2 whitespace-nowrap">
                                <button type="button"
                                        data-channel="{{ $template->channel }}"
                                        data-event-key="{{ $template->event_key }}"
                                        data-name="{{ $template->name }}"
                                        data-template-id="{{ $template->msg91_template_id }}"
                                        data-enabled="{{ $template->is_enabled ? '1' : '0' }}"
                                        data-mapping="{{ json_encode($template->variable_mapping ?? []) }}"
                                        onclick="openEditModal(this)"
                                        class="px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 text-xs font-medium">
                                    Edit
                                </button>

                                <button type="button"
                                        data-name="{{ $template->name }}"
                                        data-channel="{{ $template->channel }}"
                                        data-action="{{ route('admin.msg91.templates.test', $template) }}"
                                        data-mapping="{{ json_encode($template->variable_mapping ?? []) }}"
                                        onclick="openTestModal(this)"
                                        class="px-3 py-1.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 text-xs font-medium">
                                    Test Send
                                </button>

                                <form method="POST" action="{{ route('admin.msg91.templates.destroy', $template) }}"
                                      class="inline" onsubmit="return confirm('Delete this template?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-3 py-1.5 rounded-lg bg-red-50 text-red-700 hover:bg-red-100 text-xs font-medium">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-sm text-gray-500">
                                No templates configured yet. Add your first template above.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

{{-- Edit Template Modal --}}
<div id="edit-template-modal" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl max-w-2xl w-full p-6 shadow-xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 mb-4 border-b border-gray-100">
            <div>
                <h3 class="text-base font-semibold text-gray-900">Edit Template</h3>
                <p class="text-xs text-gray-500 mt-0.5">
                    Channel: <span id="edit-channel-badge" class="font-semibold uppercase text-gray-700"></span>
                    &bull; Event: <span id="edit-event-badge" class="font-mono text-indigo-700"></span>
                </p>
            </div>
            <button type="button" onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
        </div>

        <form method="POST" action="{{ route('admin.msg91.templates.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="channel" id="edit-channel-input">
            <input type="hidden" name="event_key" id="edit-event-input">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Internal Template Name *</label>
                    <input type="text" name="name" id="edit-name-input" required
                           class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">MSG91 Template / Flow ID *</label>
                    <input type="text" name="msg91_template_id" id="edit-template-id-input" required
                           class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
            </div>

            {{-- Dynamic Variable Mapping Rows in Modal --}}
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-xs font-medium text-gray-700">
                        Variable Mapping <span class="text-gray-400 font-normal">(MSG91 Variable &rarr; App Data Key)</span>
                    </label>
                    <button type="button" onclick="appendMappingRow('edit-mapping-rows')"
                            class="text-xs font-medium text-indigo-600 hover:text-indigo-800">
                        + Add Variable
                    </button>
                </div>

                <div id="edit-mapping-rows" class="space-y-2"></div>
            </div>

            <div class="flex items-center justify-between pt-4 border-t border-gray-100">
                <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                    <input type="hidden" name="is_enabled" value="0">
                    <input type="checkbox" name="is_enabled" id="edit-enabled-input" value="1"
                           class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    Template enabled
                </label>

                <div class="flex items-center gap-2">
                    <button type="button" onclick="closeEditModal()"
                            class="px-4 py-2 text-xs font-medium text-gray-600 hover:text-gray-800">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium rounded-lg shadow-sm transition">
                        Update Template
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Test Send Modal --}}
<div id="test-send-modal" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl max-w-md w-full p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 id="test-modal-title" class="text-base font-semibold text-gray-900">Send Test Notification</h3>
            <button type="button" onclick="closeTestModal()" class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
        </div>

        <form id="test-send-form" method="POST" class="space-y-4">
            @csrf

            <div id="test-phone-field">
                <label class="block text-xs font-medium text-gray-700 mb-1">Recipient Phone (with country code) *</label>
                <input type="text" name="phone" placeholder="e.g. 919876543210"
                       class="w-full rounded-lg border-gray-300 text-sm shadow-sm">
            </div>

            <div id="test-email-fields" class="hidden space-y-3">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Recipient Email *</label>
                    <input type="email" name="email" placeholder="test@example.com"
                           class="w-full rounded-lg border-gray-300 text-sm shadow-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Recipient Name</label>
                    <input type="text" name="name" value="Test User"
                           class="w-full rounded-lg border-gray-300 text-sm shadow-sm">
                </div>
            </div>

            <div id="test-sample-vars" class="space-y-2"></div>

            <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                <button type="button" onclick="closeTestModal()"
                        class="px-4 py-2 text-xs font-medium text-gray-600 hover:text-gray-800">
                    Cancel
                </button>
                <button type="submit"
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium rounded-lg">
                    Send Test Now
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const eventSelect = document.getElementById('event-key-select');
    const customEventWrapper = document.getElementById('custom-event-wrapper');

    eventSelect.addEventListener('change', () => {
        customEventWrapper.classList.toggle('hidden', eventSelect.value !== '__custom__');
    });

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function appendMappingRow(containerId, varKey = '', dataKey = '') {
        const container = document.getElementById(containerId);
        const row = document.createElement('div');
        row.className = 'grid grid-cols-12 gap-2 mapping-row';
        row.innerHTML = `
            <input type="text" name="mapping_keys[]" value="${escapeHtml(varKey)}" placeholder="MSG91 var (e.g. VAR1 or body_1)"
                   class="col-span-5 rounded-lg border-gray-300 text-sm shadow-sm">
            <input type="text" name="mapping_values[]" value="${escapeHtml(dataKey)}" placeholder="App payload key (e.g. customer_name)"
                   class="col-span-6 rounded-lg border-gray-300 text-sm shadow-sm">
            <button type="button" onclick="this.closest('.mapping-row').remove()"
                    class="col-span-1 text-xs text-red-500 hover:text-red-700">Remove</button>
        `;
        container.appendChild(row);
    }

    document.getElementById('add-mapping-row').addEventListener('click', () => {
        appendMappingRow('mapping-rows');
    });

    function openEditModal(button) {
        const modal = document.getElementById('edit-template-modal');
        const channel = button.dataset.channel;
        const eventKey = button.dataset.eventKey;
        const name = button.dataset.name;
        const templateId = button.dataset.templateId;
        const isEnabled = button.dataset.enabled === '1';
        const mapping = JSON.parse(button.dataset.mapping || '{}');

        document.getElementById('edit-channel-badge').textContent = channel;
        document.getElementById('edit-event-badge').textContent = eventKey;
        document.getElementById('edit-channel-input').value = channel;
        document.getElementById('edit-event-input').value = eventKey;
        document.getElementById('edit-name-input').value = name;
        document.getElementById('edit-template-id-input').value = templateId;
        document.getElementById('edit-enabled-input').checked = isEnabled;

        const rowsContainer = document.getElementById('edit-mapping-rows');
        rowsContainer.innerHTML = '';

        const entries = Object.entries(mapping);
        if (entries.length > 0) {
            entries.forEach(([varKey, dataKey]) => {
                appendMappingRow('edit-mapping-rows', varKey, dataKey);
            });
        } else {
            appendMappingRow('edit-mapping-rows');
        }

        modal.classList.remove('hidden');
    }

    function closeEditModal() {
        document.getElementById('edit-template-modal').classList.add('hidden');
    }

    function openTestModal(button) {
        const modal = document.getElementById('test-send-modal');
        const form = document.getElementById('test-send-form');
        const title = document.getElementById('test-modal-title');
        const phoneField = document.getElementById('test-phone-field');
        const emailFields = document.getElementById('test-email-fields');
        const varsContainer = document.getElementById('test-sample-vars');

        const name = button.dataset.name;
        const channel = button.dataset.channel;
        const action = button.dataset.action;
        const mapping = JSON.parse(button.dataset.mapping || '{}');

        title.textContent = `Test: ${name} (${channel.toUpperCase()})`;
        form.action = action;

        const isEmail = channel === 'email';
        phoneField.classList.toggle('hidden', isEmail);
        emailFields.classList.toggle('hidden', !isEmail);
        phoneField.querySelector('input').required = !isEmail;
        emailFields.querySelector('input[name="email"]').required = isEmail;

        varsContainer.innerHTML = '';
        const dataKeys = Object.values(mapping);

        if (dataKeys.length > 0) {
            const heading = document.createElement('p');
            heading.className = 'text-xs font-medium text-gray-700 pt-2';
            heading.textContent = 'Sample Variable Values';
            varsContainer.appendChild(heading);

            dataKeys.forEach((dataKey) => {
                const wrapper = document.createElement('div');
                wrapper.innerHTML = `
                    <label class="block text-xs text-gray-500 mb-1">${escapeHtml(dataKey)}</label>
                    <input type="text" name="sample_data[${escapeHtml(dataKey)}]" value="Sample ${escapeHtml(dataKey)}"
                           class="w-full rounded-lg border-gray-300 text-sm shadow-sm">
                `;
                varsContainer.appendChild(wrapper);
            });
        }

        modal.classList.remove('hidden');
    }

    function closeTestModal() {
        document.getElementById('test-send-modal').classList.add('hidden');
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeEditModal();
            closeTestModal();
        }
    });
</script>

</body>
</html>