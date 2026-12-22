<?php

namespace App\Filament\Widgets;

use App\Models\Payment;
use Carbon\CarbonImmutable;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

/**
 * Pemasukan (jumlah pembayaran) per bulan selama 6 bulan terakhir.
 */
class MonthlyIncomeChart extends ChartWidget
{
    private const MONTHS = 6;

    protected static ?int $sort = 3;

    protected ?string $heading = 'Pemasukan 6 bulan terakhir';

    protected ?string $maxHeight = '260px';

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = null;

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $months = collect(range(self::MONTHS - 1, 0))
            ->map(fn (int $ago): CarbonImmutable => CarbonImmutable::now()->startOfMonth()->subMonths($ago));

        // Satu query agregat per bulan (date_trunc khas PostgreSQL).
        $totals = Payment::query()
            ->toBase()
            ->selectRaw("to_char(date_trunc('month', paid_at), 'YYYY-MM') as month, sum(amount) as total")
            ->where('paid_at', '>=', $months->first())
            ->groupBy('month')
            ->pluck('total', 'month');

        return [
            'datasets' => [[
                'label' => 'Pemasukan',
                'data' => $months->map(fn (CarbonImmutable $month): int => (int) ($totals[$month->format('Y-m')] ?? 0))->all(),
                'borderRadius' => 4,
                'maxBarThickness' => 40,
            ]],
            'labels' => $months->map(fn (CarbonImmutable $month): string => $month->locale('id')->translatedFormat('M Y'))->all(),
        ];
    }

    protected function getOptions(): RawJs
    {
        // Satu seri saja, jadi legend tidak perlu. Angka sumbu dan tooltip diformat rupiah.
        return RawJs::make(<<<'JS'
            {
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (context) => 'Rp ' + context.parsed.y.toLocaleString('id-ID'),
                        },
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { callback: (value) => 'Rp ' + value.toLocaleString('id-ID') },
                    },
                },
            }
        JS);
    }
}
