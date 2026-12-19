<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Rslanzi\PortosSdk\Livewire\Widget;

beforeEach(function (): void {
    $this->signIn();
    $this->fill = fn ($widget) => $widget->call('newTicket')
        ->set('category', 'bug_report')->set('subject', 'PDF is not generated')->set('body', 'Export fails');
    $this->widget = fn () => Livewire::test(Widget::class)->call('openPanel');
});

it('does not call the Hub until opened and never exposes the credential', function (): void {
    $widget = Livewire::test(Widget::class)->assertSee('Assistenza')->assertDontSee('secret-token');

    expect($this->hub->requests)->toBe([])->and(json_encode($widget->snapshot))->not->toContain('secret-token');
});

it('renders nothing for a guest or when disabled', function (Closure $prepare): void {
    $prepare();

    Livewire::test(Widget::class)->assertDontSee('Assistenza');
})->with([
    'guest' => [fn () => auth()->logout()],
    'disabled' => [fn () => config(['support.enabled' => false])],
    'no token' => [fn () => config(['support.api_token' => null])],
]);

it('opens a ticket with an attachment and shows it without a second login', function (): void {
    $widget = ($this->fill)(($this->widget)())
        ->set('files', [UploadedFile::fake()->createWithContent('log.txt', 'x')])
        ->call('createTicket')
        ->assertHasNoErrors()
        ->assertSee('PDF is not generated')->assertSee('Export fails');

    expect($this->hub->tickets)->toHaveCount(1)->and($this->hub->count('POST', 'uploads'))->toBe(1);
    $widget->set('reply', 'Altri dettagli')->call('sendReply')->assertSee('Altri dettagli')->assertSet('reply', '');
    $widget->call('showList')->assertSee('SD-T1');
});

it('validates before calling the Hub', function (): void {
    ($this->widget)()->call('newTicket')->call('createTicket')->assertHasErrors(['category', 'subject', 'body']);

    expect($this->hub->count('POST', 'tickets'))->toBe(0);
});

it('keeps the draft when the Hub is offline and does not duplicate on retry', function (): void {
    $widget = ($this->fill)(($this->widget)())->set('files', [UploadedFile::fake()->createWithContent('log.txt', 'x')]);
    $this->hub->loseNextAnswer = true;

    $widget->call('createTicket')
        ->assertSee('Assistenza momentaneamente non raggiungibile')
        ->assertSet('subject', 'PDF is not generated')->assertSet('screen', 'new');

    $this->hub->offline = false;
    $widget->call('createTicket')->assertSet('screen', 'ticket');

    expect($this->hub->tickets)->toHaveCount(1)->and($this->hub->count('POST', 'uploads'))->toBe(1);
});

it('tells the user when an edited draft had already been received', function (): void {
    $widget = ($this->fill)(($this->widget)());
    $this->hub->loseNextAnswer = true;
    $widget->call('createTicket');
    $this->hub->offline = false;

    $widget->set('subject', 'Another subject')->call('createTicket')->assertSee('già stato ricevuto')->assertSet('screen', 'list');

    expect($this->hub->tickets)->toHaveCount(1);
});

it('stays usable while the Hub is down', function (): void {
    $this->hub->offline = true;

    ($this->widget)()->assertSee('Assistenza momentaneamente non raggiungibile')->call('refreshUnread')->assertOk();
});

it('forgets ticket and draft when the tenant changes during the session', function (): void {
    $this->useTenant('a');
    $widget = ($this->fill)(($this->widget)())->call('createTicket')->assertSee('PDF is not generated');
    $widget->call('newTicket')->set('subject', 'Draft of tenant A');

    $this->useTenant('b');

    $widget->call('createTicket')
        ->assertSet('subject', '')->assertSet('ticketId', null)->assertSet('screen', 'list')
        ->assertDontSee('PDF is not generated')->assertSee('contesto è cambiato');
    $widget->call('showTicket', 'T1')->assertDontSee('PDF is not generated');
    expect($this->hub->tickets)->toHaveCount(1);
});

it('keeps tenants apart', function (): void {
    $this->useTenant('a');
    ($this->fill)(($this->widget)())->call('createTicket');
    $this->useTenant('b');

    ($this->widget)()->assertDontSee('PDF is not generated');
});

it('counts unread answers without blocking the page', function (): void {
    ($this->fill)(($this->widget)())->call('createTicket');
    $this->hub->tickets['T1']['unread'] = true;

    Livewire::test(Widget::class)->call('refreshUnread')->assertSet('unread', 1);
});

it('stops asking a Hub that is down when pages load, without retrying', function (): void {
    config(['support.retries' => 2]);
    $this->hub->offline = true;

    Livewire::test(Widget::class)->call('refreshUnread');
    Livewire::test(Widget::class)->call('refreshUnread');

    expect($this->hub->attempts)->toBe(1);
});

it('sends the module and correlation id given by the host page', function (): void {
    ($this->fill)(Livewire::test(Widget::class, ['module' => 'invoices', 'correlationId' => 'req-1'])->call('openPanel'))->call('createTicket');

    $request = collect($this->hub->requests)->first(fn ($request): bool => $request->method() === 'POST');
    expect($request['context'])->toMatchArray(['module' => 'invoices', 'correlation_id' => 'req-1']);
});

it('shows every message of a long conversation and the last update', function (): void {
    $widget = ($this->fill)(($this->widget)())->call('createTicket');
    $this->hub->pageSize = 1;

    $widget->set('reply', 'Seconda pagina')->call('sendReply')->assertSee('Seconda pagina');
    $widget->call('showList')->assertSee('18/12/2026');
});

it('shows the logo of the host only from a safe address', function (): void {
    config(['support.widget.logo_url' => 'https://cdn.example.test/logo.png']);
    Livewire::test(Widget::class)->assertSeeHtml('https://cdn.example.test/logo.png');

    config(['support.widget.logo_url' => 'javascript:alert(1)']);
    Livewire::test(Widget::class)->assertDontSeeHtml('javascript:alert(1)');
});

it('validates in the language of the widget, whatever the host speaks', function (): void {
    app()->setLocale('en');

    $widget = ($this->widget)()->call('newTicket')->call('createTicket');

    expect($widget->errors()->first('category'))->toBe('Compila il campo Categoria.')
        ->and($widget->errors()->first('body'))->toBe('Compila il campo Descrizione.');
});

it('says that a removed file was not safe', function (): void {
    $widget = ($this->fill)(($this->widget)())->call('createTicket');
    $this->hub->tickets['T1']['messages'][0]['attachments'] = [['id' => 'A', 'filename' => 'x.txt', 'downloadable' => false, 'removed' => true]];

    $widget->call('showTicket', 'T1')->assertSee('rimosso: file non sicuro');
});

it('shows dates in the widget timezone, falling back to the host one', function (?string $configured, string $expected): void {
    config(['app.timezone' => 'UTC', 'support.widget.timezone' => $configured]);
    $widget = ($this->fill)(($this->widget)())->call('createTicket');

    $widget->call('showTicket', 'T1')->assertSee($expected);
})->with([
    'configured' => ['Europe/Rome', '18/12/2026 11:00'],
    'not configured' => [null, '18/12/2026 10:00'],
]);

it('hides the floating button when the host brings its own', function (): void {
    config(['support.widget.position' => 'none']);

    Livewire::test(Widget::class)->assertDontSeeHtml('class="ssw-btn ssw-fab"')->assertSeeHtml('wire:init="refreshUnread"');
});

it('opens when the host asks with an event', function (): void {
    Livewire::test(Widget::class)->dispatch('support-open')->assertSet('open', true)->assertSee('Le mie richieste');
});

it('stays closed on the event when disabled', function (): void {
    config(['support.enabled' => false]);

    Livewire::test(Widget::class)->dispatch('support-open')->assertSet('open', false);
});

it('tells the host how many answers are unread', function (): void {
    ($this->fill)(($this->widget)())->call('createTicket');
    $this->hub->tickets['T1']['unread'] = true;

    Livewire::test(Widget::class)->call('refreshUnread')->assertDispatched('support-unread', count: 1);
});

it('follows the language of the host unless one is set', function (string $host, string $expected): void {
    config(['support.widget.locale' => null]);
    app()->setLocale($host);
    $this->signIn();

    Livewire::test(Widget::class)->dispatch('support-open')->assertSee($expected);
})->with([['en', 'New request'], ['it', 'Nuova richiesta']]);
