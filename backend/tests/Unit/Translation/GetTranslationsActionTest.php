<?php

use App\Modules\Translation\Actions\GetTranslationsAction;

it('joins the texts of every module as "module.key"', function () {
    $texts = GetTranslationsAction::run('es');

    expect($texts['auction.status.active'])->toBe('En curso')
        ->and($texts['iam.login'])->toBe('Ingresar')
        ->and($texts)->toHaveKey('auction.catalog.filters.active');
});

it('answers 304 when the browser already has this version', function () {
    $etag = $this->getJson('/api/translations/es')->assertOk()->headers->get('ETag');

    $this->getJson('/api/translations/es', ['If-None-Match' => $etag])->assertStatus(304);
});

it('answers 404 for a language that is not supported', function () {
    $this->getJson('/api/translations/en')->assertNotFound();
});
