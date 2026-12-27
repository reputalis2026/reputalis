<?php

namespace App\Filament\Pages;

use App\Models\Sector;
use App\Models\SectorListing;
use App\Support\SectorComparison\SectorListingImporter;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SectorListings extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-table-cells';

    protected static ?string $slug = 'sector-listings';

    protected static string $view = 'filament.pages.sector-listings';

    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return __('panel.sector_listings.title');
    }

    public function getTitle(): string
    {
        return __('panel.sector_listings.title');
    }

    public function getMaxContentWidth(): \Filament\Support\Enums\MaxWidth|string|null
    {
        return \Filament\Support\Enums\MaxWidth::Full;
    }

    public function getPanelBackUrl(): string
    {
        return AdditionalTools::getUrl();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isSuperAdmin() === true;
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('sector')
                    ->label(__('panel.sector_listings.sector'))
                    ->options(fn (): array => Sector::query()->orderBy('sort_order')->pluck('name', 'name')->all())
                    ->required()
                    ->native(false),
                FileUpload::make('file')
                    ->label(__('panel.sector_listings.file'))
                    ->helperText(__('panel.sector_listings.help'))
                    ->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/octet-stream',
                    ])
                    ->required()
                    ->disk('local')
                    ->directory('sector-listings')
                    ->maxSize(15360)
                    ->rules(['required', 'file', 'extensions:xlsx']),
            ])
            ->columns(2)
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $sector = trim((string) ($state['sector'] ?? ''));
        $path = Arr::first(Arr::wrap($state['file'] ?? null));

        if ($sector === '' || ! is_string($path) || $path === '' || ! Storage::disk('local')->exists($path)) {
            Notification::make()
                ->danger()
                ->title(__('panel.sector_listings.errors.file'))
                ->send();

            return;
        }

        $absolute = Storage::disk('local')->path($path);

        try {
            $listing = app(SectorListingImporter::class)->addListing(
                $sector,
                $absolute,
                basename($path),
            );
        } catch (RuntimeException $exception) {
            $this->form->fill();
            Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->send();

            return;
        } finally {
            Storage::disk('local')->delete($path);
        }

        $this->form->fill();

        Notification::make()
            ->success()
            ->title(__('panel.sector_listings.saved', [
                'count' => number_format($listing->place_count, 0, ',', '.'),
                'sector' => $listing->sector,
            ]))
            ->send();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => SectorListing::query()->orderByDesc('created_at'))
            ->columns([
                TextColumn::make('sector')
                    ->label(__('panel.sector_listings.sector')),
                TextColumn::make('place_count')
                    ->label(__('panel.sector_listings.count'))
                    ->numeric(),
                TextColumn::make('updated_at')
                    ->label(__('panel.sector_listings.uploaded_at'))
                    ->dateTime('d/m/Y H:i')
                    ->timezone('Europe/Madrid'),
            ])
            ->emptyStateHeading(__('panel.sector_listings.empty'))
            ->emptyStateDescription(null)
            ->emptyStateIcon('heroicon-o-table-cells');
    }
}
