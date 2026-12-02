<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\BuildsKpiStats;
use App\Filament\Widgets\Concerns\HasDashboardPeriod;
use App\Models\CartSession;
use App\Support\Analytics\TimeBuckets;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Schema;

class AbandonedCartStats extends StatsOverviewWidget
{
    use BuildsKpiStats;
    use HasDashboardPeriod;

    protected ?string $pollingInterval = '60s';

    protected int|string|array $columnSpan = 'full';

    protected int|array|null $columns = ['default' => 1, 'md' => 2, 'xl' => 4];

    protected function getHeading(): ?string
    {
        return __('Carts without an order');
    }

    protected function getDescription(): ?string
    {
        return __('People who put something in the cart and have not checked out.');
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        if (! Schema::hasTable('cart_sessions')) {
            return [Stat::make(__('Did not order'), '—')];
        }

        $period = $this->period();
        $start = $period->start();
        $end = $period->end();

        $added = $this->addedBetween($start, $end);
        $previousAdded = $this->addedBetween($period->previousStart(), $period->previousEnd());
        $abandoned = $this->abandonedBetween($start, $end);
        $previousAbandoned = $this->abandonedBetween($period->previousStart(), $period->previousEnd());

        $addedSeries = TimeBuckets::series(CartSession::query(), 'first_added_at', $start, $end, $period->granularity());
        $abandonedSeries = TimeBuckets::series(
            CartSession::query()->whereNull('converted_at'),
            'first_added_at',
            $start,
            $end,
            $period->granularity(),
        );

        $open = CartSession::query()->whereNull('converted_at')->where('items_count', '>', 0);
        $openCount = (clone $open)->count();
        $openValue = (float) (clone $open)->sum('subtotal');

        return [
            $this->kpi(
                __('Added to cart'),
                number_format($added),
                $added,
                $previousAdded,
                array_column($addedSeries, 'count'),
                Heroicon::OutlinedShoppingCart,
            ),
            $this->kpi(
                __('Did not order'),
                number_format($abandoned),
                $abandoned,
                $previousAbandoned,
                array_column($abandonedSeries, 'count'),
                Heroicon::OutlinedExclamationTriangle,
                higherIsBetter: false,
            ),
            Stat::make(__('Still in the cart'), number_format($openCount))
                ->description(__('Have items right now and have not ordered'))
                ->icon(Heroicon::OutlinedShoppingBag)
                ->color($openCount > 0 ? 'warning' : 'success'),
            Stat::make(__('Value still in carts'), 'EGP '.number_format($openValue, 2))
                ->description(__('Subtotal of carts that have not become an order'))
                ->icon(Heroicon::OutlinedBanknotes)
                ->color($openValue > 0 ? 'warning' : 'gray'),
        ];
    }

    private function addedBetween(\Illuminate\Support\Carbon $from, \Illuminate\Support\Carbon $to): int
    {
        return CartSession::query()
            ->where('first_added_at', '>=', $from)
            ->where('first_added_at', '<', $to)
            ->count();
    }

    private function abandonedBetween(\Illuminate\Support\Carbon $from, \Illuminate\Support\Carbon $to): int
    {
        return CartSession::query()
            ->where('first_added_at', '>=', $from)
            ->where('first_added_at', '<', $to)
            ->whereNull('converted_at')
            ->count();
    }
}
