<?php

namespace App\Filament\Widgets;

use App\Models\Quote;
use App\Models\Riddle;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;

class DataOverview extends BaseWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make(__('quotes.plural'), Quote::count())
                ->description($this->countsPerLocale(Quote::class))
                ->icon('heroicon-c-chat-bubble-bottom-center-text'),
            Stat::make(__('riddles.plural'), Riddle::count())
                ->description($this->countsPerLocale(Riddle::class))
                ->icon('heroicon-c-question-mark-circle'),
        ];
    }

    /**
     * Es. "IT: 388 | EN: 1618 | ES: 0"
     *
     * @param  class-string<Model>  $model
     */
    private function countsPerLocale(string $model): string
    {
        return collect(array_keys(config('freeclock.locales')))
            ->map(fn (string $locale) => strtoupper($locale) . ': ' .
                $model::whereHas('category', fn ($q) => $q->where('locale', $locale))->count())
            ->implode(' | ');
    }
}
