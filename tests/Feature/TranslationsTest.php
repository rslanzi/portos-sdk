<?php

declare(strict_types=1);

use Livewire\Livewire;
use Rslanzi\SaasSupportSdk\Livewire\Widget;

it('keeps its own wording when the host translates the same words', function (): void {
    app('translator')->addLines(['*.Support' => 'Parola dell ospite', '*.New' => 'Nuovi'], 'it');
    $this->signIn();

    Livewire::test(Widget::class)->assertSee('Assistenza')->assertDontSee('Parola dell ospite');
});

it('has every string in every language', function (): void {
    $root = dirname(__DIR__, 2);
    $italian = require "{$root}/resources/lang/it/widget.php";
    $english = require "{$root}/resources/lang/en/widget.php";
    $sources = file_get_contents("{$root}/resources/views/widget.blade.php").file_get_contents("{$root}/src/Livewire/Widget.php");
    preg_match_all("/(?:\\\$t\\(|notice = |=> |: )'([A-Z][^']*)'/", $sources, $matches);

    expect(array_keys($italian))->toBe(array_keys($english))
        ->and(array_diff($matches[1], array_keys($english)))->toBe([]);
});
