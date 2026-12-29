<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\AdminOnly;
use App\Filament\Resources\DeliveryMethodResource\Pages;
use App\Models\DeliveryMethod;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * The ways an order is delivered and what each costs. The three kinds (door,
 * post, metro) are fixed, since each asks the customer for different
 * details; the owner names, prices, describes and switches them.
 */
class DeliveryMethodResource extends Resource
{
    use AdminOnly;

    protected static ?string $model = DeliveryMethod::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationLabel = 'Çatdırılma';

    protected static ?string $modelLabel = 'çatdırılma üsulu';

    protected static ?string $pluralModelLabel = 'çatdırılma üsulları';

    protected static ?int $navigationSort = 11;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\Placeholder::make('kind')
                            ->label('Növ')
                            ->content(fn (?DeliveryMethod $record) => match ($record?->type) {
                                DeliveryMethod::DOOR => 'Qapıya — müştəridən ünvan və telefon soruşulur',
                                DeliveryMethod::POST => 'Poçt — ad və soyad, telefon və poçt şöbəsinin indeksi soruşulur',
                                DeliveryMethod::METRO => 'Metro — stansiya və telefon soruşulur',
                                DeliveryMethod::PICKUP => 'Təhvil məntəqəsi — müştəri qutunu özü götürür, ünvan soruşulmur',
                                default => '—',
                            })
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('name')->label('Ad (müştəri belə görür)')->required()->maxLength(120),
                        Forms\Components\TextInput::make('price')
                            ->label('Qiymət')
                            ->helperText('0 — pulsuz göstərilir.')
                            ->numeric()->minValue(0)->step(0.01)->suffix('₼')->required(),
                        Forms\Components\TextInput::make('description')
                            ->label('Qısa izah')
                            ->placeholder('Məs. Yalnız Bakı daxilində, 1–2 gün')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_active')->label('Müştəriyə göstər'),
                        // Where he comes and whom he rings. Shown at checkout, on his
                        // orders page and in the message that the box is ready.
                        Forms\Components\TextInput::make('options.address')
                            ->label('Ünvan')
                            ->placeholder('Küçə, bina, giriş, nişangah')
                            ->required()->maxLength(255)
                            ->visible(fn (?DeliveryMethod $record) => $record?->type === DeliveryMethod::PICKUP)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('options.point')
                            ->label('Koordinatlar')
                            ->placeholder('40.37767, 49.89201')
                            ->helperText('Google Maps-də yerin üstünə basıb saxlayın, çıxan iki rəqəmi bura köçürün.')
                            ->required()
                            ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                                if (! DeliveryMethod::point((string) $value)) {
                                    $fail('Koordinatlar belə yazılır: 40.37767, 49.89201');
                                }
                            })
                            ->visible(fn (?DeliveryMethod $record) => $record?->type === DeliveryMethod::PICKUP),
                        Forms\Components\TextInput::make('options.phone')
                            ->label('Əlaqə nömrəsi')
                            ->tel()->placeholder('+994 50 000 00 00')
                            ->helperText('Sifariş hazır olanda müştəri bu nömrə ilə əlaqə saxlayır.')
                            ->required()->maxLength(30)
                            ->visible(fn (?DeliveryMethod $record) => $record?->type === DeliveryMethod::PICKUP),
                        Forms\Components\TextInput::make('options.hours')
                            ->label('İş saatları (istəyə bağlı)')
                            ->placeholder('10:00–20:00')->maxLength(100)
                            ->visible(fn (?DeliveryMethod $record) => $record?->type === DeliveryMethod::PICKUP),
                        Forms\Components\TextInput::make('options.radius_km')
                            ->label('Üstəlik məsafə həddi (istəyə bağlı)')
                            ->numeric()->minValue(1)->maxValue(60)->step(1)->suffix('km')
                            ->placeholder('həddi yox')
                            ->helperText('Aşağıdaki zona onsuz da mərkəzdən 20 km-də bitir. Bura rəqəm '
                                . 'yazsanız, zona bir də bu dairə ilə kəsilir — yəni yalnız daraldır, '
                                . 'genişləndirmir. Mərkəzdən: Sabunçu 8 km, Suraxanı 10, Zabrat 10, '
                                . 'Hövsan 14, Nardaran 14, Maştağa 18, Bilgəh 19. Boş qalsa hədd yoxdur.')
                            ->visible(fn (?DeliveryMethod $record) => $record?->type === DeliveryMethod::DOOR),
                        Forms\Components\Textarea::make('options.zone')
                            ->label('Qapıya çatdırılma zonası')
                            ->helperText('Müştəri xəritədə düz bu sahəni görür və kənarında nöqtə seçə '
                                . 'bilmir — ona poçt və metro təklif olunur. İçində: Səbail, Nəsimi, '
                                . 'Nərimanov, Yasamal, Xətai, Nizami, Suraxanı, Sabunçu. Kənarda: '
                                . 'Binəqədi (Dərnəgül, Azadlıq prospekti, Xocəsən), Qaradağ (Lökbatan), '
                                . 'Xəzər (hava limanı, Buzovna, Mərdəkan), Xırdalan, Sumqayıt. '
                                . 'Hər sətirdə bir künc: en, uzunluq. Dəyişmək lazım olsa, yeri adı ilə '
                                . 'deyin — əl ilə yazmaq lazım deyil.')
                            ->rows(8)
                            ->visible(fn (?DeliveryMethod $record) => $record?->type === DeliveryMethod::DOOR)
                            ->formatStateUsing(fn ($state) => is_array($state)
                                ? implode("
", array_map(fn ($p) => implode(', ', (array) $p), $state))
                                : $state)
                            // A corner that is not two numbers is dropped rather
                            // than stored as nonsense; too few corners left and
                            // the model falls back to the zone it came with, so a
                            // slip here never shuts the whole city out.
                            ->dehydrateStateUsing(function ($state) {
                                if (is_array($state)) {
                                    return $state;
                                }
                                $points = [];
                                foreach (preg_split('/\R/', (string) $state) as $line) {
                                    $p = array_values(array_filter(array_map('trim', explode(',', $line)), 'is_numeric'));
                                    if (count($p) === 2) {
                                        $points[] = [(float) $p[0], (float) $p[1]];
                                    }
                                }

                                return $points;
                            })
                            ->hintAction(
                                Forms\Components\Actions\Action::make('defaultZone')
                                    ->label('Standart zonanı qaytar')
                                    ->icon('heroicon-m-arrow-path')
                                    ->requiresConfirmation()
                                    ->modalHeading('Zona əvəz olunsun?')
                                    ->modalDescription('Yazdıqlarınızın yerinə səkkiz rayonun standart '
                                        . 'sərhədi yazılacaq. «Saxla» deməyincə dəyişiklik yadda qalmır.')
                                    ->action(fn (Forms\Set $set) => $set('options.zone', implode("
",
                                        array_map(fn ($p) => implode(', ', $p), DeliveryMethod::DOOR_ZONE))))
                            )
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('options.google_maps_key')
                            ->label('Google Maps açarı (istəyə bağlı)')
                            ->helperText('Boş olarsa, xəritə OpenStreetMap ilə işləyir. Google üçün: Google Cloud Console → "Maps JavaScript API" və "Geocoding API"ni aktiv edin, açar yaradın və onu yalnız nefis.az saytına məhdudlaşdırın (HTTP referrer: https://nefis.az/*).')
                            ->visible(fn (?DeliveryMethod $record) => $record?->type === DeliveryMethod::DOOR)
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('options.stations')
                            ->label('Metro stansiyaları')
                            ->helperText('Hər sətirdə bir stansiya. Müştəri sifariş səhifəsində yalnız bunları görür və axtara bilir; burada hansı sıradadırsa, orada da o sıradadır.')
                            ->rows(14)
                            ->visible(fn (Get $get, ?DeliveryMethod $record) => $record?->type === DeliveryMethod::METRO)
                            ->formatStateUsing(fn ($state) => is_array($state) ? implode("\n", $state) : $state)
                            ->dehydrateStateUsing(fn ($state) => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $state)))))
                            // Edited down to nothing, the shop would offer no
                            // station at all; the list it came with is one tap
                            // away, and nothing is written until "Saxla".
                            ->hintAction(
                                Forms\Components\Actions\Action::make('defaultStations')
                                    ->label('Bakı metrosunun siyahısını qaytar')
                                    ->icon('heroicon-m-arrow-path')
                                    ->requiresConfirmation()
                                    ->modalHeading('Siyahı əvəz olunsun?')
                                    ->modalDescription('Yazdıqlarınızın yerinə Bakı metrosunun '
                                        . count(DeliveryMethod::BAKU_METRO) . ' stansiyası yazılacaq. «Saxla» deməyincə dəyişiklik yadda qalmır.')
                                    ->action(fn (Forms\Set $set) => $set('options.stations', implode("\n", DeliveryMethod::BAKU_METRO)))
                            )
                            ->columnSpanFull(),
                    ])->columns(2),
                \App\Filament\Forms\Translations::section(['name' => 'Ad', 'description' => 'Təsvir'], ['description']),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Üsul')
                    ->weight('bold')
                    ->description(fn (DeliveryMethod $r) => $r->description),
                Tables\Columns\TextColumn::make('type')
                    ->label('Növ')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => DeliveryMethod::TYPES[$state] ?? $state),
                /* Where the stations are edited was written down nowhere, so
                   the owner could not find it. The row says it. */
                Tables\Columns\TextColumn::make('stations')
                    ->label('Stansiyalar')
                    ->state(fn (DeliveryMethod $r) => $r->type === DeliveryMethod::METRO
                        ? count($r->stations()) . ' stansiya — «Redaktə et»'
                        : '—')
                    ->color(fn (DeliveryMethod $r) => $r->type === DeliveryMethod::METRO ? 'primary' : 'gray')
                    ->size('sm'),
                // Priced right here, without opening each one.
                Tables\Columns\TextInputColumn::make('price')
                    ->label('Qiymət (₼)')
                    ->type('number')
                    ->rules(['required', 'numeric', 'min:0'])
                    ->extraInputAttributes(['step' => '0.01', 'min' => '0', 'style' => 'max-width:7rem']),
                Tables\Columns\ToggleColumn::make('is_active')->label('Göstər')
                    // Not before there is an address, a point and a number to show.
                    ->disabled(fn (DeliveryMethod $r) => $r->type === DeliveryMethod::PICKUP && ! $r->pickupIsSet()),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->paginated(false)
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDeliveryMethods::route('/'),
            'edit' => Pages\EditDeliveryMethod::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }
}
