<?php

namespace App\Providers;

use AbdulmajeedJamaan\FilamentTranslatableTabs\TranslatableTabs;
use Filament\Tables\Table;
use Illuminate\Support\ServiceProvider;
use Spatie\Translatable\Facades\Translatable;
use Laravel\Passport\Passport;
use App\Support\Locales;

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
        // Campi traducibili (news, firmware): se manca la traduzione nella lingua richiesta
        // si usa la lingua di default (italiano), poi qualsiasi traduzione disponibile.
        Translatable::fallback(fallbackLocale: Locales::default(), fallbackAny: true);

        TranslatableTabs::configureUsing(function (TranslatableTabs $component) {
            $component
                ->localesLabels(config('freeclock.locales'))
                ->locales(array_keys(config('freeclock.locales')));
        });

        // Filament v4+: i filtri delle tabelle sono "deferred" di default (serve cliccare "Applica").
        // Manteniamo il comportamento di v3: filtri applicati immediatamente.
        Table::configureUsing(fn (Table $table) => $table->deferFilters(false));

        // Schermata di consenso OAuth per i client MCP (Claude, ecc.)
        Passport::authorizationView(fn (array $parameters) => view('mcp.authorize', $parameters));
    }
}
