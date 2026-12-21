<?php

declare(strict_types=1);

namespace App\Tables\Identity;

use App\Models\User;
use App\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Fortify\Fortify;
use Spatie\QueryBuilder\AllowedFilter;

/** @extends Table<User> */
final class UserTable extends Table
{
    /** @return Builder<User> */
    protected function query(): Builder
    {
        $enabled = 'two_factor_secret is not null';

        if (Fortify::confirmsTwoFactorAuthentication()) {
            $enabled .= ' and two_factor_confirmed_at is not null';
        }

        return User::query()
            ->select(['id', 'name', 'email', 'status', 'email_verified_at', 'created_at'])
            ->selectRaw("($enabled) as two_factor_enabled")
            ->with('roles:id,name');
    }

    /** @return list<AllowedFilter> */
    protected function allowedFilters(): array
    {
        return [
            $this->searchFilter('name', 'email'),
            AllowedFilter::exact('status'),
            AllowedFilter::exact('role', 'roles.name'),
        ];
    }

    /** @return list<string> */
    protected function allowedSorts(): array
    {
        return ['name', 'email', 'status', 'created_at', 'id'];
    }

    /** @return list<string> */
    protected function defaultSort(): array
    {
        return ['-created_at', 'id'];
    }
}
