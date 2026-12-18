@php
    $t = fn (string $key): string => __("support::widget.{$key}", [], $locale);
    $color = preg_match('/^#[0-9a-fA-F]{6}$/', (string) config('support.widget.primary_color')) ? config('support.widget.primary_color') : '#0f766e';
    $side = config('support.widget.position') === 'bottom-left' ? 'left' : 'right';
    $label = config('support.widget.label') ?: $t('Support');
    $logo = (string) config('support.widget.logo_url');
    $logo = preg_match('#^(https://|/(?!/))#', $logo) ? $logo : null;
    $states = ['new' => 'New', 'assigned' => 'Assigned', 'in_progress' => 'In progress', 'waiting_customer' => 'Waiting for your answer', 'waiting_internal' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed'];
@endphp
<div class="ssw" style="--ssw-color: {{ $color }}">
    @if ($enabled)
        <style>
            .ssw, .ssw * { box-sizing: border-box; font-family: system-ui, sans-serif; }
            .ssw-fab { position: fixed; bottom: 1rem; z-index: 2147483000; }
            .ssw button, .ssw input, .ssw select, .ssw textarea { font: inherit; }
            .ssw-btn { background: var(--ssw-color); color: #fff; border: 0; border-radius: .5rem; padding: .6rem 1rem; cursor: pointer; }
            .ssw-btn[disabled] { opacity: .6; cursor: wait; }
            .ssw-link { background: none; border: 0; color: var(--ssw-color); cursor: pointer; padding: .25rem; text-decoration: underline; }
            .ssw-backdrop { position: fixed; inset: 0; background: rgb(0 0 0 / .35); z-index: 2147483001; }
            .ssw-panel { position: fixed; top: 0; bottom: 0; width: min(28rem, 100%); background: #fff; color: #111827; overflow-y: auto; padding: 1rem; font-size: .9rem; z-index: 2147483002; }
            .ssw-row { display: flex; gap: .5rem; align-items: center; justify-content: space-between; flex-wrap: wrap; }
            .ssw label { display: block; margin-top: .75rem; font-weight: 600; }
            .ssw input:not([type=checkbox]), .ssw select, .ssw textarea { width: 100%; border: 1px solid #9ca3af; border-radius: .4rem; padding: .45rem; background: #fff; color: #111827; }
            .ssw-item { display: block; width: 100%; text-align: left; background: #fff; color: inherit; border: 1px solid #d1d5db; border-radius: .5rem; padding: .6rem; margin-top: .5rem; cursor: pointer; }
            .ssw-msg { border: 1px solid #d1d5db; border-radius: .5rem; padding: .6rem; margin-top: .5rem; white-space: pre-wrap; overflow-wrap: anywhere; }
            .ssw-error { color: #b91c1c; }
            .ssw-notice { background: #fef3c7; color: #78350f; border-radius: .4rem; padding: .6rem; margin-top: .75rem; }
            .ssw-muted { color: #4b5563; font-size: .8rem; }
        </style>

        <button type="button" class="ssw-btn ssw-fab" style="{{ $side }}: 1rem" wire:click="openPanel" wire:init="refreshUnread" aria-haspopup="dialog">
            @if ($logo)
                <img src="{{ $logo }}" alt="" width="20" height="20" style="vertical-align: middle">
            @endif
            {{ $label }}
            @if ($unread > 0)
                <span aria-label="{{ $t('Unread answers') }}">({{ $unread }})</span>
            @endif
        </button>

        @if ($open)
            <div class="ssw-backdrop" wire:click="close" aria-hidden="true"></div>

            <div class="ssw-panel" style="{{ $side }}: 0" role="dialog" aria-modal="true" aria-label="{{ $label }}"
                 x-data x-trap.noscroll="true" x-on:keydown.escape.window="$wire.close()">
                <div class="ssw-row">
                    <strong>{{ $label }}</strong>
                    <button type="button" class="ssw-link" wire:click="close">{{ $t('Close') }}</button>
                </div>

                <div class="ssw-row">
                    <button type="button" class="ssw-link" wire:click="showList">{{ $t('My requests') }}</button>
                    <button type="button" class="ssw-btn" wire:click="newTicket">{{ $t('New request') }}</button>
                </div>

                <div role="status" aria-live="polite">
                    <p wire:loading>{{ $t('Loading') }}…</p>
                    @if ($notice !== '')
                        <p class="ssw-notice">{{ $t($notice) }}</p>
                    @endif
                </div>

                @if ($screen === 'list')
                    <label for="ssw-search">{{ $t('Search') }}</label>
                    <input id="ssw-search" type="search" maxlength="100" wire:model.live.debounce.400ms="search">

                    <label for="ssw-state">{{ $t('State') }}</label>
                    <select id="ssw-state" wire:model.live="stateFilter">
                        <option value="">{{ $t('All') }}</option>
                        @foreach ($states as $value => $name)
                            @continue($value === 'waiting_internal')
                            <option value="{{ $value }}">{{ $t($name) }}</option>
                        @endforeach
                    </select>

                    @if ($tickets !== null)
                        @forelse ($tickets['data'] as $row)
                            <button type="button" class="ssw-item" wire:key="ssw-{{ $row['id'] }}" wire:click="showTicket('{{ $row['id'] }}')">
                                <strong>{{ $row['subject'] }}</strong>
                                @if ($row['unread'] ?? false)
                                    <span>● {{ $t('New answer') }}</span>
                                @endif
                                <span class="ssw-muted" style="display: block">{{ $row['reference'] }} · {{ $t($states[$row['state']] ?? $row['state']) }} · {{ \Illuminate\Support\Carbon::parse($row['last_activity_at'])->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
                            </button>
                        @empty
                            <p>{{ $t('No requests yet.') }}</p>
                        @endforelse

                        @if (($tickets['meta']['last_page'] ?? 1) > 1)
                            <div class="ssw-row">
                                <button type="button" class="ssw-link" wire:click="$set('page', {{ max(1, $page - 1) }})" @disabled($page <= 1)>{{ $t('Previous') }}</button>
                                <span>{{ $page }} / {{ $tickets['meta']['last_page'] }}</span>
                                <button type="button" class="ssw-link" wire:click="$set('page', {{ $page + 1 }})" @disabled($page >= $tickets['meta']['last_page'])>{{ $t('Next') }}</button>
                            </div>
                        @endif
                    @endif
                @elseif ($screen === 'new')
                    <form wire:submit="createTicket">
                        <label for="ssw-category">{{ $t('Category') }}</label>
                        <select id="ssw-category" wire:model="category">
                            <option value="">{{ $t('Choose') }}</option>
                            @foreach ($config['categories'] ?? [] as $option)
                                <option value="{{ $option['key'] }}">{{ $option['label'] }}</option>
                            @endforeach
                        </select>
                        @error('category') <p class="ssw-error">{{ $message }}</p> @enderror

                        <label for="ssw-subject">{{ $t('Subject') }}</label>
                        <input id="ssw-subject" type="text" maxlength="200" wire:model="subject">
                        @error('subject') <p class="ssw-error">{{ $message }}</p> @enderror

                        <label for="ssw-body">{{ $t('Description') }}</label>
                        <textarea id="ssw-body" rows="6" maxlength="10000" wire:model="body"></textarea>
                        @error('body') <p class="ssw-error">{{ $message }}</p> @enderror

                        <label for="ssw-impact">{{ $t('Impact') }}</label>
                        <select id="ssw-impact" wire:model="impact">
                            <option value="">-</option>
                            <option value="low">{{ $t('Low') }}</option>
                            <option value="medium">{{ $t('Medium') }}</option>
                            <option value="high">{{ $t('High') }}</option>
                        </select>

                        @if ($config['tenant_sharing'] ?? false)
                            <label><input type="checkbox" wire:model="shared"> {{ $t('Share with the contacts of my company') }}</label>
                        @endif

                        <label for="ssw-files">{{ $t('Attachments') }}</label>
                        <input id="ssw-files" type="file" multiple accept=".pdf,.png,.jpg,.jpeg,.txt" wire:model="files">
                        @error('files') <p class="ssw-error">{{ $message }}</p> @enderror
                        @error('files.*') <p class="ssw-error">{{ $message }}</p> @enderror

                        <p><button type="submit" class="ssw-btn" wire:loading.attr="disabled" wire:target="createTicket, files">{{ $t('Send') }}</button></p>
                    </form>
                @elseif ($screen === 'ticket' && $ticket !== null)
                    <h2>{{ $ticket['subject'] }}</h2>
                    <p class="ssw-muted">{{ $ticket['reference'] }} · {{ $t($states[$ticket['state']] ?? $ticket['state']) }}</p>

                    @foreach ($messages as $entry)
                        <div class="ssw-msg" wire:key="ssw-msg-{{ $entry['id'] }}"><strong>{{ $entry['author_name'] ?? $t('Support') }}</strong>
<span class="ssw-muted">{{ \Illuminate\Support\Carbon::parse($entry['created_at'])->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
{{ $entry['body'] }}@foreach ($entry['attachments'] ?? [] as $attachment)

@if ($attachment['downloadable'])<a href="{{ route('support.attachments.download', ['attachment' => $attachment['id']]) }}">{{ $attachment['filename'] }}</a>@elseif($attachment['removed'] ?? false){{ $attachment['filename'] }} ({{ $t('removed: unsafe file') }})@else{{ $attachment['filename'] }} ({{ $t('not available yet') }})@endif @endforeach</div>
                    @endforeach

                    @if ($ticket['can_reopen'] ?? false)
                        <p><button type="button" class="ssw-btn" wire:click="reopen" wire:loading.attr="disabled">{{ $t('Reopen') }}</button></p>
                    @endif

                    @if ($ticket['can_reply'] ?? false)
                        <form wire:submit="sendReply">
                            <label for="ssw-reply">{{ $t('Your answer') }}</label>
                            <textarea id="ssw-reply" rows="4" maxlength="10000" wire:model="reply"></textarea>
                            @error('reply') <p class="ssw-error">{{ $message }}</p> @enderror

                            <label for="ssw-reply-files">{{ $t('Attachments') }}</label>
                            <input id="ssw-reply-files" type="file" multiple accept=".pdf,.png,.jpg,.jpeg,.txt" wire:model="files">
                            @error('files') <p class="ssw-error">{{ $message }}</p> @enderror
                            @error('files.*') <p class="ssw-error">{{ $message }}</p> @enderror

                            <p><button type="submit" class="ssw-btn" wire:loading.attr="disabled" wire:target="sendReply, files">{{ $t('Send') }}</button></p>
                        </form>
                    @endif
                @endif
            </div>
        @endif
    @endif
</div>
