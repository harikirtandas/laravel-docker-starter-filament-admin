<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function (): void {
        // La caché `array` de los tests serializa igual que Redis, que no
        // deserializa objetos (cache.serializable_classes = false): un objeto
        // guardado en caché (un Carbon, un modelo) pasaría los tests y se
        // rompería en producción.
        config(['cache.stores.array.serialize' => true]);
        Cache::forgetDriver('array');
    })
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');
