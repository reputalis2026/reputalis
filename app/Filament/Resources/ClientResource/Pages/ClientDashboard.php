<?php

namespace App\Filament\Resources\ClientResource\Pages;

use App\Filament\Resources\ClientResource;
use App\Models\Client;
use App\Models\ClientImprovementConfig;
use App\Models\ClientSectorPostal;
use App\Models\Employee;
use App\Models\SectorListing;
use App\Models\SectorPlace;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use App\Support\ClientDashboard\InternalReputationDateRange;
use App\Support\ClientDashboard\InternalReputationMetrics;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Support\Facades\Storage;

class ClientDashboard extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ClientResource::class;

    protected static string $view = 'filament.resources.client-resource.pages.client-dashboard';

    public string $activeReputationTab = 'internal';

    public string $range_type = InternalReputationDateRange::TYPE_ALL;

    public ?string $date_from = null;

    public ?string $date_to = null;

    public string $survey_history_grouping = InternalReputationMetrics::SURVEY_HISTORY_GROUPING_RANGE;

    public bool $showScoreTrendDetail = false;

    public ?string $selectedEmployeeId = null;

    public bool $showEmployeeDetail = false;

    public string $employee_detail_range_type = InternalReputationDateRange::TYPE_ALL;

    public ?string $employee_detail_date_from = null;

    public ?string $employee_detail_date_to = null;

    public ?string $selectedImprovementOptionId = null;

    public bool $showImprovementDetail = false;

    public string $improvement_detail_range_type = InternalReputationDateRange::TYPE_ALL;

    public ?string $improvement_detail_date_from = null;

    public ?string $improvement_detail_date_to = null;

    /** @var list<string> */
    public array $sectorPostalCodes = [''];

    public ?string $sectorPostalError = null;

    public bool $sectorPostalsOpen = false;

    public static function getNavigationLabel(): string
    {
        return __('client.menu.dashboard');
    }

    public function getTitle(): string|\Illuminate\Contracts\Support\Htmlable
    {
        if (\App\Support\ClientPanel::isActive()) {
            return $this->activeReputationTab === 'sector'
                ? __('client.dashboard.tabs.sector')
                : __('client.dashboard.tabs.internal');
        }

        return (string) ($this->getRecord()?->namecommercial ?? __('client.resource.model_label'));
    }

    public function getHeading(): string|\Illuminate\Contracts\Support\Htmlable
    {
        if (\App\Support\ClientPanel::isActive()) {
            return '';
        }

        return parent::getHeading();
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->authorizeAccess();
        \App\Support\ClientPanel::enterPreview($this->getClientRecord());

        $tab = request()->query('reputationTab');
        if (is_string($tab) && in_array($tab, ['internal', 'sector'], true)) {
            $this->activeReputationTab = $tab;
        }

        $this->loadSectorPostalCodes();
    }

    public function canEditSectorPostals(): bool
    {
        $user = auth()->user();

        return $user !== null
            && ($user->isSuperAdmin() || $user->isDistributor())
            && ClientResource::canView($this->getClientRecord());
    }

    public function toggleSectorPostals(): void
    {
        abort_unless($this->canEditSectorPostals(), 403);

        $this->sectorPostalsOpen = ! $this->sectorPostalsOpen;
    }

    public function addSectorPostalCode(): void
    {
        abort_unless($this->canEditSectorPostals(), 403);

        $this->sectorPostalsOpen = true;
        $this->sectorPostalCodes[] = '';
        $this->sectorPostalError = null;
    }

    public function removeSectorPostalCode(int $index): void
    {
        abort_unless($this->canEditSectorPostals(), 403);

        if (! array_key_exists($index, $this->sectorPostalCodes)) {
            return;
        }

        unset($this->sectorPostalCodes[$index]);
        $this->sectorPostalCodes = array_values($this->sectorPostalCodes);
        if ($this->sectorPostalCodes === []) {
            $this->sectorPostalCodes = [''];
        }
        $this->sectorPostalError = null;
    }

    public function saveSectorPostalCodes(): void
    {
        abort_unless($this->canEditSectorPostals(), 403);

        $codes = [];
        foreach ($this->sectorPostalCodes as $raw) {
            $digits = preg_replace('/\D/', '', (string) $raw) ?? '';
            if ($digits === '') {
                continue;
            }
            if (strlen($digits) !== 5) {
                $this->sectorPostalsOpen = true;
                $this->sectorPostalError = __('client.dashboard.sector.postal_invalid');

                return;
            }
            $codes[$digits] = $digits;
        }

        $codes = array_values($codes);
        if ($codes === []) {
            $this->sectorPostalsOpen = true;
            $this->sectorPostalError = __('client.dashboard.sector.postal_required');

            return;
        }

        $client = $this->getClientRecord();
        if (! SectorListing::query()->where('sector', (string) $client->sector)->exists()) {
            $this->sectorPostalsOpen = true;
            $this->sectorPostalError = __('client.dashboard.sector.postal_no_listing', [
                'places' => $this->sectorPlacesName($client),
            ]);

            return;
        }

        $missing = $this->postalCodesMissingFromSector($client, $codes);
        if ($missing !== []) {
            $this->sectorPostalsOpen = true;
            $this->sectorPostalError = __('client.dashboard.sector.postal_missing', [
                'place' => $this->sectorPlaceName($client),
                'code' => $missing[0],
            ]);

            return;
        }
        DB::transaction(function () use ($client, $codes): void {
            ClientSectorPostal::query()->where('client_id', $client->id)->delete();
            foreach ($codes as $code) {
                ClientSectorPostal::query()->create([
                    'client_id' => $client->id,
                    'postal_code' => $code,
                ]);
            }
        });

        $client->unsetRelation('sectorPostals');
        $this->sectorPostalError = null;
        $this->loadSectorPostalCodes();

        Notification::make()
            ->success()
            ->title(__('client.dashboard.sector.postal_saved'))
            ->send();
    }

    /**
     * @param  list<string>  $codes
     * @return list<string>
     */
    private function postalCodesMissingFromSector(Client $client, array $codes): array
    {
        $listingIds = SectorListing::query()
            ->where('sector', (string) $client->sector)
            ->pluck('id');

        if ($listingIds->isEmpty()) {
            return $codes;
        }

        $present = SectorPlace::query()
            ->whereIn('listing_id', $listingIds)
            ->whereIn('postal_code', $codes)
            ->distinct()
            ->pluck('postal_code')
            ->all();

        return array_values(array_diff($codes, $present));
    }

    private function sectorPlaceName(Client $client): string
    {
        return match ((string) $client->sector) {
            'Gimnasio' => __('client.dashboard.sector.place_gym'),
            'Clínica medicina estética', 'Clínicas dentales' => __('client.dashboard.sector.place_clinic'),
            default => __('client.dashboard.sector.place_pharmacy'),
        };
    }

    private function sectorPlacesName(Client $client): string
    {
        return match ((string) $client->sector) {
            'Gimnasio' => __('client.dashboard.sector.places_gym'),
            'Clínica medicina estética', 'Clínicas dentales' => __('client.dashboard.sector.places_clinic'),
            default => __('client.dashboard.sector.places_pharmacy'),
        };
    }

    private function loadSectorPostalCodes(): void
    {
        $codes = $this->getClientRecord()
            ->sectorPostals()
            ->pluck('postal_code')
            ->map(fn ($code): string => (string) $code)
            ->values()
            ->all();

        $this->sectorPostalCodes = $codes === [] ? [''] : $codes;
    }

    public function getMaxContentWidth(): MaxWidth|string|null
    {
        return MaxWidth::Full;
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function authorizeAccess(): void
    {
        abort_unless(ClientResource::canView($this->getClientRecord()), 403);
    }

    public function switchReputationTab(string $tab): void
    {
        $this->resetDetailModals();

        if ($tab === 'external') {
            $this->redirect(ReputacionExterna::getUrl(['record' => $this->getRecord()]));

            return;
        }

        if ($tab === 'sector') {
            $this->redirect(static::getUrl(['record' => $this->getRecord()]).'?reputationTab=sector');

            return;
        }

        $this->activeReputationTab = $tab === 'internal' ? 'internal' : 'internal';
    }

    public function setRangeType(string $rangeType): void
    {
        $this->resetDetailModals();
        $this->range_type = InternalReputationDateRange::normalizeRangeType($rangeType);
        $this->syncSurveyHistoryGroupingForRange();

        if ($this->range_type === InternalReputationDateRange::TYPE_CUSTOM) {
            $this->date_from = $this->getDefaultCustomDateFrom();
            $this->date_to = now()->toDateString();
            $this->syncSurveyHistoryGroupingForRange();

            return;
        }

        if ($this->range_type !== InternalReputationDateRange::TYPE_CUSTOM) {
            $this->date_from = null;
            $this->date_to = null;
        }
    }

    public function updated(string $property, mixed $value = null): void
    {
        if (in_array($property, ['date_from', 'date_to'], true)) {
            $this->resetDetailModals();
            $this->range_type = InternalReputationDateRange::TYPE_CUSTOM;
            $this->syncSurveyHistoryGroupingForRange();
        }
    }

    public function clearCustomRange(): void
    {
        $this->resetDetailModals();
        $this->date_from = null;
        $this->date_to = null;
        $this->range_type = InternalReputationDateRange::TYPE_ALL;
        $this->syncSurveyHistoryGroupingForRange();
    }

    public function setSurveyHistoryGrouping(string $grouping): void
    {
        if ($this->shouldForceSurveyHistoryHours()) {
            $this->survey_history_grouping = InternalReputationMetrics::SURVEY_HISTORY_GROUPING_HOURS;

            return;
        }

        $this->survey_history_grouping = InternalReputationMetrics::normalizeSurveyHistoryGrouping($grouping);
    }

    public function shouldForceSurveyHistoryHours(): bool
    {
        if (\App\Support\ClientPanel::isActive()) {
            return false;
        }

        return $this->range_type === InternalReputationDateRange::TYPE_TODAY;
    }

    private function syncSurveyHistoryGroupingForRange(): void
    {
        $this->survey_history_grouping = $this->shouldForceSurveyHistoryHours()
            ? InternalReputationMetrics::SURVEY_HISTORY_GROUPING_HOURS
            : InternalReputationMetrics::SURVEY_HISTORY_GROUPING_RANGE;
    }

    public function openScoreTrendDetail(): void
    {
        $this->showScoreTrendDetail = true;
    }

    public function closeScoreTrendDetail(): void
    {
        $this->showScoreTrendDetail = false;
    }

    public function openEmployeeDetail(string $employeeId): void
    {
        $isListed = collect($this->getEmployeeRanking())->contains(
            fn (array $employee): bool => $employee['id'] === $employeeId,
        );

        if (! $isListed) {
            return;
        }

        $this->selectedEmployeeId = $employeeId;
        $this->syncEmployeeDetailRangeFromDashboard();
        $this->showEmployeeDetail = true;
    }

    public function closeEmployeeDetail(): void
    {
        $this->resetEmployeeDetail();
    }

    public function setEmployeeDetailRangeType(string $rangeType): void
    {
        if (! $this->showEmployeeDetail) {
            return;
        }

        $normalized = $this->normalizeEmployeeDetailRangeType($rangeType);

        if ($normalized === InternalReputationDateRange::TYPE_CUSTOM) {
            return;
        }

        $this->employee_detail_range_type = $normalized;
        $this->employee_detail_date_from = null;
        $this->employee_detail_date_to = null;
    }

    /**
     * @return array<string, string>
     */
    public function getEmployeeDetailRangeTypeOptions(): array
    {
        if (\App\Support\ClientPanel::isActive()) {
            return [
                InternalReputationDateRange::TYPE_TODAY => __('client.dashboard.filters.pills.today'),
                InternalReputationDateRange::TYPE_LAST_WEEK => __('client.dashboard.filters.pills.last_week'),
                InternalReputationDateRange::TYPE_LAST_MONTH => __('client.dashboard.filters.pills.last_month'),
                InternalReputationDateRange::TYPE_LAST_YEAR => __('client.dashboard.filters.pills.last_year'),
                InternalReputationDateRange::TYPE_ALL => __('client.dashboard.filters.pills.all'),
            ];
        }

        return [
            InternalReputationDateRange::TYPE_TODAY => __('client.dashboard.employee_ranking.detail_filters.today'),
            InternalReputationDateRange::TYPE_LAST_WEEK => __('client.dashboard.employee_ranking.detail_filters.week'),
            InternalReputationDateRange::TYPE_LAST_MONTH => __('client.dashboard.employee_ranking.detail_filters.month'),
            InternalReputationDateRange::TYPE_ALL => __('client.dashboard.employee_ranking.detail_filters.years'),
        ];
    }

    public function openImprovementDetail(string $optionId): void
    {
        $isListed = collect($this->getImprovementRanking()['options'] ?? [])->contains(
            fn (array $option): bool => $option['id'] === $optionId,
        );

        if (! $isListed) {
            return;
        }

        $this->selectedImprovementOptionId = $optionId;
        $this->syncImprovementDetailRangeFromDashboard();
        $this->showImprovementDetail = true;
    }

    public function closeImprovementDetail(): void
    {
        $this->resetImprovementDetail();
    }

    public function setImprovementDetailRangeType(string $rangeType): void
    {
        if (! $this->showImprovementDetail) {
            return;
        }

        $normalized = $this->normalizeEmployeeDetailRangeType($rangeType);

        if ($normalized === InternalReputationDateRange::TYPE_CUSTOM) {
            return;
        }

        $this->improvement_detail_range_type = $normalized;
        $this->improvement_detail_date_from = null;
        $this->improvement_detail_date_to = null;
    }

    /**
     * @return array<string, string>
     */
    public function getImprovementDetailRangeTypeOptions(): array
    {
        return $this->getEmployeeDetailRangeTypeOptions();
    }

    /**
     * @return array{
     *     id: string,
     *     name: string,
     *     photo_url: string|null,
     *     initials: string,
     *     surveys: int,
     *     avg_score: string,
     *     avg_score_raw: float,
     *     gauge_percent: float,
     *     gauge_color: string,
     *     period_label: string,
     *     satisfied_pct: string,
     *     satisfied_pct_raw: float|null,
     *     satisfied_color: string,
     *     satisfied_chart_config: array{satisfiedPercent: float, satisfiedColor: string, satisfiedValue: string, trackColor: string},
     *     rating_groups: array<int, array{label: string, count: int, percentage: float, color: string}>,
     *     improvement_points: array<int, array{label: string, count: int, percentage: float}>,
     *     trend_chart_config: array{labels: array<int, string>, values: array<int, float|null>, seriesLabel: string, emptyLabel: string}
     * }|null
     */
    public function getSelectedEmployeeDetail(): ?array
    {
        if (! $this->showEmployeeDetail || ! $this->selectedEmployeeId) {
            return null;
        }

        $detailRange = $this->getEmployeeDetailDateRange();
        $employee = collect(app(InternalReputationMetrics::class)->getEmployeeScoreRanking(
            $this->getClientRecord()->id,
            $detailRange,
        ))->firstWhere('id', $this->selectedEmployeeId);

        if (! $employee) {
            $employee = $this->resolveEmployeeDetailFallback($this->selectedEmployeeId);

            if (! $employee) {
                return null;
            }
        }

        $avgScoreRaw = (float) $employee['avg_score'];
        $scoreColors = [
            1 => '#EE2737',
            2 => '#FF6A13',
            3 => '#FFB81C',
            4 => '#A4D65E',
            5 => '#00B140',
        ];
        $isClientPanel = \App\Support\ClientPanel::isActive();
        $trend = app(InternalReputationMetrics::class)->getEmployeeScoreTrend(
            $this->getClientRecord()->id,
            $this->selectedEmployeeId,
            $detailRange,
            $isClientPanel ? null : ($detailRange->isAll() ? 'year' : null),
            $isClientPanel,
        );
        $satisfiedMetrics = app(InternalReputationMetrics::class)->getEmployeeSatisfiedMetrics(
            $this->getClientRecord()->id,
            $this->selectedEmployeeId,
            $detailRange,
        );
        $improvementPoints = app(InternalReputationMetrics::class)->getEmployeeImprovementPoints(
            $this->getClientRecord()->id,
            $this->selectedEmployeeId,
            $detailRange,
            app()->getLocale(),
        );

        $trendValues = $trend['averages'];
        $trendOverall = null;
        if (\App\Support\ClientPanel::isActive()) {
            $runningSum = 0.0;
            $runningCount = 0;
            $cumulative = [];
            foreach ($trend['averages'] as $index => $average) {
                $count = (int) ($trend['counts'][$index] ?? 0);
                if ($count > 0 && $average !== null) {
                    $runningSum += ((float) $average) * $count;
                    $runningCount += $count;
                }
                $cumulative[] = $runningCount > 0 ? round($runningSum / $runningCount, 2) : null;
            }
            $trendValues = $cumulative;
            $trendOverall = $runningCount > 0 ? round($runningSum / $runningCount, 2) : null;
        }
        $rangeContext = $this->getEmployeeDetailRangeContextSummary($detailRange);
        $satisfiedPctRaw = $satisfiedMetrics['satisfied_pct'] !== null
            ? (float) $satisfiedMetrics['satisfied_pct']
            : null;

        return [
            'id' => (string) $employee['id'],
            'name' => (string) $employee['name'],
            'photo_url' => $employee['photo'] ? Storage::disk('public')->url($employee['photo']) : null,
            'initials' => $this->getEmployeeInitials((string) $employee['name']),
            'surveys' => (int) $employee['surveys'],
            'avg_score' => number_format($avgScoreRaw, 2, ',', ' '),
            'avg_score_raw' => $avgScoreRaw,
            'gauge_percent' => round(($avgScoreRaw / 5) * 100, 1),
            'gauge_color' => match (true) {
                $employee['surveys'] === 0 => '#9ca3af',
                $avgScoreRaw >= 4 => '#22c55e',
                $avgScoreRaw >= 3 => '#f59e0b',
                default => '#ef4444',
            },
            'period_label' => __('client.dashboard.employee_ranking.detail_period', [
                'from' => $rangeContext['date_from'],
                'to' => $rangeContext['date_to'],
            ]),
            'satisfied_pct' => $this->formatSatisfiedPercent($satisfiedPctRaw),
            'satisfied_pct_raw' => $satisfiedPctRaw,
            'satisfied_color' => $satisfiedPctRaw !== null && $satisfiedPctRaw > 50 ? '#22c55e' : '#fb7185',
            'satisfied_chart_config' => [
                'satisfiedPercent' => (float) ($satisfiedPctRaw ?? 0),
                'satisfiedColor' => $satisfiedPctRaw !== null && $satisfiedPctRaw > 50 ? '#22c55e' : '#fb7185',
                'satisfiedValue' => $this->formatSatisfiedPercent($satisfiedPctRaw),
                'trackColor' => '#e5e7eb',
            ],
            'rating_groups' => collect([1, 2, 3, 4, 5])
                ->map(fn (int $score): array => [
                    'label' => (string) $score,
                    'count' => (int) ($employee['score_counts'][$score] ?? 0),
                    'percentage' => (float) ($employee['score_percentages'][$score] ?? 0),
                    'color' => $scoreColors[$score],
                    'tooltip_bg' => $this->lightenHexColor($scoreColors[$score], 0.4),
                ])
                ->all(),
            'improvement_points' => $improvementPoints,
            'trend_chart_config' => [
                'labels' => $trend['labels'],
                'values' => $trendValues,
                'counts' => $trend['counts'] ?? [],
                'overallAverage' => $trendOverall,
                'granularity' => $trend['granularity'],
                'clientStyle' => \App\Support\ClientPanel::isActive(),
                'locale' => str_replace('_', '-', app()->getLocale()),
                'seriesLabel' => __('client.dashboard.score_trend.series_label'),
                'emptyLabel' => __('client.dashboard.score_trend.empty'),
            ],
        ];
    }

    /**
     * @return array{
     *     id: string,
     *     label: string,
     *     period_label: string,
     *     chart_config: array{
     *         labels: array<int, string>,
     *         values: array<int, float|null>,
     *         counts: array<int, int>,
     *         totals: array<int, int>,
     *         seriesLabel: string,
     *         yAxisLabel: string,
     *         emptyLabel: string
     *     },
     *     is_active: bool,
     *     employee_ranking: array<int, array{id: string, name: string, photo_url: string|null, initials: string, is_active: bool, count: int, percentage: float}>
     * }|null
     */
    public function getSelectedImprovementDetail(): ?array
    {
        if (! $this->showImprovementDetail || ! $this->selectedImprovementOptionId) {
            return null;
        }

        $detailRange = $this->getImprovementDetailDateRange();
        $trend = app(InternalReputationMetrics::class)->getImprovementOptionTrend(
            $this->getClientRecord()->id,
            $this->selectedImprovementOptionId,
            $detailRange,
            app()->getLocale(),
            \App\Support\ClientPanel::isActive(),
        );

        if (! $trend) {
            return null;
        }

        $chartValues = $trend['percentages'];
        $chartOverall = null;
        if (\App\Support\ClientPanel::isActive()) {
            $runningCount = 0;
            $runningTotal = 0;
            $cumulative = [];
            foreach ($trend['percentages'] as $index => $percentage) {
                $runningCount += (int) ($trend['counts'][$index] ?? 0);
                $runningTotal += (int) ($trend['totals'][$index] ?? 0);
                $cumulative[] = $runningCount > 0 && $runningTotal > 0
                    ? round(($runningCount / $runningTotal) * 100, 1)
                    : null;
            }
            $chartValues = $cumulative;
            $chartOverall = $runningCount > 0 && $runningTotal > 0
                ? round(($runningCount / $runningTotal) * 100, 1)
                : null;
        }

        $employeeRanking = collect(app(InternalReputationMetrics::class)->getImprovementOptionEmployeeRanking(
            $this->getClientRecord()->id,
            $this->selectedImprovementOptionId,
            $detailRange,
        ))
            ->map(fn (array $employee): array => [
                'id' => $employee['id'],
                'name' => $employee['name'],
                'photo_url' => $employee['photo'] ? Storage::disk('public')->url($employee['photo']) : null,
                'initials' => $this->getEmployeeInitials($employee['name']),
                'is_active' => (bool) ($employee['is_active'] ?? true),
                'count' => $employee['count'],
                'percentage' => $employee['percentage'],
            ])
            ->all();

        return [
            'id' => $trend['id'],
            'label' => $trend['label'],
            'is_active' => (bool) ($trend['is_active'] ?? true),
            'period_label' => __('client.dashboard.improvement_ranking.detail_period', [
                'period' => $trend['period_label'],
            ]),
            'chart_config' => [
                'labels' => $trend['labels'],
                'values' => $chartValues,
                'counts' => $trend['counts'],
                'totals' => $trend['totals'],
                'overallAverage' => $chartOverall,
                'granularity' => $trend['granularity'] ?? 'month',
                'clientStyle' => \App\Support\ClientPanel::isActive(),
                'locale' => str_replace('_', '-', app()->getLocale()),
                'seriesLabel' => __('client.dashboard.improvement_ranking.detail_series_label'),
                'yAxisLabel' => __('client.dashboard.improvement_ranking.detail_y_axis_label'),
                'emptyLabel' => __('client.dashboard.improvement_ranking.detail_empty'),
            ],
            'employee_ranking' => $employeeRanking,
        ];
    }

    public function getSectorComparison(): array
    {
        $client = $this->getClientRecord();

        return app(\App\Support\SectorComparison\SectorListingComparison::class)->dashboard($client)
            ?? app(\App\Support\SectorComparison\FakeSectorComparisonBuilder::class)->build($client);
    }

    /**
     * @return array<string, array{label: string, badge?: int|null}>
     */
    public function getReputationTabs(): array
    {
        $unread = (int) $this->getClientRecord()
            ->externalReputationAlerts()
            ->unread()
            ->count();

        return [
            'internal' => [
                'label' => __('client.dashboard.tabs.internal'),
            ],
            'external' => [
                'label' => __('client.dashboard.tabs.external'),
                'badge' => null,
            ],
            'sector' => [
                'label' => __('client.dashboard.tabs.sector'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getRangeTypeOptions(): array
    {
        return [
            InternalReputationDateRange::TYPE_ALL => __('client.dashboard.filters.range_types.all'),
            InternalReputationDateRange::TYPE_LAST_MONTH => __('client.dashboard.filters.range_types.last_month'),
            InternalReputationDateRange::TYPE_LAST_WEEK => __('client.dashboard.filters.range_types.last_week'),
            InternalReputationDateRange::TYPE_LAST_YEAR => __('client.dashboard.filters.range_types.last_year'),
            InternalReputationDateRange::TYPE_TODAY => __('client.dashboard.filters.range_types.today'),
            InternalReputationDateRange::TYPE_CUSTOM => __('client.dashboard.filters.range_types.custom'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getClientRangePillOptions(): array
    {
        return [
            InternalReputationDateRange::TYPE_ALL => __('client.dashboard.filters.pills.all'),
            InternalReputationDateRange::TYPE_TODAY => __('client.dashboard.filters.pills.today'),
            InternalReputationDateRange::TYPE_LAST_WEEK => __('client.dashboard.filters.pills.last_week'),
            InternalReputationDateRange::TYPE_LAST_MONTH => __('client.dashboard.filters.pills.last_month'),
            InternalReputationDateRange::TYPE_LAST_YEAR => __('client.dashboard.filters.pills.last_year'),
            InternalReputationDateRange::TYPE_CUSTOM => __('client.dashboard.filters.pills.custom'),
        ];
    }

    public function getActiveRangeLabel(): string
    {
        $range = $this->getInternalReputationDateRange();

        if (! $range->isCustom()) {
            return $this->getRangeTypeOptions()[$range->rangeType]
                ?? __('client.dashboard.filters.range_types.all');
        }

        [$from, $until] = $range->bounds();

        if ($from && $until) {
            return __('client.dashboard.filters.active_custom_between', [
                'from' => $from->format('d/m/Y'),
                'until' => $until->format('d/m/Y'),
            ]);
        }

        if ($from) {
            return __('client.dashboard.filters.active_custom_from', [
                'from' => $from->format('d/m/Y'),
            ]);
        }

        if ($until) {
            return __('client.dashboard.filters.active_custom_until', [
                'until' => $until->format('d/m/Y'),
            ]);
        }

        return __('client.dashboard.filters.custom_invalid');
    }

    /**
     * @return array{label: string, total_surveys: int, date_from: string, date_to: string}
     */
    public function getRangeContextSummary(): array
    {
        $range = $this->getInternalReputationDateRange();
        [$from, $to] = $range->bounds();

        if ($range->isAll()) {
            $from = $this->getClientStartDate();
            $to = now();
        }

        $metrics = $this->getInternalCsatMetrics();

        return [
            'label' => $this->getActiveRangeLabel(),
            'total_surveys' => (int) $metrics['total'],
            'date_from' => $from ? $from->format('d/m/Y') : __('common.placeholders.empty'),
            'date_to' => $to ? $to->format('d/m/Y') : now()->format('d/m/Y'),
        ];
    }

    /**
     * @return array{
     *     avg_score: string,
     *     avg_score_precise: string,
     *     avg_score_raw: float|null,
     *     avg_delta: float|null,
     *     avg_delta_formatted: string|null,
     *     avg_delta_positive: bool|null,
     *     gauge_percent: float,
     *     gauge_color: string,
     *     satisfied_pct: string,
     *     satisfied_pct_raw: float|null,
     *     total_surveys: int,
     *     today_count: int,
     *     positive_scores_hint: string,
     *     score_breakdown: array<int, array{score: int, count: int, percentage: float}>
     * }
     */
    public function getMainReputationSummary(): array
    {
        $metrics = $this->getInternalCsatMetrics();
        $avgScoreRaw = $metrics['avg_score'] !== null ? (float) $metrics['avg_score'] : null;
        $satisfiedPctRaw = $metrics['satisfied_pct'] !== null ? (float) $metrics['satisfied_pct'] : null;
        $avgDelta = $this->getMonthOverMonthScoreDelta();

        return [
            'avg_score' => $avgScoreRaw !== null
                ? number_format($avgScoreRaw, 1, ',', ' ')
                : __('common.placeholders.empty'),
            'avg_score_precise' => $avgScoreRaw !== null
                ? number_format($avgScoreRaw, 2, ',', '')
                : __('common.placeholders.empty'),
            'avg_score_raw' => $avgScoreRaw,
            'avg_delta' => $avgDelta,
            'avg_delta_formatted' => $avgDelta !== null
                ? ($avgDelta >= 0 ? '+' : '').number_format($avgDelta, 2, ',', '')
                : null,
            'avg_delta_positive' => $avgDelta !== null ? $avgDelta >= 0 : null,
            'gauge_percent' => $avgScoreRaw !== null ? round(($avgScoreRaw / 5) * 100, 1) : 0.0,
            'gauge_color' => match (true) {
                $avgScoreRaw === null => '#9ca3af',
                $avgScoreRaw >= 4 => '#22c55e',
                $avgScoreRaw >= 3 => '#f59e0b',
                default => '#ef4444',
            },
            'satisfied_pct' => $this->formatSatisfiedPercent($satisfiedPctRaw),
            'satisfied_pct_raw' => $satisfiedPctRaw,
            'total_surveys' => (int) $metrics['total'],
            'today_count' => (int) ($metrics['today_count'] ?? 0),
            'positive_scores_hint' => __('client.dashboard.hero.positive_scores_hint', [
                'scores' => $this->formatPositiveScoreList($this->getPositiveScores()),
            ]),
            'score_breakdown' => app(InternalReputationMetrics::class)->getScoreBreakdown(
                $this->getClientRecord()->id,
                $this->getInternalReputationDateRange(),
            ),
        ];
    }

    /**
     * @return array<int, array{label: string, value: string, description: string}>
     */
    public function getCsatSummary(): array
    {
        $metrics = $this->getInternalCsatMetrics();

        return [
            [
                'label' => __('client.dashboard.csat.avg_score'),
                'value' => $metrics['avg_score'] !== null
                    ? number_format((float) $metrics['avg_score'], 1, ',', ' ')
                    : __('common.placeholders.empty'),
                'description' => __('client.dashboard.csat.avg_score_description'),
            ],
            [
                'label' => __('client.dashboard.csat.total_surveys'),
                'value' => (string) $metrics['total'],
                'description' => __('client.dashboard.csat.total_surveys_description'),
            ],
            [
                'label' => __('client.dashboard.csat.satisfied_percent'),
                'value' => $this->formatSatisfiedPercent(
                    $metrics['satisfied_pct'] !== null ? (float) $metrics['satisfied_pct'] : null,
                ),
                'description' => __('client.dashboard.csat.satisfied_percent_description'),
            ],
            [
                'label' => __('client.dashboard.csat.surveys_today'),
                'value' => (string) $metrics['today_count'],
                'description' => __('client.dashboard.csat.surveys_today_description'),
            ],
        ];
    }

    public function getInternalReputationDateRange(): InternalReputationDateRange
    {
        return InternalReputationDateRange::fromState(
            $this->range_type,
            $this->date_from,
            $this->date_to,
        );
    }

    /**
     * @return array{status: string, status_label: string, mentions: int, detected_points: int, top_point_label: string}
     */
    public function getSurveySummary(): array
    {
        $config = $this->getClientRecord()
            ->improvementConfig()
            ->withCount('options')
            ->first();

        $optionsCount = (int) ($config?->options_count ?? 0);
        $status = match (true) {
            ! $config => 'missing',
            $optionsCount < 2 => 'incomplete',
            default => 'configured',
        };

        $rangeSummary = app(InternalReputationMetrics::class)->getImprovementSummary(
            $this->getClientRecord()->id,
            $this->getInternalReputationDateRange(),
        );

        return [
            'status' => $status,
            'status_label' => __("client.dashboard.survey.status.{$status}"),
            'mentions' => $rangeSummary['mentions'],
            'detected_points' => $rangeSummary['detected_points'],
            'top_point_label' => $rangeSummary['top_point_label'] ?? __('client.dashboard.survey.no_top_point'),
        ];
    }

    /**
     * @return array{question: string, total_surveys: int, options: array<int, array{id: string, label: string, count: int, percentage: float}>}
     */
    public function getImprovementRanking(): array
    {
        return app(InternalReputationMetrics::class)->getImprovementOptionRanking(
            $this->getClientRecord()->id,
            $this->getInternalReputationDateRange(),
            app()->getLocale(),
        );
    }

    /**
     * @return array{surveys: int, rated_employees: int, avg_score: string}
     */
    public function getEmployeesSummary(): array
    {
        $rangeSummary = app(InternalReputationMetrics::class)->getEmployeeSummary(
            $this->getClientRecord()->id,
            $this->getInternalReputationDateRange(),
        );

        return [
            'surveys' => $rangeSummary['surveys'],
            'rated_employees' => $rangeSummary['rated_employees'],
            'avg_score' => $rangeSummary['avg_score'] !== null
                ? number_format((float) $rangeSummary['avg_score'], 1, ',', ' ')
                : __('common.placeholders.empty'),
        ];
    }

    /**
     * @return array<int, array{id: string, name: string, photo_url: string|null, initials: string, is_active: bool, surveys: int, avg_score: string, avg_score_raw: float, gauge_percent: float, gauge_color: string, score_counts: array<int, int>, score_percentages: array<int, float>}>
     */
    public function getEmployeeRanking(): array
    {
        return collect(app(InternalReputationMetrics::class)->getEmployeeScoreRanking(
            $this->getClientRecord()->id,
            $this->getInternalReputationDateRange(),
        ))
            ->map(function (array $employee): array {
                $avgScoreRaw = (float) $employee['avg_score'];
                $surveys = (int) $employee['surveys'];

                return [
                    'id' => $employee['id'],
                    'name' => $employee['name'],
                    'photo_url' => $employee['photo'] ? Storage::disk('public')->url($employee['photo']) : null,
                    'initials' => $this->getEmployeeInitials($employee['name']),
                    'is_active' => (bool) ($employee['is_active'] ?? true),
                    'surveys' => $surveys,
                    'avg_score' => number_format($avgScoreRaw, 2, ',', ' '),
                    'avg_score_raw' => $avgScoreRaw,
                    'gauge_percent' => round(($avgScoreRaw / 5) * 100, 1),
                    'gauge_color' => match (true) {
                        $surveys === 0 => '#9ca3af',
                        $avgScoreRaw >= 4 => '#22c55e',
                        $avgScoreRaw >= 3 => '#f59e0b',
                        default => '#ef4444',
                    },
                    'score_counts' => $employee['score_counts'],
                    'score_percentages' => $employee['score_percentages'],
                ];
            })
            ->all();
    }

    /**
     * @return array{labels: array<int, string>, counts: array<int, int>, cumulative?: array<int, int>, baseline?: int, granularity: string, grouping: string, total: int}
     */
    public function getSurveyHistory(): array
    {
        $grouping = \App\Support\ClientPanel::isActive()
            ? InternalReputationMetrics::SURVEY_HISTORY_GROUPING_RANGE
            : $this->survey_history_grouping;

        return app(InternalReputationMetrics::class)->getSurveyHistory(
            $this->getClientRecord()->id,
            $this->getInternalReputationDateRange(),
            $grouping,
        );
    }

    public function getSurveyGrowthChip(int $rangeIncrement): string
    {
        if ($this->range_type === InternalReputationDateRange::TYPE_ALL) {
            return __('client.dashboard.survey_growth.total', [
                'count' => number_format($rangeIncrement, 0, ',', '.'),
            ]);
        }

        $formatted = ($rangeIncrement >= 0 ? '+' : '').number_format($rangeIncrement, 0, ',', '.');

        $key = match ($this->range_type) {
            InternalReputationDateRange::TYPE_TODAY => 'today',
            InternalReputationDateRange::TYPE_LAST_WEEK => 'last_week',
            InternalReputationDateRange::TYPE_LAST_MONTH => 'last_month',
            InternalReputationDateRange::TYPE_LAST_YEAR => 'last_year',
            default => 'period',
        };

        return __('client.dashboard.survey_growth.'.$key, ['count' => $formatted]);
    }

    public function getSurveysThisMonth(): int
    {
        return app(InternalReputationMetrics::class)->getSurveysThisMonth(
            $this->getClientRecord()->id,
        );
    }

    /**
     * @return array{
     *     labels: array<int, string>,
     *     averages: array<int, float|null>,
     *     counts: array<int, int>,
     *     rows: array<int, array{label: string, count: int, average: float|null}>,
     *     granularity: string
     * }
     */
    public function getScoreTrend(): array
    {
        return app(InternalReputationMetrics::class)->getScoreTrend(
            $this->getClientRecord()->id,
            $this->getInternalReputationDateRange(),
            \App\Support\ClientPanel::isActive(),
        );
    }

    /**
     * @return array{last_call_at: mixed, next_call_at: mixed, next_overdue: bool, total: int}|null
     */
    public function getCallsSummary(): ?array
    {
        if (! $this->canSeeCalls()) {
            return null;
        }

        $client = $this->getClientRecord();
        $nextCallAt = $client->next_call_at;
        $callsQuery = app(InternalReputationMetrics::class)->applyDateRange(
            $client->calls()->getQuery(),
            $this->getInternalReputationDateRange(),
            'called_at',
        );

        return [
            'last_call_at' => (clone $callsQuery)->latest('called_at')->first()?->called_at,
            'next_call_at' => $nextCallAt,
            'next_overdue' => $nextCallAt ? $nextCallAt->isPast() : false,
            'total' => (clone $callsQuery)->count(),
        ];
    }

    public function canSeeCalls(): bool
    {
        $user = auth()->user();
        $client = $this->getClientRecord();

        if (! $user) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isDistributor()) {
            return $client->created_by === $user->id;
        }

        return false;
    }

    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        if (! isset($parameters['record'])) {
            return false;
        }

        return ClientResource::canView($parameters['record']);
    }

    protected function getClientRecord(): Client
    {
        /** @var Client $client */
        $client = $this->getRecord();

        return $client;
    }

    private function getDefaultCustomDateFrom(): string
    {
        $date = $this->getClientStartDate();

        return $date ? $date->toDateString() : now()->toDateString();
    }

    private function getClientStartDate(): ?\Illuminate\Support\Carbon
    {
        $client = $this->getClientRecord();

        return $client->fecha_inicio_alta ?: $client->created_at;
    }

    private function getEmployeeInitials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];

        return collect($parts)
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->join('');
    }

    /**
     * @return array{avg_score: float|null, total: int, satisfied_pct: float|null, today_count: int}
     */
    private function getInternalCsatMetrics(): array
    {
        return app(InternalReputationMetrics::class)->getCsatMetrics(
            $this->getClientRecord()->id,
            $this->getInternalReputationDateRange(),
        );
    }

    private function resetEmployeeDetail(): void
    {
        $this->showEmployeeDetail = false;
        $this->selectedEmployeeId = null;
        $this->employee_detail_range_type = InternalReputationDateRange::TYPE_ALL;
        $this->employee_detail_date_from = null;
        $this->employee_detail_date_to = null;
    }

    private function resetImprovementDetail(): void
    {
        $this->showImprovementDetail = false;
        $this->selectedImprovementOptionId = null;
        $this->improvement_detail_range_type = InternalReputationDateRange::TYPE_ALL;
        $this->improvement_detail_date_from = null;
        $this->improvement_detail_date_to = null;
    }

    private function resetDetailModals(): void
    {
        $this->resetEmployeeDetail();
        $this->resetImprovementDetail();
    }

    private function getEmployeeDetailDateRange(): InternalReputationDateRange
    {
        $rangeType = $this->normalizeEmployeeDetailRangeType($this->employee_detail_range_type);

        if ($rangeType === InternalReputationDateRange::TYPE_CUSTOM) {
            return InternalReputationDateRange::fromState(
                InternalReputationDateRange::TYPE_CUSTOM,
                $this->employee_detail_date_from,
                $this->employee_detail_date_to,
            );
        }

        return InternalReputationDateRange::fromState($rangeType, null, null);
    }

    private function normalizeEmployeeDetailRangeType(?string $rangeType): string
    {
        $rangeType = (string) $rangeType;

        return in_array($rangeType, [
            InternalReputationDateRange::TYPE_TODAY,
            InternalReputationDateRange::TYPE_LAST_WEEK,
            InternalReputationDateRange::TYPE_LAST_MONTH,
            InternalReputationDateRange::TYPE_LAST_YEAR,
            InternalReputationDateRange::TYPE_ALL,
            InternalReputationDateRange::TYPE_CUSTOM,
        ], true)
            ? $rangeType
            : InternalReputationDateRange::TYPE_ALL;
    }

    private function syncEmployeeDetailRangeFromDashboard(): void
    {
        if ($this->range_type === InternalReputationDateRange::TYPE_CUSTOM) {
            $this->employee_detail_range_type = InternalReputationDateRange::TYPE_CUSTOM;
            $this->employee_detail_date_from = $this->date_from;
            $this->employee_detail_date_to = $this->date_to;

            return;
        }

        if ($this->range_type === InternalReputationDateRange::TYPE_LAST_YEAR) {
            if (\App\Support\ClientPanel::isActive()) {
                $this->employee_detail_range_type = InternalReputationDateRange::TYPE_LAST_YEAR;
                $this->employee_detail_date_from = null;
                $this->employee_detail_date_to = null;

                return;
            }

            $range = InternalReputationDateRange::fromState(
                InternalReputationDateRange::TYPE_LAST_YEAR,
                null,
                null,
            );
            [$from, $to] = $range->bounds();
            $this->employee_detail_range_type = InternalReputationDateRange::TYPE_CUSTOM;
            $this->employee_detail_date_from = $from?->toDateString();
            $this->employee_detail_date_to = $to?->toDateString();

            return;
        }

        $this->employee_detail_range_type = $this->normalizeEmployeeDetailRangeType($this->range_type);
        $this->employee_detail_date_from = null;
        $this->employee_detail_date_to = null;
    }

    private function getImprovementDetailDateRange(): InternalReputationDateRange
    {
        $rangeType = $this->normalizeEmployeeDetailRangeType($this->improvement_detail_range_type);

        if ($rangeType === InternalReputationDateRange::TYPE_CUSTOM) {
            return InternalReputationDateRange::fromState(
                InternalReputationDateRange::TYPE_CUSTOM,
                $this->improvement_detail_date_from,
                $this->improvement_detail_date_to,
            );
        }

        return InternalReputationDateRange::fromState($rangeType, null, null);
    }

    private function syncImprovementDetailRangeFromDashboard(): void
    {
        if ($this->range_type === InternalReputationDateRange::TYPE_CUSTOM) {
            $this->improvement_detail_range_type = InternalReputationDateRange::TYPE_CUSTOM;
            $this->improvement_detail_date_from = $this->date_from;
            $this->improvement_detail_date_to = $this->date_to;

            return;
        }

        if ($this->range_type === InternalReputationDateRange::TYPE_LAST_YEAR) {
            if (\App\Support\ClientPanel::isActive()) {
                $this->improvement_detail_range_type = InternalReputationDateRange::TYPE_LAST_YEAR;
                $this->improvement_detail_date_from = null;
                $this->improvement_detail_date_to = null;

                return;
            }

            $range = InternalReputationDateRange::fromState(
                InternalReputationDateRange::TYPE_LAST_YEAR,
                null,
                null,
            );
            [$from, $to] = $range->bounds();
            $this->improvement_detail_range_type = InternalReputationDateRange::TYPE_CUSTOM;
            $this->improvement_detail_date_from = $from?->toDateString();
            $this->improvement_detail_date_to = $to?->toDateString();

            return;
        }

        $this->improvement_detail_range_type = $this->normalizeEmployeeDetailRangeType($this->range_type);
        $this->improvement_detail_date_from = null;
        $this->improvement_detail_date_to = null;
    }

    /**
     * @return array{date_from: string, date_to: string}
     */
    private function getEmployeeDetailRangeContextSummary(InternalReputationDateRange $range): array
    {
        [$from, $to] = $range->bounds();

        if ($range->isAll()) {
            $from = $this->getClientStartDate();
            $to = now();
        }

        return [
            'date_from' => $from ? $from->format('d/m/Y') : __('common.placeholders.empty'),
            'date_to' => $to ? $to->format('d/m/Y') : now()->format('d/m/Y'),
        ];
    }

    /**
     * @return array{id: string, name: string, photo: string|null, is_active: bool, surveys: int, avg_score: float, score_counts: array<int, int>, score_percentages: array<int, float>}|null
     */
    private function resolveEmployeeDetailFallback(string $employeeId): ?array
    {
        $employee = Employee::query()
            ->where('client_id', $this->getClientRecord()->id)
            ->whereKey($employeeId)
            ->first();

        if (! $employee) {
            return null;
        }

        $scoreCounts = collect([1, 2, 3, 4, 5])
            ->mapWithKeys(fn (int $score): array => [$score => 0])
            ->all();

        return [
            'id' => (string) $employee->id,
            'name' => (string) $employee->name,
            'photo' => $employee->photo ? (string) $employee->photo : null,
            'is_active' => (bool) $employee->is_active,
            'surveys' => 0,
            'avg_score' => 0.0,
            'score_counts' => $scoreCounts,
            'score_percentages' => collect($scoreCounts)
                ->map(fn (): float => 0.0)
                ->all(),
        ];
    }

    private function getMonthOverMonthScoreDelta(): ?float
    {
        $metrics = app(InternalReputationMetrics::class);
        $clientId = $this->getClientRecord()->id;
        $monthStart = now()->copy()->startOfMonth();

        $thisMonth = InternalReputationDateRange::fromState(
            InternalReputationDateRange::TYPE_CUSTOM,
            $monthStart->toDateString(),
            now()->toDateString(),
        );
        $currentAvg = $metrics->getCsatMetrics($clientId, $thisMonth)['avg_score'];
        if ($currentAvg === null) {
            return null;
        }

        $baseline = $metrics->getCsatMetrics($clientId, InternalReputationDateRange::fromState(
            InternalReputationDateRange::TYPE_CUSTOM,
            $monthStart->copy()->subMonth()->toDateString(),
            $monthStart->copy()->subDay()->toDateString(),
        ))['avg_score'];

        if ($baseline === null) {
            $baseline = $metrics->getCsatMetrics($clientId, InternalReputationDateRange::fromState(
                InternalReputationDateRange::TYPE_CUSTOM,
                null,
                $monthStart->copy()->subDay()->toDateString(),
            ))['avg_score'];
        }

        if ($baseline === null && now()->day > 1) {
            $baseline = $metrics->getCsatMetrics($clientId, InternalReputationDateRange::fromState(
                InternalReputationDateRange::TYPE_CUSTOM,
                $monthStart->toDateString(),
                now()->copy()->subDay()->toDateString(),
            ))['avg_score'];
        }

        if ($baseline === null) {
            return null;
        }

        return round((float) $currentAvg - (float) $baseline, 2);
    }

    /**
     * @return array<int, int>
     */
    private function getPositiveScores(): array
    {
        return $this->getClientRecord()->improvementConfig?->positiveScores()
            ?? ClientImprovementConfig::defaultPositiveScores();
    }

    /**
     * @param  array<int, int>  $scores
     */
    private function formatPositiveScoreList(array $scores): string
    {
        $scores = array_values(array_unique(array_map('intval', $scores)));
        sort($scores);

        if ($scores === []) {
            $scores = ClientImprovementConfig::defaultPositiveScores();
        }

        if (count($scores) === 1) {
            return (string) $scores[0];
        }

        $last = (string) array_pop($scores);

        return implode(', ', $scores).' '.__('client.dashboard.hero.and').' '.$last;
    }

    private function formatSatisfiedPercent(?float $value): string
    {
        if ($value === null) {
            return __('common.placeholders.empty');
        }

        $rounded = round($value, 1);
        $decimals = abs($rounded - round($rounded)) < 0.001 ? 0 : 1;

        return number_format($rounded, $decimals, ',', ' ').'%';
    }

    private function lightenHexColor(string $hex, float $ratio = 0.38): string
    {
        $normalized = ltrim($hex, '#');

        if (strlen($normalized) !== 6) {
            return '#f3f4f6';
        }

        $channels = [
            hexdec(substr($normalized, 0, 2)),
            hexdec(substr($normalized, 2, 2)),
            hexdec(substr($normalized, 4, 2)),
        ];

        $mixed = array_map(
            fn (int $channel): int => (int) round($channel + (255 - $channel) * $ratio),
            $channels,
        );

        return sprintf('#%02x%02x%02x', $mixed[0], $mixed[1], $mixed[2]);
    }
}
