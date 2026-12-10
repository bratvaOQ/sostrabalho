<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

it('does not disclose database names or record counts from the public API ping', function () {
    $this->getJson('/api/v1/ping')
        ->assertOk()
        ->assertExactJson(['ok' => true, 'app' => 'SOS Trabalho', 'api' => 1]);
});

it('serves the neighborhood autocomplete route and filters provider results', function () {
    Cache::forget('bairros_v2_' . md5('São Paulo_SP'));
    Http::fake([
        'https://viacep.com.br/*' => Http::response([
            ['bairro' => 'Vila Maria'],
            ['bairro' => 'Centro'],
        ], 200),
    ]);

    $this->getJson('/api/bairros?q=Vila&cidade=São%20Paulo&estado=sp')
        ->assertOk()
        ->assertExactJson(['Vila Maria']);

    Http::assertSent(fn ($request) => str_contains($request->url(), 'viacep.com.br/ws/SP/'));
});

it('validates and bounds external location search input', function () {
    Http::fake();

    $this->getJson('/api/bairros?q=x&cidade=São%20Paulo&estado=SP')
        ->assertUnprocessable();
    $this->getJson('/api/cidades/buscar?q=São%20Paulo&estado=invalid')
        ->assertUnprocessable();

    Http::assertNothingSent();
});
