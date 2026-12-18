<?php

use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->publicPath = storage_path('framework/testing/public-'.uniqid());
    File::ensureDirectoryExists($this->publicPath.'/build');
    app()->usePublicPath($this->publicPath);
});

afterEach(function () {
    File::deleteDirectory($this->publicPath);
});

test('the service worker is served from the root so it controls the whole app', function () {
    File::put($this->publicPath.'/build/sw.js', 'self.addEventListener("fetch", () => {});');

    $this->get('/sw.js')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/javascript')
        ->assertHeader('Service-Worker-Allowed', '/')
        ->assertHeader('Cache-Control', 'no-cache, public');
});

test('the web manifest is served from the root and nothing else of the build is', function () {
    File::put($this->publicPath.'/build/manifest.webmanifest', '{"name":"YachtUp"}');
    File::put($this->publicPath.'/build/manifest.json', '{}');

    $this->get('/manifest.webmanifest')->assertOk()->assertHeader('Content-Type', 'application/manifest+json');
    $this->get('/manifest.json')->assertNotFound();
});

test('without a build there is no service worker', function () {
    $this->get('/sw.js')->assertNotFound();
});
