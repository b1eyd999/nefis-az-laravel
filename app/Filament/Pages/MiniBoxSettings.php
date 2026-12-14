<?php

namespace App\Filament\Pages;

use App\Filament\Resources\ProductResource;
use App\Models\Product;
use App\Support\MiniBox;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\HtmlString;

/**
 * Everything about the mini box in one place.
 *
 * The designs themselves are ordinary products filed under «Mini box», and
 * the full editor for any one of them is still the products list. What is
 * here is what applies to the shelf as a whole: one price and one minimum
 * for every design, which five stand in the page's banner, the page's
 * wording, and adding new designs straight from their pictures — a mini box
 * has nothing to set up beyond a name and an image.
 */
class MiniBoxSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-gift';

    protected static ?string $navigationLabel = 'Mini box';

    protected static ?string $title = 'Mini box';

    protected static ?string $slug = 'mini-box';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.mini-box-settings';

    public ?array $data = [];

    /** The price and minimum as they stood when the page opened, to tell a change from none. */
    public ?float $wasPrice = null;

    public ?int $wasMin = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function mount(): void
    {
        $this->wasPrice = (float) (MiniBox::all()->where('is_active', true)->min('price') ?? 1.5);
        $this->wasMin = (int) (MiniBox::all()->where('is_active', true)->min('min_quantity') ?? 1);

        $this->form->fill(MiniBox::words() + [
            'price' => $this->wasPrice,
            'min_quantity' => $this->wasMin,
            'new' => [],
        ]);
    }

    public function form(Form $form): Form
    {
        $all = MiniBox::all()->count();
        $live = MiniBox::all()->where('is_active', true)->count();
        $list = ProductResource::getUrl('index', ['tableFilters' => ['category' => ['value' => MiniBox::CATEGORY]]]);

        $words = [];
        $labels = [
            'eyebrow' => 'Üst yazı', 'title' => 'Başlıq', 'lede' => 'Giriş mətni',
            'price_note' => 'Qiymətin yanında', 'count_note' => 'Dizayn sayının yanında', 'button' => 'Düymə',
            'how_title' => 'Addımların başlığı', 'how_1' => '1-ci addım', 'how_2' => '2-ci addım', 'how_3' => '3-cü addım',
        ];
        foreach ($labels as $key => $label) {
            $words[] = in_array($key, ['lede', 'how_3'], true)
                ? Forms\Components\Textarea::make($key)->label($label)->rows(2)
                    ->placeholder(MiniBox::DEFAULTS[$key])->columnSpanFull()
                : Forms\Components\TextInput::make($key)->label($label)->maxLength(160)
                    ->placeholder(MiniBox::DEFAULTS[$key]);
        }

        return $form
            ->statePath('data')
            ->schema([
                Forms\Components\Section::make('Dizaynlar')
                    ->description(new HtmlString(
                        "Saytda <b>{$live}</b> dizayn görünür, cəmi <b>{$all}</b>. "
                        . 'Birini gizlətmək, adını dəyişmək, şəklini yeniləmək və ya sırasını dəyişmək üçün '
                        . '<a href="' . e($list) . '" style="color:#d97706;font-weight:600;text-decoration:underline">'
                        . 'Mini box dizaynları siyahısını açın →</a> '
                        . '(sətri tutub sürüşdürsəniz, saytda da sıra elə olur).'
                    ))
                    ->schema([]),

                Forms\Components\Section::make('Qiymət və say')
                    ->description('Bütün mini box dizaynlarına birdən tətbiq olunur. Şokolad seçilmir, qiymət elə budur.')
                    ->schema([
                        Forms\Components\TextInput::make('price')->label('Bir ədədin qiyməti')
                            ->numeric()->minValue(0.01)->step(0.01)->suffix('₼')->required(),
                        Forms\Components\TextInput::make('min_quantity')->label('Ən azı neçə ədəd')
                            ->numeric()->integer()->minValue(1)->required(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Yeni dizayn əlavə et')
                    ->description('Şəkli yükləyin və adını yazın (adətən şəkildəki yazı). «Yadda saxla» basanda dizayn '
                        . 'yuxarıdakı qiymətlə dərhal saytda, sıranın əvvəlində görünür.')
                    ->schema([
                        Forms\Components\Repeater::make('new')
                            ->label('')
                            ->schema([
                                Forms\Components\FileUpload::make('image')->label('Şəkil')
                                    ->image()->disk('public')->directory('mini-box')->maxSize(15360)
                                    ->required(),
                                Forms\Components\TextInput::make('name')->label('Ad')
                                    ->placeholder('Məs. Bir öpüş borclusan!')->maxLength(120)->required(),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->addActionLabel('+ Dizayn əlavə et')
                            ->reorderable(false),
                    ]),

                Forms\Components\Section::make('Banner')
                    ->description('Səhifənin yuxarısındakı bannerdə duran 5 qutu, soldan sağa. Ortadakı (3-cü) ən böyüyüdür.')
                    ->schema([
                        Forms\Components\Select::make('banner')->label('Bannerdəki dizaynlar')
                            ->multiple()->maxItems(MiniBox::BANNER)->searchable()
                            ->options(fn () => MiniBox::all()->where('is_active', true)->pluck('name', 'slug'))
                            ->helperText('Seçdiyiniz sıra ilə düzülür. 5-dən az seçsəniz, qalanı siyahının əvvəlindən götürülür.'),
                    ]),

                Forms\Components\Section::make('Səhifənin mətnləri')
                    ->description('Boş qoyulan sətir boz yazılmış standart mətnlə qalır və rus, ingilis dilində də tərcümə olunur. '
                        . 'Öz mətninizi yazsanız, bütün dillərdə yazdığınız kimi görünür.')
                    ->schema($words)
                    ->columns(2)
                    ->collapsible(),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $notes = [];

        $price = round((float) $data['price'], 2);
        $min = max(1, (int) $data['min_quantity']);

        if ($price !== round((float) $this->wasPrice, 2) || $min !== (int) $this->wasMin) {
            $n = Product::where('category', MiniBox::CATEGORY)->update(['price' => $price, 'min_quantity' => $min]);
            $notes[] = "{$n} dizaynın qiyməti yeniləndi";
            $this->wasPrice = $price;
            $this->wasMin = $min;
        }

        $added = 0;
        foreach ($data['new'] ?? [] as $row) {
            $path = is_array($row['image'] ?? null) ? reset($row['image']) : ($row['image'] ?? null);
            if (filled($path) && filled($row['name'] ?? null)) {
                MiniBox::add(trim($row['name']), (string) $path, $price, $min);
                $added++;
            }
        }
        if ($added) {
            $notes[] = "{$added} yeni dizayn əlavə olundu";
        }

        MiniBox::save($data);

        $this->form->fill(MiniBox::words() + ['price' => $price, 'min_quantity' => $min, 'new' => []]);

        Notification::make()->success()->title('Yadda saxlanıldı')
            ->body($notes ? implode(' · ', $notes) : null)->send();
    }
}
