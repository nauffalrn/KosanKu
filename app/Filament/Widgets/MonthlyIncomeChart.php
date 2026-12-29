<?php

namespace App\Filament\Widgets;

use App\Models\Payment;
use App\Support\CashFlow;
use Carbon\CarbonImmutable;
use Filament\Support\Facades\FilamentColor;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Collection;

/**
 * Pemasukan (pembayaran) dan pengeluaran (biaya perbaikan) per bulan: 6 bulan terakhir, atau satu tahun penuh.
 */
class MonthlyIncomeChart extends ChartWidget
{
    private const RECENT = 'recent';

    private const RECENT_MONTHS = 6;

    public ?string $filter = self::RECENT;

    protected static ?int $sort = 3;

    protected ?string $heading = 'Income and repair expenses per month';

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

        $range = [$months->first(), $months->last()->addMonth()];

        return [
            'datasets' => [
                $this->dataset('Income', CashFlow::income(...$range), $months, FilamentColor::getColor('primary')[600]),
                $this->dataset('Repair expenses', CashFlow::expenses(...$range), $months, FilamentColor::getColor('warning')[400]),
            ],
            'labels' => $months->map(fn (CarbonImmutable $month): string => $month->format('M Y'))->all(),
        ];
    }

    /**
     * @param  array<string, int>  $totals
     * @param  Collection<int, CarbonImmutable>  $months
     * @return array<string, mixed>
     */
    private function dataset(string $label, array $totals, Collection $months, string $color): array
    {
        return [
            'label' => $label,
            'data' => $months->map(fn (CarbonImmutable $month): int => $totals[$month->format('Y-m')] ?? 0)->all(),
            'backgroundColor' => $color,
            'borderColor' => $color,
            'borderRadius' => 4,
            'maxBarThickness' => 40,
        ];
    }

    protected function getOptions(): RawJs
    {
        // Tooltip menampilkan kedua seri sekaligus beserta selisihnya, dalam format rupiah.
        return RawJs::make(<<<'JS'
            {
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, boxHeight: 12 } },
                    tooltip: {
                        callbacks: {
                            label: (context) => context.dataset.label + ': Rp ' + context.parsed.y.toLocaleString('id-ID'),
                            footer: (items) => 'Net: Rp ' + (items[0].parsed.y - (items[1]?.parsed.y ?? 0)).toLocaleString('id-ID'),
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
