<?php

namespace App\Filament\Widgets;

use App\Models\Payment;
use Carbon\CarbonImmutable;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Collection;

/**
 * Pemasukan (jumlah pembayaran) per bulan: 6 bulan terakhir, atau satu tahun penuh.
 */
class MonthlyIncomeChart extends ChartWidget
{
    private const RECENT = 'recent';

    private const RECENT_MONTHS = 6;

    public ?string $filter = self::RECENT;

    protected static ?int $sort = 3;

    protected ?string $heading = 'Income per month';

    protected ?string $maxHeight = '260px';

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = null;

    protected function getType(): string
    {
        return 'bar';
    }

    /** Enam bulan terakhir, lalu setiap tahun yang punya pembayaran (terbaru di atas). */
    protected function getFilters(): array
    {
        $currentYear = now()->year;
        $firstPayment = Payment::query()->min('paid_at');
        $firstYear = $firstPayment ? CarbonImmutable::parse($firstPayment)->year : $currentYear;
        $years = array_map(strval(...), range($currentYear, min($firstYear, $currentYear)));

        return [self::RECENT => 'Last '.self::RECENT_MONTHS.' months'] + array_combine($years, $years);
    }

    /** @return Collection<int, CarbonImmutable> Tanggal awal tiap bulan yang ditampilkan. */
    private function months(): Collection
    {
        // Nilai filter datang dari browser, jadi yang tidak dikenal kembali ke pilihan awal.
        if ($this->filter !== self::RECENT && array_key_exists((string) $this->filter, $this->getFilters())) {
            $january = CarbonImmutable::create((int) $this->filter);

            return collect(range(0, 11))->map(fn (int $month): CarbonImmutable => $january->addMonths($month));
        }

        return collect(range(self::RECENT_MONTHS - 1, 0))
            ->map(fn (int $ago): CarbonImmutable => CarbonImmutable::now()->startOfMonth()->subMonths($ago));
    }

    protected function getData(): array
    {
        $months = $this->months();

        // Satu query agregat per bulan (date_trunc khas PostgreSQL).
        $totals = Payment::query()
            ->toBase()
            ->selectRaw("to_char(date_trunc('month', paid_at), 'YYYY-MM') as month, sum(amount) as total")
            ->where('paid_at', '>=', $months->first())
            ->where('paid_at', '<', $months->last()->addMonth())
            ->groupBy('month')
            ->pluck('total', 'month');

        return [
            'datasets' => [[
                'label' => 'Income',
                'data' => $months->map(fn (CarbonImmutable $month): int => (int) ($totals[$month->format('Y-m')] ?? 0))->all(),
                'borderRadius' => 4,
                'maxBarThickness' => 40,
            ]],
            'labels' => $months->map(fn (CarbonImmutable $month): string => $month->format('M Y'))->all(),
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
