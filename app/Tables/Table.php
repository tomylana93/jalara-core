<?php

declare(strict_types=1);

namespace App\Tables;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedSort;
use Spatie\QueryBuilder\QueryBuilder;

/** @template TModel of Model */
abstract class Table
{
    /** @return Builder<TModel> */
    abstract protected function query(): Builder;

    /** @return list<AllowedFilter|string> */
    abstract protected function allowedFilters(): array;

    /** @return list<AllowedSort|string> */
    abstract protected function allowedSorts(): array;

    /** @return list<string> */
    abstract protected function defaultSort(): array;

    /** @return LengthAwarePaginator<int, TModel> */
    final public function paginate(Request $request): LengthAwarePaginator
    {
        $perPage = $request->integer('per_page', 10);
        $filters = $request->input('filter', []);
        abort_if(! is_array($filters) || array_filter($filters, is_array(...)) !== [], 400, 'Filters must contain single values.');

        return QueryBuilder::for($this->query(), $request)
            ->allowedFilters(...$this->allowedFilters())
            ->allowedSorts(...$this->allowedSorts())
            ->defaultSorts(...$this->defaultSort())
            ->paginate(in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10)
            ->withQueryString();
    }

    /**
     * @param  class-string<JsonResource>  $resource
     * @return LengthAwarePaginator<int, array<mixed>>
     */
    final public function paginateResource(Request $request, string $resource): LengthAwarePaginator
    {
        return $this->paginate($request)->through(fn (Model $record): array => new $resource($record)->resolve($request));
    }

    protected function searchFilter(string ...$columns): AllowedFilter
    {
        return AllowedFilter::callback('search', function (Builder $query, mixed $value) use ($columns): void {
            $term = is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
            $pattern = '%'.addcslashes(mb_trim($term), '%_\\').'%';

            $query->where(function (Builder $query) use ($columns, $pattern): void {
                foreach ($columns as $column) {
                    if (str_contains($column, '.')) {
                        $query->orWhereHas(Str::beforeLast($column, '.'), fn (Builder $related): Builder => $related->whereLike(Str::afterLast($column, '.'), $pattern));
                    } else {
                        $query->orWhereLike($column, $pattern);
                    }
                }
            });
        })->delimiter('');
    }
}
