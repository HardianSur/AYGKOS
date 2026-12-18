<?php

it('renders the AYGKOS house logo in the mail header without Laravel branding', function () {
    $html = view('vendor.mail.html.header', [
        'url' => 'https://aygkos.test',
        'slot' => 'Laravel',
    ])->render();

    expect($html)
        ->toContain('alt="AYGKOS"')
        ->toContain('aygkos-logo.png')
        ->not->toContain('laravel.com')
        ->not->toContain('Laravel Logo');
});

it('uses AYGKOS as the fallback application name', function () {
    expect(config('app.name'))->toBe('AYGKOS');
});
