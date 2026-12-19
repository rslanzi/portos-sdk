@php
    $t = fn (string $key): string => __("support::widget.{$key}", [], $locale);
    $color = preg_match('/^#[0-9a-fA-F]{6}$/', (string) config('support.widget.primary_color')) ? config('support.widget.primary_color') : '#0f766e';
    $side = config('support.widget.position') === 'bottom-left' ? 'left' : 'right';
    $label = config('support.widget.label') ?: $t('Support');
    $logo = (string) config('support.widget.logo_url');
    $logo = preg_match('#^(https://|/(?!/))#', $logo) ? $logo : null;
    $states = ['new' => 'New', 'assigned' => 'Assigned', 'in_progress' => 'In progress', 'waiting_customer' => 'Waiting for your answer', 'waiting_internal' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed'];
@endphp
<div class="ssw" style="--ssw-color: {{ $color }}" @if ($enabled) wire:init="refreshUnread" @endif>
    @if ($enabled)
        <style>
            .ssw, .ssw * { box-sizing: border-box; font-family: ui-sans-serif, system-ui, sans-serif; }
            .ssw button, .ssw input, .ssw select, .ssw textarea { font: inherit; }
            .ssw :focus-visible { outline: 2px solid var(--ssw-color); outline-offset: 2px; }
            .ssw .ssw-fab { position: fixed; bottom: 1rem; z-index: 2147483000; border-radius: 999px; box-shadow: 0 8px 20px rgb(15 23 42 / .2); }
            .ssw .ssw-btn { background: var(--ssw-color); color: #fff; border: 1px solid transparent; border-radius: .5rem; padding: .6rem 1.1rem; font-weight: 600; cursor: pointer; }
            .ssw .ssw-btn:hover { filter: brightness(.92); }
            .ssw .ssw-btn[disabled] { opacity: .6; cursor: wait; }
            .ssw .ssw-block { width: 100%; margin-top: 1.25rem; }
            .ssw .ssw-link { background: none; border: 0; color: var(--ssw-color); cursor: pointer; padding: .25rem; font-weight: 600; }
            .ssw .ssw-link[disabled] { color: #94a3b8; cursor: default; }
            .ssw .ssw-backdrop { position: fixed; inset: 0; background: rgb(15 23 42 / .45); z-index: 2147483001; }
            .ssw .ssw-panel { position: fixed; top: 0; bottom: 0; width: min(30rem, 100%); display: flex; flex-direction: column; background: #fff; color: #0f172a; font-size: .875rem; line-height: 1.5; box-shadow: 0 0 40px rgb(15 23 42 / .25); z-index: 2147483002; }
            .ssw .ssw-header { border-bottom: 1px solid #e2e8f0; padding: 1rem 1.5rem 0; }
            .ssw .ssw-title { display: flex; align-items: center; justify-content: space-between; gap: 1rem; font-size: 1.05rem; font-weight: 600; }
            .ssw .ssw-close { display: inline-flex; padding: .35rem; margin-right: -.35rem; background: none; border: 0; border-radius: .4rem; color: #64748b; cursor: pointer; }
            .ssw .ssw-close:hover { background: #f1f5f9; color: #0f172a; }
            .ssw .ssw-tabs { display: flex; gap: 1.5rem; margin-top: .75rem; }
            .ssw .ssw-tab { background: none; border: 0; border-bottom: 2px solid transparent; margin-bottom: -1px; padding: .5rem 0 .65rem; color: #64748b; font-weight: 600; cursor: pointer; }
            .ssw .ssw-tab:hover { color: #0f172a; }
            .ssw .ssw-tab[aria-current="page"] { border-bottom-color: var(--ssw-color); color: var(--ssw-color); }
            .ssw .ssw-content { flex: 1; overflow-y: auto; padding: .25rem 1.5rem 1.5rem; }
            .ssw .ssw-row { display: flex; gap: .75rem; align-items: center; justify-content: space-between; flex-wrap: wrap; }
            .ssw label { display: block; margin: 1rem 0 .35rem; color: #334155; font-size: .8rem; font-weight: 600; }
            .ssw input:not([type=checkbox]), .ssw select, .ssw textarea { width: 100%; margin: 0; border: 1px solid #cbd5e1; border-radius: .5rem; padding: .55rem .75rem; background-color: #fff; color: #0f172a; line-height: 1.4; box-shadow: 0 1px 2px rgb(15 23 42 / .05); }
            .ssw input:not([type=checkbox]):focus, .ssw select:focus, .ssw textarea:focus { border-color: var(--ssw-color); outline: 2px solid var(--ssw-color); outline-offset: -1px; }
            .ssw select { appearance: none; padding-right: 2.25rem; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='%2364748b'%3E%3Cpath d='M5.3 7.3a1 1 0 0 1 1.4 0L10 10.6l3.3-3.3a1 1 0 1 1 1.4 1.4l-4 4a1 1 0 0 1-1.4 0l-4-4a1 1 0 0 1 0-1.4z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right .6rem center; background-size: 1.1rem; }
            .ssw textarea { resize: vertical; }
            .ssw input[type=file] { border-style: dashed; background: #f8fafc; color: #64748b; }
            .ssw input[type=file]::file-selector-button { margin-right: .75rem; border: 1px solid #cbd5e1; border-radius: .4rem; padding: .3rem .7rem; background: #fff; color: #0f172a; font: inherit; font-weight: 600; cursor: pointer; }
            .ssw label.ssw-check { display: flex; align-items: center; gap: .55rem; font-weight: 500; font-size: .875rem; }
            .ssw input[type=checkbox] { width: 1rem; height: 1rem; margin: 0; accent-color: var(--ssw-color); }
            .ssw .ssw-item { display: block; width: 100%; margin-top: .6rem; padding: .75rem .9rem; text-align: left; background: #fff; color: inherit; border: 1px solid #e2e8f0; border-radius: .6rem; cursor: pointer; }
            .ssw .ssw-item:hover { border-color: var(--ssw-color); background: #f8fafc; }
            .ssw .ssw-badge { display: inline-block; border-radius: 999px; padding: .05rem .55rem; background: #f1f5f9; color: #334155; font-size: .72rem; font-weight: 600; }
            .ssw .ssw-new { background: var(--ssw-color); color: #fff; }
            .ssw .ssw-subject { margin: 1rem 0 .35rem; font-size: 1.05rem; font-weight: 600; }
            .ssw .ssw-msg { margin-top: .75rem; padding: .75rem .9rem; border: 1px solid #e2e8f0; border-radius: .6rem; overflow-wrap: anywhere; }
            .ssw .ssw-msg-agent { background: #f8fafc; border-left: 3px solid var(--ssw-color); }
            .ssw .ssw-body { margin-top: .35rem; white-space: pre-wrap; }
            /* Host CSS resets (Tailwind preflight) strip link styling. */
            .ssw .ssw-msg a { color: var(--ssw-color); text-decoration: underline; }
            .ssw .ssw-error { margin: .35rem 0 0; color: #b91c1c; font-size: .8rem; }
            .ssw .ssw-notice { margin: 1rem 0 0; border-radius: .5rem; padding: .65rem .8rem; background: #fef3c7; color: #78350f; }
            .ssw .ssw-muted { color: #64748b; font-size: .78rem; }
            .ssw .ssw-hint { margin: .35rem 0 0; }
        </style>

        @if (config('support.widget.position') !== 'none')
            <button type="button" class="ssw-btn ssw-fab" style="{{ $side }}: 1rem" wire:click="openPanel" aria-haspopup="dialog">
                @if ($logo)
                    <img src="{{ $logo }}" alt="" width="20" height="20" style="vertical-align: middle">
                @endif
                {{ $label }}
                @if ($unread > 0)
                    <span aria-label="{{ $t('Unread answers') }}">({{ $unread }})</span>
                @endif
            </button>
        @endif

        @if ($open)
            <div class="ssw-backdrop" wire:click="close" aria-hidden="true"></div>

            <div class="ssw-panel" style="{{ $side }}: 0" role="dialog" aria-modal="true" aria-label="{{ $label }}"
                 x-data x-trap.noscroll="true" x-on:keydown.escape.window="$wire.close()">
                <div class="ssw-header">
                    <div class="ssw-title">
                        <span>{{ $label }}</span>
                        <button type="button" class="ssw-close" wire:click="close" aria-label="{{ $t('Close') }}" title="{{ $t('Close') }}">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M5 5l10 10M15 5L5 15"/></svg>
                        </button>
                    </div>

                    <div class="ssw-tabs">
                        <button type="button" class="ssw-tab" wire:click="newTicket" @if ($screen === 'new') aria-current="page" @endif>{{ $t('New request') }}</button>
                        <button type="button" class="ssw-tab" wire:click="showList" @if ($screen !== 'new') aria-current="page" @endif>{{ $t('My requests') }}</button>
                    </div>
                </div>

                <div class="ssw-content">
                <div role="status" aria-live="polite">
                    <p class="ssw-muted" wire:loading>{{ $t('Loading') }}…</p>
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
                                <span class="ssw-row">
                                    <strong>{{ $row['subject'] }}</strong>
                                    @if ($row['unread'] ?? false)
                                        <span class="ssw-badge ssw-new">{{ $t('New answer') }}</span>
                                    @endif
                                </span>
                                <span class="ssw-row ssw-muted">
                                    <span>{{ $row['reference'] }} · {{ \Illuminate\Support\Carbon::parse($row['last_activity_at'])->timezone(config('support.widget.timezone') ?: config('app.timezone'))->format('d/m/Y H:i') }}</span>
                                    <span class="ssw-badge">{{ $t($states[$row['state']] ?? $row['state']) }}</span>
                                </span>
                            </button>
                        @empty
                            <p class="ssw-muted">{{ $t('No requests yet.') }}</p>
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
                            <label class="ssw-check"><input type="checkbox" wire:model="shared"> {{ $t('Share with the contacts of my company') }}</label>
                        @endif

                        <label for="ssw-files">{{ $t('Attachments') }}</label>
                        <input id="ssw-files" type="file" multiple accept=".pdf,.png,.jpg,.jpeg,.txt" wire:model="files">
                        <p class="ssw-muted ssw-hint">{{ $t('PDF, PNG, JPEG or TXT. Up to 5 files of 10 MiB each.') }}</p>
                        @error('files') <p class="ssw-error">{{ $message }}</p> @enderror
                        @error('files.*') <p class="ssw-error">{{ $message }}</p> @enderror

                        <button type="submit" class="ssw-btn ssw-block" wire:loading.attr="disabled" wire:target="createTicket, files">{{ $t('Send') }}</button>
                    </form>
                @elseif ($screen === 'ticket' && $ticket !== null)
                    <h2 class="ssw-subject">{{ $ticket['subject'] }}</h2>
                    <div class="ssw-row ssw-muted"><span>{{ $ticket['reference'] }}</span><span class="ssw-badge">{{ $t($states[$ticket['state']] ?? $ticket['state']) }}</span></div>

                    @foreach ($messages as $entry)
                        <div class="ssw-msg {{ ($entry['author_kind'] ?? 'customer') === 'customer' ? '' : 'ssw-msg-agent' }}" wire:key="ssw-msg-{{ $entry['id'] }}">
                            <div class="ssw-row">
                                <strong>{{ $entry['author_name'] ?? $t('Support') }}</strong>
                                <span class="ssw-muted">{{ \Illuminate\Support\Carbon::parse($entry['created_at'])->timezone(config('support.widget.timezone') ?: config('app.timezone'))->format('d/m/Y H:i') }}</span>
                            </div>
                            <div class="ssw-body">{{ $entry['body'] }}</div>
                            @foreach ($entry['attachments'] ?? [] as $attachment)
                                <div>
                                    @if ($attachment['downloadable'])
                                        <a href="{{ route('support.attachments.download', ['attachment' => $attachment['id']]) }}">{{ $attachment['filename'] }}</a>
                                    @elseif ($attachment['removed'] ?? false)
                                        {{ $attachment['filename'] }} ({{ $t('removed: unsafe file') }})
                                    @else
                                        {{ $attachment['filename'] }} ({{ $t('not available yet') }})
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endforeach

                    @if ($ticket['can_reopen'] ?? false)
                        <button type="button" class="ssw-btn ssw-block" wire:click="reopen" wire:loading.attr="disabled">{{ $t('Reopen') }}</button>
                    @endif

                    @if ($ticket['can_reply'] ?? false)
                        <form wire:submit="sendReply">
                            <label for="ssw-reply">{{ $t('Your answer') }}</label>
                            <textarea id="ssw-reply" rows="4" maxlength="10000" wire:model="reply"></textarea>
                            @error('reply') <p class="ssw-error">{{ $message }}</p> @enderror

                            <label for="ssw-reply-files">{{ $t('Attachments') }}</label>
                            <input id="ssw-reply-files" type="file" multiple accept=".pdf,.png,.jpg,.jpeg,.txt" wire:model="files">
                            <p class="ssw-muted ssw-hint">{{ $t('PDF, PNG, JPEG or TXT. Up to 5 files of 10 MiB each.') }}</p>
                            @error('files') <p class="ssw-error">{{ $message }}</p> @enderror
                            @error('files.*') <p class="ssw-error">{{ $message }}</p> @enderror

                            <button type="submit" class="ssw-btn ssw-block" wire:loading.attr="disabled" wire:target="sendReply, files">{{ $t('Send') }}</button>
                        </form>
                    @endif
                @endif
                </div>
            </div>
        @endif
    @endif
</div>
