<?php

declare(strict_types=1);

it('streams an attachment through the host as a download', function (): void {
    $this->signIn();

    $this->get(route('support.attachments.download', ['attachment' => 'A1']))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/octet-stream')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertDownload('log.txt');
});

it('denies a guest and a malformed id', function (): void {
    $this->getJson(route('support.attachments.download', ['attachment' => 'A1']))->assertUnauthorized();

    $this->signIn();
    $this->get('/support/attachments/a.b')->assertNotFound();
});

it('answers unavailable when the Hub is down', function (): void {
    $this->signIn();
    $this->hub->offline = true;

    $this->get(route('support.attachments.download', ['attachment' => 'A1']))->assertStatus(503);
});
