<?php

declare(strict_types=1);

namespace App\Auth;

use App\Enums\Identity\UserStatus;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Resolves only active accounts, so credentials, restored sessions and remember-me cookies of
 * deactivated or suspended users are treated as unauthenticated.
 */
class ActiveUserProvider extends EloquentUserProvider
{
    /**
     * Create a new query builder scoped to active accounts.
     *
     * @template TModel of Model
     *
     * @param  TModel|null  $model
     * @return Builder<TModel>
     */
    protected function newModelQuery($model = null): Builder
    {
        return parent::newModelQuery($model)->where('status', UserStatus::Active);
    }
}
