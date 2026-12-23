<?php

namespace App\Filament\Pages;

use App\Models\Chocolate;
use App\Models\Product;
use App\Support\Price;
use App\Support\QuickOrder;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/** The short order page sent in WhatsApp: its link, its three boxes, its bar. */
class QuickOrderSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-link';

    protected static ?string $navigationGroup = 'Mağaza';

    protected static ?string $navigationLabel = 'WhatsApp sifariş linki';

    protected static ?string $title = 'WhatsApp sifariş linki';

    protected static ?string $slug = 'whatsapp-sifaris-linki';

    protected static string $view = 'filament.pages.quick-order-settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function mount(): void
    {
        $this->form->fill(QuickOrder::settings());
    }

    public function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            Forms\Components\Section::make('Səhifə')->schema([
                Forms\Components\Toggle::make('enabled')->label('Sifariş qəbul olunur')
                    ->helperText('Söndürsəniz, linki açan müştəri «hazırda sifariş qəbul olunmur» yazısını görür.'),
                Forms\Components\Select::make('boxes')->label('Səhifədəki 3 qutu')
                    ->multiple()->maxItems(QuickOrder::BOXES)->searchable()
                    ->options(fn () => QuickOrder::candidates()
                        ->mapWithKeys(fn (Product $box) => [$box->id => $box->name.' · '.Price::format(QuickOrder::price($box))])->all())
                    ->helperText('Boş qoysanız, ən çox sifariş olunan 3 qutu özü seçilir. Ulduz xəritəsi, küçə xəritəsi və üz kəsimi olan dizaynlar burada yoxdur.'),
                Forms\Components\Select::make('chocolate_id')->label('Qutunun içindəki şokolad')
                    ->searchable()->placeholder('Ən ucuz şokolad')
                    ->options(fn () => Chocolate::shown()->get()
                        ->mapWithKeys(fn (Chocolate $bar) => [$bar->id => $bar->name.' · '.Price::format($bar->price())])->all())
                    ->helperText('Müştəri şokolad seçmir; onun qiyməti qutunun qiymətinə əlavə olunur.'),
            ]),
        ]);
    }

    public function save(): void
    {
        QuickOrder::save($this->form->getState());
        Notification::make()->success()->title('Yadda saxlanıldı')->send();
    }

    /** What is written to the customer, ready to paste. */
    public function message(): string
    {
        return "Salam! 🎁 Bayram günlərində sifarişləri bu link ilə qəbul edirik:\n".route('quick.show')
            ."\n\nQutunu seçin, şəklinizi və yazınızı əlavə edin, qiyməti dərhal görəcəksiniz. Ödənişi burada, WhatsApp-da edəcəyik.";
    }

    public function boxes(): \Illuminate\Support\Collection
    {
        return QuickOrder::boxes();
    }
}
