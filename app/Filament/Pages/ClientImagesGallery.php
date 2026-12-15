<?php

namespace App\Filament\Pages;

use App\Models\ToolImage;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientImagesGallery extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static string $view = 'filament.pages.client-images-gallery';

    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return __('panel.tool_images.title');
    }

    public function getTitle(): string
    {
        return __('panel.tool_images.title');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('panel.navigation_groups.configuration');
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
        $user = auth()->user();

        return $user?->isSuperAdmin() === true || $user?->isDistributor() === true;
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')
                    ->label(__('common.fields.name'))
                    ->required()
                    ->maxLength(255),
                FileUpload::make('image')
                    ->label(__('panel.tool_images.image'))
                    ->acceptedFileTypes([
                        'image/png',
                        'image/jpeg',
                        'image/webp',
                        'image/gif',
                    ])
                    ->required()
                    ->disk('public')
                    ->directory('tool-images')
                    ->maxSize(15360)
                    ->validationAttribute(__('panel.tool_images.image'))
                    ->validationMessages([
                        'mimetypes' => __('panel.tool_images.mimetypes'),
                        'uploaded' => __('panel.tool_images.uploaded'),
                        'required' => __('panel.tool_images.required'),
                        'max' => __('panel.tool_images.max'),
                    ]),
            ])
            ->columns(2)
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $path = Arr::first(Arr::wrap($state['image'] ?? null));
        $name = trim((string) ($state['name'] ?? ''));

        if ($name === '' || ! is_string($path) || $path === '' || ! Storage::disk('public')->exists($path)) {
            Notification::make()
                ->danger()
                ->title(__('panel.tool_images.invalid'))
                ->send();

            return;
        }

        ToolImage::query()->create([
            'name' => $name,
            'path' => $path,
            'uploaded_by' => auth()->id(),
        ]);

        $this->form->fill();

        Notification::make()
            ->success()
            ->title(__('panel.tool_images.saved'))
            ->send();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => ToolImage::query()->orderByDesc('created_at'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('common.fields.name'))
                    ->searchable()
                    ->sortable(),
            ])
            ->searchPlaceholder(__('panel.tool_images.search'))
            ->actions([
                Action::make('download')
                    ->label(__('panel.tool_images.download'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(fn (ToolImage $record): StreamedResponse => $this->download($record->id)),
                Action::make('delete')
                    ->label(__('common.actions.delete'))
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('panel.tool_images.delete_confirm'))
                    ->modalDescription('')
                    ->modalSubmitActionLabel(__('common.actions.delete'))
                    ->modalCancelActionLabel(__('common.actions.cancel'))
                    ->action(function (ToolImage $record): void {
                        $this->deleteImage($record->id);
                    }),
            ])
            ->emptyStateHeading(fn (): string => filled($this->getTableSearch())
                ? __('panel.tool_images.empty_search')
                : __('panel.tool_images.empty'))
            ->emptyStateDescription(null)
            ->emptyStateIcon('heroicon-o-photo');
    }

    public function download(string $imageId): StreamedResponse
    {
        abort_unless(static::canAccess(), 403);

        $image = ToolImage::query()->findOrFail($imageId);
        abort_unless(Storage::disk('public')->exists($image->path), 404);

        return Storage::disk('public')->download($image->path, $image->downloadFilename());
    }

    public function deleteImage(string $imageId): void
    {
        abort_unless(static::canAccess(), 403);

        $image = ToolImage::query()->findOrFail($imageId);
        Storage::disk('public')->delete($image->path);
        $image->delete();

        Notification::make()
            ->success()
            ->title(__('panel.tool_images.deleted'))
            ->send();
    }
}
