<?php

declare(strict_types=1);

arch('enums are string-backed and use strict types')
    ->expect('App\Enums')
    ->toBeStringBackedEnums()
    ->toUseStrictTypes();

arch('dtos are readonly classes and use strict types')
    ->expect('App\DTOs')
    ->toBeReadonly()
    ->toUseStrictTypes();

arch('actions and services use strict types')
    ->expect(['App\Actions', 'App\Services'])
    ->toUseStrictTypes();

arch('application does not leave debugging calls')
    ->expect(['dd', 'dump', 'ray'])
    ->not->toBeUsed();
