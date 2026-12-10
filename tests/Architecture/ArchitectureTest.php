<?php

use Illuminate\Database\Eloquent\Model;

/**
 * Reglas de arquitectura del monolito modular. Las fronteras entre módulos las revisa
 * Deptrac (deptrac.yaml); aquí van las reglas de código.
 */
$modules = array_map(basename(...), glob(dirname(__DIR__, 2).'/app/Modules/*', GLOB_ONLYDIR));

arch('el dominio no conoce a Livewire ni a HTTP')
    ->expect(array_map(fn (string $m) => "App\\Modules\\{$m}\\Domain", $modules))
    ->not->toUse(['Livewire', 'Illuminate\Http', 'Illuminate\Routing']);

arch('la capa de aplicación no conoce a Livewire ni a HTTP')
    ->expect(array_map(fn (string $m) => "App\\Modules\\{$m}\\Application", $modules))
    ->not->toUse(['Livewire', 'Illuminate\Http', 'Illuminate\Routing']);

arch('los casos de uso y los DTOs son finales')
    ->expect(array_merge(
        array_map(fn (string $m) => "App\\Modules\\{$m}\\Application\\Actions", $modules),
        array_map(fn (string $m) => "App\\Modules\\{$m}\\Application\\DTOs", $modules),
    ))
    ->classes()
    ->toBeFinal();

arch('nada de código de depuración')
    ->expect(['dd', 'dump', 'var_dump', 'print_r', 'ray', 'die'])
    ->not->toBeUsed();

arch('el dinero se maneja con Money, no con floats sueltos en el dominio compartido')
    ->expect('App\Shared\Domain')
    ->not->toUse(['Illuminate\Database', 'Livewire', 'Illuminate\Http']);

arch('los modelos extienden Eloquent y viven en Domain\Models')
    ->expect(array_map(fn (string $m) => "App\\Modules\\{$m}\\Domain\\Models", $modules))
    ->classes()
    ->toExtend(Model::class)
    ->ignoring(array_map(fn (string $m) => "App\\Modules\\{$m}\\Domain\\Models\\Traits", $modules));
