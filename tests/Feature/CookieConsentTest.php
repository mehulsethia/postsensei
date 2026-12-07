<?php

declare(strict_types=1);

test('the page names the Tag Manager container without loading it', function () {
    config(['services.gtm.id' => 'GTM-TEST123', 'legal.enabled' => true]);
    $policyUrl = route('legal.show', ['page' => 'cookies']);

    $this->get(route('app.home'))
        ->assertOk()
        ->assertSee('<meta name="gtm-id" content="GTM-TEST123">', false)
        ->assertSee("<meta name=\"cookie-policy-url\" content=\"{$policyUrl}\">", false)
        ->assertDontSee('googletagmanager.com', false);
});

test('without a container or legal pages there is nothing for the banner to read', function () {
    config(['services.gtm.id' => null, 'legal.enabled' => false]);

    $this->get(route('app.home'))
        ->assertOk()
        ->assertDontSee('name="gtm-id"', false)
        ->assertDontSee('name="cookie-policy-url"', false);
});
