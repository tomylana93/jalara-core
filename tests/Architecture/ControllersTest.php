<?php

declare(strict_types=1);

arch('controllers declare only public route actions')
    ->expect('App\Http\Controllers')
    ->not->toHavePrivateMethods()
    ->not->toHaveProtectedMethods();
