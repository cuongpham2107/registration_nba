<?php

namespace App\Providers;

use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://') || request()->isSecure()) {
            URL::forceScheme('https');
        }

        Builder::macro('whereSearch', function (string $column, string $term): Builder {
            /** @var Builder $this */
            if ($this->getConnection()->getDriverName() === 'pgsql') {
                $wrapped = $this->getQuery()->getGrammar()->wrap($column);

                return $this->whereRaw("unaccent(COALESCE({$wrapped}::text, '')) ILIKE unaccent(?)", ["%{$term}%"]);
            }

            return $this->where($column, 'like', "%{$term}%");
        });

        Builder::macro('orWhereSearch', function (string $column, string $term): Builder {
            /** @var Builder $this */
            if ($this->getConnection()->getDriverName() === 'pgsql') {
                $wrapped = $this->getQuery()->getGrammar()->wrap($column);

                return $this->orWhereRaw("unaccent(COALESCE({$wrapped}::text, '')) ILIKE unaccent(?)", ["%{$term}%"]);
            }

            return $this->orWhere($column, 'like', "%{$term}%");
        });

        Lang::addNamespace('filament-panels', resource_path('lang/vendor/filament-panels'));
        FilamentAsset::register([
            Css::make('custom', asset(path: 'css/filament/custom.css?version=12312')),
        ]);
    }
}
