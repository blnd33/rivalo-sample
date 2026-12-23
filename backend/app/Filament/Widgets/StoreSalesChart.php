<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Widgets\Concerns\DarkChart;
use App\Models\Order;
use App\Support\Money;
use Filament\Widgets\ChartWidget;

/**
 * Store sales per week (last 12 weeks): the total of completed orders, by the week they were
 * completed, in the store currency. Staff with store access only.
 */
class StoreSalesChart extends ChartWidget
{
    use DarkChart;

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('store.manage');
    }

    public function getHeading(): string
    {
        return __('Store sales per week');
    }

    public function getDescription(): ?string
    {
        return __('Completed orders, in :currency, by the week they were completed.', ['currency' => config('rivalo.store.currency')]);
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $currency = config('rivalo.store.currency');
        $divisor = 10 ** Money::exponent($currency);

        $rows = Order::query()
            ->where('status', OrderStatus::Completed->value)
            ->where('currency', $currency)
            ->where('completed_at', '>=', $this->firstWeek())
            ->get(['completed_at', 'total_minor', 'is_sample_data'])
            ->map(fn ($o) => ['at' => $o->completed_at, 'value' => $o->total_minor / $divisor, 'sample' => $o->is_sample_data]);

        $datasets = [$this->dataset(__('Sales'), $this->perWeek($rows->where('sample', false)))];
        if ($rows->where('sample', true)->isNotEmpty()) {
            $datasets[] = $this->dataset(__('Sample data'), $this->perWeek($rows->where('sample', true)), sample: true);
        }

        return ['datasets' => $datasets, 'labels' => $this->weekLabels()];
    }
}
