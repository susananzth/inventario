<?php

/**
 * Presupuesto de peso para equipos modestos. Solo corre si el front ya fue compilado (`npm run build`).
 */
test('the compiled assets stay inside the performance budget', function () {
    $dir = public_path('build/assets');

    if (! is_dir($dir)) {
        $this->markTestSkipped('Los assets no están compilados.');
    }

    $size = fn (string $ext) => collect(glob("{$dir}/*.{$ext}"))->sum(fn ($f) => filesize($f));

    expect($size('css'))->toBeLessThan(120 * 1024, 'CSS supera 120 kB')
        ->and($size('js'))->toBeLessThan(150 * 1024, 'JS propio supera 150 kB')
        ->and(glob("{$dir}/*.{woff,woff2,ttf}"))->toBeEmpty('Sin fuentes web: se usa la fuente del sistema');
});

test('the app is installable as a pwa', function () {
    $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);

    expect($manifest['display'])->toBe('standalone')
        ->and($manifest['start_url'])->toBe('/')
        ->and(collect($manifest['icons'])->pluck('sizes')->all())->toContain('192x192', '512x512');

    foreach ($manifest['icons'] as $icon) {
        expect(public_path(ltrim($icon['src'], '/')))->toBeFile();
    }

    expect(public_path('sw.js'))->toBeFile();
});
