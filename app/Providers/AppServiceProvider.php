<?php

namespace App\Providers;

use AbdulmajeedJamaan\FilamentTranslatableTabs\TranslatableTabs;
use Filament\Tables\Table;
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
        TranslatableTabs::configureUsing(function (TranslatableTabs $component) {
            $component
                ->localesLabels(config('freeclock.locales'))
                ->locales(array_keys(config('freeclock.locales')));
        });

        // Filament v4+: i filtri delle tabelle sono "deferred" di default (serve cliccare "Applica").
        // Manteniamo il comportamento di v3: filtri applicati immediatamente.
        Table::configureUsing(fn (Table $table) => $table->deferFilters(false));
    }
}
