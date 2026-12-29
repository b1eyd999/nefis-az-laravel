<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Filament\Resources\OrderResource\RelationManagers;
use App\Models\DeliveryMethod;
use App\Models\Order;
use App\Models\User;
use App\Support\Courier;
use App\Support\CustomerNotice;
use App\Support\DeliveryTime;
use App\Support\OrderEditor;
use App\Support\Price;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Actions\Action as NotificationAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationLabel = 'Sifarişlər';

    protected static ?string $modelLabel = 'sifariş';

    protected static ?string $pluralModelLabel = 'sifarişlər';

    public const STATUSES = Order::STATUSES;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Sifariş məlumatı')
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(self::STATUSES)
                            ->required(),
                        Forms\Components\TextInput::make('contact_phone')
                            ->label('Telefon')
                            ->tel(),
                        Forms\Components\Textarea::make('note')
                            ->label('Müştərinin qeydi')
                            ->columnSpanFull(),
                    ])->columns(2),
                // Paid by transfer: which account, and the receipt the customer sent.
                // Paid by card: the gateway's own answer, and nothing to check.
                Forms\Components\Section::make('Ödəniş')
                    ->schema([
                        Forms\Components\Placeholder::make('paid_by_card')
                            ->label('Kartla ödənilib')
                            ->content(fn (?Order $record) => 'ePoint'
                                .($record?->epoint_transaction ? ' · '.$record->epoint_transaction : '')
                                .($record?->payment_confirmed_at ? ' · '.$record->payment_confirmed_at->format('d.m.Y H:i') : ' · təsdiq gözlənilir'))
                            ->visible(fn (?Order $record) => $record?->payment_method === 'card')
                            ->columnSpanFull(),
                        Forms\Components\Placeholder::make('payment_account')
                            ->label('Hesab')
                            ->content(fn (?Order $record) => $record?->paymentAccount
                                ? $record->paymentAccount->typeLabel().' · '.$record->paymentAccount->label.' · '.$record->paymentAccount->formatted()
                                : 'Təyin olunmayıb')
                            ->visible(fn (?Order $record) => $record?->payment_method !== 'card'),
                        Forms\Components\Placeholder::make('receipt_at')
                            ->label('Çek göndərilib')
                            ->content(fn (?Order $record) => $record?->receipt_at?->format('d.m.Y H:i')
                                ?? ($record?->payment_confirmed_at ? 'Çeksiz təsdiqlənib' : 'Hələ yox'))
                            ->visible(fn (?Order $record) => $record?->payment_method !== 'card'),
                        Forms\Components\Placeholder::make('receipt')
                            ->label('Çek')
                            ->content(function (?Order $record) {
                                $url = $record?->receiptUrl();
                                if (! $url) {
                                    return 'Yoxdur';
                                }
                                $isPdf = str_ends_with(strtolower((string) $record->payment_receipt), '.pdf');

                                return new HtmlString($isPdf
                                    ? '<a href="'.e($url).'" target="_blank" rel="noopener" style="text-decoration:underline;">PDF çeki aç</a>'
                                    : '<a href="'.e($url).'" target="_blank" rel="noopener"><img src="'.e($url).'" alt="" style="max-height:320px;border-radius:.6rem"></a>');
                            })
                            ->columnSpanFull()
                            ->visible(fn (?Order $record) => $record?->payment_method !== 'card'),
                    ])
                    ->columns(2)
                    ->visible(fn (?Order $record) => $record?->payment_account_id || $record?->payment_receipt
                        || $record?->payment_method === 'card'),
                // How it goes out, as the customer chose it at checkout.
                Forms\Components\Section::make('Çatdırılma')
                    ->schema([
                        // The day the customer is waiting for: the one thing the
                        // shop works to, so it stands at the top of the section.
                        Forms\Components\Placeholder::make('delivery_when')
                            ->label('Nə vaxta')
                            ->content(fn (?Order $record) => $record?->delivery_date
                                ? DeliveryTime::day($record->delivery_date)
                                    .($record->delivery_slot ? ', '.$record->delivery_slot : '')
                                : 'Seçilməyib')
                            ->columnSpanFull(),
                        /* Who is carrying it: the courier the owner handed it
                           to, or the Telegram name of whoever tapped it in the
                           group first. Shown for both, and it says whether he
                           has set off. */
                        Forms\Components\Placeholder::make('courier')
                            ->label('Kuryer')
                            ->content(function (?Order $record) {
                                if (! $record?->courierLabel()) {
                                    return 'Hələ kimsə götürməyib';
                                }
                                $line = $record->courierLabel();
                                if ($record->courier?->phone) {
                                    $line .= ' · '.$record->courier->phone;
                                }
                                if ($record->courier_taken_at) {
                                    $line .= ' · '.$record->courier_taken_at->format('d.m.Y H:i');
                                }
                                if ($record->isOnTheWay()) {
                                    $line .= ' · yolda '.$record->on_the_way_at->format('H:i');
                                }

                                return $line;
                            })
                            ->visible(fn (?Order $record) => (bool) ($record?->courierLabel() || $record?->courier_chat_id)),
                        /* The hour the courier confirmed the handover at the
                           door. Stamped once, by the order's own save, and
                           never moved by a later edit. */
                        Forms\Components\Placeholder::make('delivered_at')
                            ->label('Təhvil verildi')
                            ->content(fn (?Order $record) => $record?->delivered_at?->format('d.m.Y, H:i'))
                            ->visible(fn (?Order $record) => (bool) $record?->isDelivered()),
                        Forms\Components\Placeholder::make('delivery_method')
                            ->label('Üsul')
                            ->content(fn (?Order $record) => $record?->delivery_name
                                ? $record->delivery_name.' — '.($record->free_delivery
                                    ? 'pulsuz (siz bağışladınız'.($record->delivery_price > 0 ? ', '.Price::format($record->delivery_price) : '').')'
                                    : ($record->delivery_price > 0 ? Price::format($record->delivery_price) : 'pulsuz'))
                                : 'Seçilməyib (köhnə sifariş)'),
                        /* The owner waives the delivery. It is his decision
                           after the order exists — the checkout never offers
                           it — and on an order already paid for it is money
                           owed back, so it goes through OrderEditor like any
                           other change and leaves its own line behind. */
                        Forms\Components\Actions::make([
                            Forms\Components\Actions\Action::make('free_delivery')
                                ->label(fn (?Order $record) => $record?->free_delivery
                                    ? 'Çatdırılmanı yenidən ödənişli et'
                                    : 'Çatdırılmanı pulsuz et')
                                ->icon('heroicon-o-truck')
                                ->color(fn (?Order $record) => $record?->free_delivery ? 'gray' : 'warning')
                                ->visible(fn (?Order $record) => $record !== null
                                    && (bool) auth()->user()?->isAdmin()
                                    && ((float) ($record->delivery_price ?? 0) > 0 || $record->free_delivery))
                                ->requiresConfirmation()
                                ->modalHeading(fn (?Order $record) => $record?->free_delivery
                                    ? 'Çatdırılma yenidən ödənişli olsun?'
                                    : 'Çatdırılma pulsuz olsun?')
                                ->modalDescription(fn (?Order $record) => $record?->free_delivery
                                    ? 'Çatdırılmanın qiyməti sifarişə qayıdır: '.Price::format($record->delivery_price)
                                    : 'Sifarişin məbləğindən '.Price::format($record?->delivery_price ?? 0)
                                        .' düşəcək.'.($record?->isPaidFor()
                                            ? ' Sifariş artıq ödənilib, ona görə bu məbləğ müştəriyə qaytarılmalı kimi yazılacaq.'
                                            : ''))
                                ->action(function (Order $record, $livewire) {
                                    $free = ! $record->free_delivery;

                                    $money = OrderEditor::change(
                                        $record,
                                        $free ? 'Çatdırılma pulsuz edildi' : 'Çatdırılma yenidən ödənişli edildi',
                                        fn () => $record->forceFill(['free_delivery' => $free])->save(),
                                    );

                                    $note = Notification::make()
                                        ->success()
                                        ->title($free ? 'Çatdırılma pulsuzdur' : 'Çatdırılma yenidən ödənişlidir');

                                    if ($money) {
                                        $note->warning()
                                            ->title($money->isCharge()
                                                ? 'Müştəri '.Price::format((float) $money->amount).' əlavə ödəməlidir'
                                                : 'Müştəriyə '.Price::format((float) $money->amount).' qaytarılmalıdır')
                                            ->body('Aşağıdakı «Sonradan edilən dəyişikliklər» cədvəlinə baxın.')
                                            ->persistent();
                                    }

                                    $note->send();
                                    $livewire->redirect(OrderResource::getUrl('edit', ['record' => $record]));
                                }),
                            /* Rush, switched on or off by hand: the customer asks
                               on WhatsApp after ordering, or changes his mind.
                               The fee is today's one from the settings; taking it
                               off gives back what the order was charged. Like
                               free delivery it goes through OrderEditor, so a
                               paid order shows what is owed either way. */
                            Forms\Components\Actions\Action::make('rush_toggle')
                                ->label(fn (?Order $record) => $record?->isRush()
                                    ? 'Təcilini ləğv et'
                                    : 'Təcili et (+'.Price::format(DeliveryTime::rushFee()).')')
                                ->icon('heroicon-o-bolt')
                                ->color(fn (?Order $record) => $record?->isRush() ? 'gray' : 'danger')
                                ->visible(fn (?Order $record) => $record !== null
                                    && (bool) auth()->user()?->isAdmin()
                                    && ($record->isRush() || DeliveryTime::rushFee() > 0))
                                ->requiresConfirmation()
                                ->modalHeading(fn (?Order $record) => $record?->isRush()
                                    ? 'Təcili ləğv olunsun?'
                                    : 'Sifariş təcili olsun?')
                                ->modalDescription(fn (?Order $record) => ($record?->isRush()
                                        ? ((float) $record->rush_fee > 0 ? 'Sifarişin məbləğindən '.Price::format($record->rush_fee).' düşəcək.' : 'Pulsuz təcili ləğv olunur, məbləğ dəyişmir.')
                                        : 'Sifarişə '.Price::format(DeliveryTime::rushFee()).' təcili haqqı əlavə olunacaq.')
                                    .($record?->isPaidFor()
                                        ? ' Sifariş artıq ödənilib, fərq «Sonradan edilən dəyişikliklər»də yazılacaq.'
                                        : ''))
                                ->action(function (Order $record, $livewire) {
                                    $on = ! $record->isRush();
                                    $fee = $on ? DeliveryTime::rushFee() : 0;

                                    $money = OrderEditor::change(
                                        $record,
                                        $on ? 'Sifariş təcili edildi' : 'Təcili ləğv edildi',
                                        fn () => $record->forceFill(['rush_fee' => $fee, 'rush_free' => false])->save(),
                                    );

                                    $note = Notification::make()
                                        ->success()
                                        ->title($on ? 'Sifariş təcilidir' : 'Təcili ləğv edildi');

                                    if ($money) {
                                        $note->warning()
                                            ->title($money->isCharge()
                                                ? 'Müştəri '.Price::format((float) $money->amount).' əlavə ödəməlidir'
                                                : 'Müştəriyə '.Price::format((float) $money->amount).' qaytarılmalıdır')
                                            ->body('Aşağıdakı «Sonradan edilən dəyişikliklər» cədvəlinə baxın.')
                                            ->persistent();
                                    }

                                    $note->send();
                                    $livewire->redirect(OrderResource::getUrl('edit', ['record' => $record]));
                                }),
                            // The same rush, given away: urgent, nothing added.
                            // On a paid rush it takes the fee back off.
                            Forms\Components\Actions\Action::make('rush_free')
                                ->label(fn (?Order $record) => $record?->isRush() ? 'Təcilini pulsuz et' : 'Pulsuz təcili et')
                                ->icon('heroicon-o-gift')
                                ->color('success')
                                ->visible(fn (?Order $record) => $record !== null
                                    && (bool) auth()->user()?->isAdmin()
                                    && ! $record->rush_free)
                                ->requiresConfirmation()
                                ->modalHeading('Sifariş pulsuz təcili olsun?')
                                ->modalDescription(fn (?Order $record) => ((float) ($record?->rush_fee ?? 0) > 0
                                        ? 'Təcili haqqı '.Price::format($record->rush_fee).' məbləğdən düşəcək.'
                                        : 'Sifariş təcili olacaq, məbləğ dəyişmir.')
                                    .($record?->isPaidFor() && (float) ($record->rush_fee ?? 0) > 0
                                        ? ' Sifariş artıq ödənilib, fərq «Sonradan edilən dəyişikliklər»də yazılacaq.'
                                        : ''))
                                ->action(function (Order $record, $livewire) {
                                    $money = OrderEditor::change(
                                        $record,
                                        'Sifariş pulsuz təcili edildi',
                                        fn () => $record->forceFill(['rush_fee' => 0, 'rush_free' => true])->save(),
                                    );

                                    $note = Notification::make()->success()->title('Sifariş pulsuz təcilidir');
                                    if ($money) {
                                        $note->warning()
                                            ->title($money->isCharge()
                                                ? 'Müştəri '.Price::format((float) $money->amount).' əlavə ödəməlidir'
                                                : 'Müştəriyə '.Price::format((float) $money->amount).' qaytarılmalıdır')
                                            ->body('Aşağıdakı «Sonradan edilən dəyişikliklər» cədvəlinə baxın.')
                                            ->persistent();
                                    }

                                    $note->send();
                                    $livewire->redirect(OrderResource::getUrl('edit', ['record' => $record]));
                                }),
                        ])->columnSpanFull(),
                        Forms\Components\TextInput::make('recipient_name')
                            ->label('Ad və soyad')
                            ->visible(fn (?Order $record) => $record?->delivery_type === DeliveryMethod::POST),
                        Forms\Components\TextInput::make('postal_index')
                            ->label('Poçt şöbəsinin indeksi')
                            ->visible(fn (?Order $record) => $record?->delivery_type === DeliveryMethod::POST),
                        Forms\Components\TextInput::make('metro_station')
                            ->label('Metro stansiyası')
                            ->visible(fn (?Order $record) => $record?->delivery_type === DeliveryMethod::METRO),
                        Forms\Components\TextInput::make('delivery_address')
                            ->label('Ünvan')
                            ->visible(fn (?Order $record) => ! in_array($record?->delivery_type, [DeliveryMethod::POST, DeliveryMethod::METRO], true)),
                        Forms\Components\Placeholder::make('delivery_point')
                            ->label('Xəritədə')
                            ->content(fn (?Order $record) => new HtmlString(
                                '<a href="'.e($record->mapUrl()).'" target="_blank" rel="noopener" style="color:#d97706;font-weight:600;text-decoration:underline">Xəritədə aç ↗</a>'
                                .'<span style="opacity:.6;margin-left:.6rem">'.e(number_format($record->delivery_lat, 5).', '.number_format($record->delivery_lng, 5)).'</span>'))
                            ->visible(fn (?Order $record) => (bool) $record?->mapUrl()),
                        Forms\Components\Placeholder::make('rush')
                            ->label('Təcili')
                            ->content(fn (?Order $record) => 'Bəli, növbədənkənar, '.$record?->rushLabel())
                            ->visible(fn (?Order $record) => (bool) $record?->isRush()),
                        Forms\Components\Placeholder::make('totals')
                            ->label('Məbləğ')
                            ->content(fn (?Order $record) => $record
                                ? 'Məhsullar '.Price::format($record->itemsTotal())
                                    .($record->hasDiscount()
                                        ? ' − endirim '.Price::format($record->discountOff())
                                            .' ('.$record->promo_code.', '.rtrim(rtrim(number_format((float) $record->promo_percent, 2, '.', ''), '0'), '.').'%)'
                                        : '')
                                    .' + çatdırılma '.Price::format($record->delivery_price ?? 0)
                                    .($record->isRush() ? ' + təcili '.$record->rushLabel() : '')
                                    .' = '.Price::format($record->total())
                                : '—')
                            ->columnSpanFull(),
                        // Once the order has been changed after payment, the
                        // total above is no longer what the customer handed
                        // over. This says who owes whom.
                        Forms\Components\Placeholder::make('settlement')
                            ->label('Ödəniş vəziyyəti')
                            ->content(function (?Order $record) {
                                if (! $record) {
                                    return '—';
                                }
                                $lines = ['Artıq ödənilib: '.Price::format($record->paidSoFar())];
                                if ($record->outstanding() > 0) {
                                    $lines[] = 'Müştəri əlavə ödəməlidir: '.Price::format($record->outstanding());
                                }
                                if ($record->owedBack() > 0) {
                                    $lines[] = 'Müştəriyə qaytarılmalıdır: '.Price::format($record->owedBack());
                                }

                                return new HtmlString(implode('<br>', array_map('e', $lines)));
                            })
                            ->visible(fn (?Order $record) => (bool) $record?->hasOpenAdjustments())
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    /**
     * Changing where an order stands without opening it: the status in the
     * list is tapped, the new one is picked, and that is it. Saved through
     * the model, so cancelling still puts the materials back in stock.
     */
    private static function statusAction(string $name): Tables\Actions\Action
    {
        return Tables\Actions\Action::make($name)
            ->label('Statusu dəyiş')
            ->icon('heroicon-o-arrow-path')
            ->modalHeading(fn (Order $record) => 'Sifariş #'.$record->id.' — status')
            ->modalSubmitActionLabel('Yadda saxla')
            ->modalWidth('sm')
            ->fillForm(fn (Order $record) => ['status' => $record->status])
            ->form([
                Forms\Components\Radio::make('status')
                    ->hiddenLabel()
                    ->options(self::STATUSES)
                    ->required(),
            ])
            ->action(function (Order $record, array $data) {
                if ($data['status'] === $record->status) {
                    return;
                }
                CustomerNotice::$sent = null;
                $record->forceFill(['status' => $data['status']])->save();

                $whatsapp = CustomerNotice::whatsapp($record);
                Notification::make()->success()
                    ->title('Status dəyişdi')
                    ->body('Sifariş #'.$record->id.' — '.self::STATUSES[$data['status']]
                        .(CustomerNotice::$sent ? '. Müştəriyə e-poçt göndərildi.' : ''))
                    ->actions(array_filter([
                        $whatsapp ? NotificationAction::make('whatsapp')
                            ->label('WhatsApp-a yaz')
                            ->url($whatsapp, shouldOpenInNewTab: true)
                            ->button() : null,
                    ]))
                    ->persistent()
                    ->send();
            });
    }

    /** «#175, #176…», for the windows that say what is about to change. */
    private static function numbers(Collection $orders): string
    {
        $shown = $orders->sortBy('id')->take(20)->map(fn (Order $o) => '#'.$o->id)->implode(', ');

        return $shown.($orders->count() > 20 ? ' və daha '.($orders->count() - 20) : '');
    }

    /** What a batch would change and what it would leave alone. */
    private static function batchSummary(Collection $records, callable $may): string
    {
        $will = $records->filter($may);
        $left = $records->count() - $will->count();

        return ($will->isEmpty()
                ? 'Seçilənlərin arasında uyğun sifariş yoxdur.'
                : 'Dəyişəcək: '.$will->count().' sifariş ('.self::numbers($will).').')
            .($left > 0 ? ' Dəyişməyəcək: '.$left.'.' : '');
    }

    /**
     * One thing done to every picked order that allows it. Each is read
     * afresh and saved on its own through the model, so stock, letters and
     * the courier's card work as with a single order, and one that fails
     * does not stop the rest. $do says false when it did not work out.
     */
    private static function batch(Collection $records, callable $may, callable $do): void
    {
        // A letter and a message for each; a long list needs the time.
        set_time_limit(300);

        $done = 0;
        $left = 0;
        $failed = [];
        foreach ($records->sortBy('id') as $record) {
            $record->refresh();
            if (! $may($record)) {
                $left++;

                continue;
            }
            try {
                $do($record) === false ? $failed[] = '#'.$record->id : $done++;
            } catch (\Throwable $e) {
                report($e);
                $failed[] = '#'.$record->id;
            }
        }

        Notification::make()
            ->status($failed ? 'danger' : ($done ? 'success' : 'warning'))
            ->title($done ? 'Dəyişdi: '.$done.' sifariş' : 'Heç bir sifariş dəyişmədi')
            ->body(trim(($left > 0 ? 'Toxunulmadı: '.$left.'. ' : '')
                .($failed ? 'Alınmadı, yoxlayın: '.implode(', ', $failed) : '')) ?: null)
            ->persistent()
            ->send();
    }

    /** The commonest one, a tap away: a batch comes off the table together. */
    private static function readyBulkAction(): Tables\Actions\BulkAction
    {
        $may = fn (Order $o) => $o->mayMoveTogetherTo('ready');

        return Tables\Actions\BulkAction::make('mark_ready')
            ->label('Hazırdır')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn () => (bool) auth()->user()?->isStaff())
            ->requiresConfirmation()
            ->modalHeading('Seçilən sifarişlər hazırdır?')
            ->modalDescription(fn (Collection $records) => self::batchSummary($records, $may)
                .' Müştərilərə və kuryerə adi bildirişlər gedəcək.')
            ->modalSubmitActionLabel('Bəli, hazırdır')
            ->action(fn (Collection $records) => self::batch($records, $may,
                fn (Order $o) => $o->forceFill(['status' => 'ready'])->save()))
            ->deselectRecordsAfterCompletion();
    }

    /** Any status for the whole batch, with or without telling the customers. */
    private static function statusBulkAction(): Tables\Actions\BulkAction
    {
        return Tables\Actions\BulkAction::make('status_together')
            ->label('Statusu dəyiş')
            ->icon('heroicon-o-arrow-path')
            ->color('primary')
            ->visible(fn () => (bool) auth()->user()?->isStaff())
            ->modalHeading('Seçilən sifarişlərin statusu')
            ->modalSubmitActionLabel('Yadda saxla')
            ->modalWidth('md')
            ->form([
                Forms\Components\Radio::make('status')
                    ->label('Yeni status')
                    ->options(self::STATUSES)
                    ->live()
                    ->required(),
                Forms\Components\Toggle::make('tell')
                    ->label('Müştərilərə bildiriş getsin')
                    ->helperText('Köhnə sifarişləri bağlayırsınızsa, söndürün: məktub və WhatsApp mesajı getməyəcək.')
                    ->default(true),
                Forms\Components\Placeholder::make('what')
                    ->label('Nə olacaq')
                    ->visible(fn (Forms\Get $get) => filled($get('status')))
                    ->content(fn (Forms\Get $get, $livewire) => self::batchSummary(
                        $livewire->getSelectedTableRecords(),
                        fn (Order $o) => $o->mayMoveTogetherTo((string) $get('status')),
                    ).(in_array($get('status'), Order::OFF_THE_BOOKS, true) ? ' Materiallar anbara qayıdacaq.' : '')),
            ])
            ->action(function (Collection $records, array $data) {
                $to = (string) $data['status'];
                $tell = (bool) ($data['tell'] ?? true);

                CustomerNotice::$quiet = ! $tell;
                try {
                    self::batch($records, fn (Order $o) => $o->mayMoveTogetherTo($to),
                        fn (Order $o) => $o->forceFill(['status' => $to]
                            // The thank-you with a code leaves a day later by
                            // itself; quiet means that one as well.
                            + (! $tell && $to === 'completed' ? ['thanked_at' => $o->thanked_at ?? now()] : []))->save());
                } finally {
                    CustomerNotice::$quiet = false;
                }
            })
            ->deselectRecordsAfterCompletion();
    }

    /** The money for these is in. */
    private static function paidBulkAction(): Tables\Actions\BulkAction
    {
        $may = fn (Order $o) => in_array($o->status, Order::UNPAID, true);

        return Tables\Actions\BulkAction::make('paid_together')
            ->label('Ödənişi təsdiqlə')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->visible(fn () => (bool) auth()->user()?->isStaff())
            ->requiresConfirmation()
            ->modalHeading('Ödənişlər alınıb?')
            ->modalDescription(fn (Collection $records) => self::batchSummary($records, $may)
                .' Cəmi: '.Price::format($records->filter($may)->sum(fn (Order $o) => $o->total())).'.')
            ->action(fn (Collection $records) => self::batch($records, $may,
                fn (Order $o) => $o->forceFill(['status' => 'confirmed', 'payment_confirmed_at' => now()])->save()))
            ->deselectRecordsAfterCompletion();
    }

    /** One courier for the whole round. */
    private static function courierBulkAction(): Tables\Actions\BulkAction
    {
        return Tables\Actions\BulkAction::make('courier_together')
            ->label('Kuryerə ver')
            ->icon('heroicon-o-truck')
            ->color('info')
            ->visible(fn () => (bool) auth()->user()?->isStaff())
            ->modalHeading('Seçilən sifarişlər kimə verilsin?')
            ->modalDescription(fn (Collection $records) => self::batchSummary($records, fn (Order $o) => self::stillOut($o)))
            ->modalSubmitActionLabel('Yadda saxla')
            ->modalWidth('sm')
            ->form([
                Forms\Components\Select::make('courier_id')
                    ->label('Kuryer')
                    ->options(fn () => User::couriers()->pluck('name', 'id')->all())
                    ->helperText(fn () => User::couriers()->isEmpty()
                        ? 'Hələ kuryer yoxdur: adam saytda qeydiyyatdan keçsin, sonra «İstifadəçilər»də rolunu «Kuryer» edin.'
                        : null)
                    ->required()
                    ->native(false),
            ])
            ->action(function (Collection $records, array $data) {
                $courier = User::couriers()->firstWhere('id', (int) $data['courier_id']);
                if (! $courier) {
                    Notification::make()->danger()->title('Kuryer tapılmadı')->send();

                    return;
                }
                // His already: no second letter about the same box.
                self::batch($records, fn (Order $o) => self::stillOut($o) && (int) $o->courier_id !== (int) $courier->id,
                    fn (Order $o) => Courier::assign($o, $courier));
            })
            ->deselectRecordsAfterCompletion();
    }

    /** The courier drove off with all of these; each customer is told once. */
    private static function onTheWayBulkAction(): Tables\Actions\BulkAction
    {
        $may = fn (Order $o) => self::stillOut($o) && filled($o->courierLabel()) && ! $o->isOnTheWay();

        return Tables\Actions\BulkAction::make('on_the_way_together')
            ->label('Kuryer yoldadır')
            ->icon('heroicon-o-paper-airplane')
            ->color('warning')
            ->visible(fn () => (bool) auth()->user()?->isStaff())
            ->requiresConfirmation()
            ->modalHeading('Müştərilərə bildirilsin?')
            ->modalDescription(fn (Collection $records) => self::batchSummary($records, $may)
                .' Kuryeri seçilməmiş və ya artıq xəbər verilmiş sifarişlərə toxunulmur.')
            ->modalSubmitActionLabel('Göndər')
            ->action(fn (Collection $records) => self::batch($records, $may,
                fn (Order $o) => Courier::tellCustomer($o) === null))
            ->deselectRecordsAfterCompletion();
    }

    /** Still to be handed over. */
    private static function stillOut(Order $order): bool
    {
        return ! in_array($order->status, [...Order::OFF_THE_BOOKS, 'completed'], true);
    }

    /**
     * Handing the delivery to one of the shop's couriers. Until now a courier
     * took an order himself by tapping the Telegram group, which left the
     * owner no say in who carried what; this is the say.
     */
    private static function courierAction(string $name): Tables\Actions\Action
    {
        return Tables\Actions\Action::make($name)
            ->label('Kuryerə ver')
            ->icon('heroicon-o-truck')
            ->color('info')
            ->modalHeading(fn (Order $record) => 'Sifariş #'.$record->id.' — kuryer')
            ->modalSubmitActionLabel('Yadda saxla')
            ->modalWidth('sm')
            ->visible(fn () => (bool) auth()->user()?->isStaff())
            ->fillForm(fn (Order $record) => ['courier_id' => $record->courier_id])
            ->form([
                Forms\Components\Select::make('courier_id')
                    ->label('Kuryer')
                    ->options(fn () => User::couriers()->pluck('name', 'id')->all())
                    ->placeholder('Kimsə seçilməyib')
                    ->helperText(fn () => User::couriers()->isEmpty()
                        ? 'Hələ kuryer yoxdur: adam saytda qeydiyyatdan keçsin, sonra «İstifadəçilər»də rolunu «Kuryer» edin.'
                        : 'Sifariş yalnız onun telefonunda görünəcək.')
                    ->native(false),
            ])
            ->action(function (Order $record, array $data) {
                $courier = filled($data['courier_id'] ?? null)
                    ? User::find((int) $data['courier_id'])
                    : null;

                Courier::assign($record, $courier);

                Notification::make()->success()
                    ->title($courier ? 'Kuryerə verildi' : 'Kuryer silindi')
                    ->body($courier ? $courier->name.' — sifariş #'.$record->id : 'Sifariş #'.$record->id)
                    ->send();
            });
    }

    /**
     * "Your courier is on the way" — the owner's own tap, because he is the
     * one who knows the man has actually driven off. The letter goes in the
     * customer's language and the same words sit on a WhatsApp button beside
     * it, for the customers who read that sooner.
     */
    private static function onTheWayAction(string $name): Tables\Actions\Action
    {
        return Tables\Actions\Action::make($name)
            ->label('Kuryer yoldadır')
            ->icon('heroicon-o-paper-airplane')
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('Müştəriyə bildirilsin?')
            ->modalDescription(fn (Order $record) => CustomerNotice::onTheWayText($record))
            ->modalSubmitActionLabel('Göndər')
            ->visible(fn (Order $record) => (bool) auth()->user()?->isStaff()
                && filled($record->courierLabel())
                && ! in_array($record->status, ['cancelled', 'refunded', 'completed'], true))
            ->action(function (Order $record) {
                $failed = Courier::tellCustomer($record);
                $whatsapp = CustomerNotice::onTheWayWhatsapp($record);

                Notification::make()
                    ->status($failed ? 'warning' : 'success')
                    ->title($failed ? 'Məktub getmədi' : 'Müştəriyə bildirildi')
                    ->body($failed ?: 'Sifariş #'.$record->id)
                    ->actions(array_filter([
                        $whatsapp ? NotificationAction::make('whatsapp')
                            ->label('WhatsApp-a yaz')
                            ->url($whatsapp, shouldOpenInNewTab: true)
                            ->button() : null,
                    ]))
                    ->persistent()
                    ->send();
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('№')
                    ->sortable()
                    ->searchable()
                    ->visibleFrom('md'),   // on a phone the number is under the name
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Müştəri')
                    ->searchable()
                    ->weight('bold')
                    // A rush order wears a red «⚡ Təcili» under the name, so it is
                    // seen in the list at once, on a phone as well.
                    ->description(fn (Order $r) => $r->isRush()
                        ? new HtmlString('#'.$r->id.' <span style="display:inline-block;margin-left:.35rem;padding:.05rem .5rem;border-radius:999px;background:#dc2626;color:#fff;font-size:.72rem;font-weight:700;white-space:nowrap">⚡ Təcili'.($r->rush_free && ! ((float) $r->rush_fee > 0) ? ' · pulsuz' : '').'</span>')
                        : ($r->source === Order::FROM_WHATSAPP_LINK
                            ? new HtmlString('#'.$r->id.' <span style="display:inline-block;margin-left:.35rem;padding:.05rem .5rem;border-radius:999px;background:#15803d;color:#fff;font-size:.72rem;font-weight:700;white-space:nowrap">WhatsApp linki</span>')
                            : '#'.$r->id))
                    ->wrap(),   // two lines on a phone rather than pushing the status off the screen
                // On a phone: customer, amount with the day, status — the rest from a tablet up.
                Tables\Columns\TextColumn::make('contact_phone')
                    ->label('Telefon')
                    ->visibleFrom('md'),
                Tables\Columns\TextColumn::make('courier_name')
                    ->label('Kuryer')
                    ->placeholder('—')
                    ->description(fn (Order $r) => $r->courier_taken_at?->format('d.m H:i'))
                    ->visibleFrom('lg'),
                Tables\Columns\TextColumn::make('items_count')
                    ->label('Məhsul sayı')
                    ->counts('items')
                    ->visibleFrom('lg'),
                Tables\Columns\TextColumn::make('delivery_name')
                    ->label('Çatdırılma')
                    ->visibleFrom('lg')
                    ->placeholder('—')
                    ->description(fn (Order $r) => $r->delivery_type ? $r->deliverySummary() : null)
                    ->wrap(),
                // The day the box has to be ready travels under the money, so
                // a phone shows both without a column of its own.
                Tables\Columns\TextColumn::make('total')
                    ->label('Məbləğ')
                    ->getStateUsing(fn (Order $r) => $r->total() > 0 ? Price::format($r->total()) : '—')
                    ->description(fn (Order $r) => $r->delivery_date
                        ? new HtmlString(e(Carbon::parse($r->delivery_date)->format('d.m.Y'))
                            .($r->delivery_slot ? '<br>'.e(str_replace(' — ', '–', $r->delivery_slot)) : ''))
                        : null)
                    ->wrap(),
                // Tapped in the list, it asks for the new status straight away.
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->action(self::statusAction('status_quick'))
                    ->tooltip('Dəyişmək üçün toxunun')
                    ->colors([
                        'gray' => 'awaiting_payment',
                        'warning' => fn ($state) => in_array($state, ['payment_check', 'pending'], true),
                        'info' => 'confirmed',
                        'primary' => 'ready',
                        'success' => 'completed',
                        'danger' => 'cancelled',
                    ])
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state)
                    ->wrap(),
                // When it actually reached the customer, for the orders that have.
                Tables\Columns\TextColumn::make('delivered_at')
                    ->label('Təhvil')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->placeholder('—')
                    ->visibleFrom('lg'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tarix')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->visibleFrom('md'),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('items'))
            ->defaultSort('created_at', 'desc')
            ->filters([
                // One day is the usual question, so picking the first date
                // fills the second with the same day; a range is one more tap.
                Tables\Filters\Filter::make('dates')
                    ->form([
                        Forms\Components\Select::make('by')
                            ->label('Hansı tarixə görə')
                            ->options(['delivery_date' => 'Çatdırılma günü', 'created_at' => 'Sifariş verilən gün'])
                            ->default('delivery_date')
                            ->selectablePlaceholder(false)
                            ->columnSpan(['default' => 2, 'sm' => 1]),
                        Forms\Components\DatePicker::make('from')
                            ->label('Tarixdən')
                            ->native(false)
                            ->displayFormat('d.m.Y')
                            ->placeholder('Gün seçin')
                            ->closeOnDateSelection()
                            ->live()
                            ->afterStateUpdated(fn ($state, Forms\Set $set) => $set('until', $state)),
                        Forms\Components\DatePicker::make('until')
                            ->label('Tarixədək')
                            ->native(false)
                            ->displayFormat('d.m.Y')
                            ->placeholder('Gün seçin')
                            ->closeOnDateSelection()
                            ->live(),
                    ])
                    ->columns(['default' => 2, 'sm' => 3])
                    ->columnSpan(['default' => 2, 'lg' => 3])
                    ->query(function ($query, array $data) {
                        $column = ($data['by'] ?? null) === 'created_at' ? 'created_at' : 'delivery_date';

                        return $query
                            ->when($data['from'] ?? null, fn ($q, $day) => $q->whereDate($column, '>=', Carbon::parse($day)->toDateString()))
                            ->when($data['until'] ?? null, fn ($q, $day) => $q->whereDate($column, '<=', Carbon::parse($day)->toDateString()));
                    })
                    ->indicateUsing(function (array $data): ?string {
                        $from = filled($data['from'] ?? null) ? Carbon::parse($data['from'])->format('d.m.Y') : null;
                        $until = filled($data['until'] ?? null) ? Carbon::parse($data['until'])->format('d.m.Y') : null;

                        if (! $from && ! $until) {
                            return null;
                        }

                        $name = ($data['by'] ?? null) === 'created_at' ? 'Sifariş verilən gün' : 'Çatdırılma günü';

                        return $name.': '.($from === $until ? $from : ($from ?? '…').' – '.($until ?? '…'));
                    }),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES),
                Tables\Filters\Filter::make('rush')
                    ->label('Yalnız təcili')
                    ->toggle()
                    ->query(fn ($query) => $query->where(fn ($q) => $q->where('rush_fee', '>', 0)->orWhere('rush_free', true))),
            ], layout: Tables\Enums\FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(['default' => 2, 'lg' => 5])
            // Only a phone sees this button: there the open panel pushed the
            // first order off the screen. A computer always shows the panel
            // (the styles are in AdminPanelProvider).
            ->filtersTriggerAction(fn (Tables\Actions\Action $action) => $action
                ->button()
                ->label('Tarixə görə tap'))
            ->actions([
                // Behind one ⋮ button: two buttons side by side pushed the
                // status off a phone screen, and more will be added in time.
                Tables\Actions\ActionGroup::make([
                    // The receipt is checked, the money is in: the order is on.
                    Tables\Actions\Action::make('confirm_payment')
                        ->label('Ödənişi təsdiqlə')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalDescription(fn (Order $record) => 'Sifariş #'.$record->id.' — '.Price::format($record->total())
                            .($record->paymentAccount ? ' · '.$record->paymentAccount->label : ''))
                        ->visible(fn (Order $record) => in_array($record->status, ['awaiting_payment', 'payment_check'], true))
                        ->action(function (Order $record) {
                            $record->forceFill(['status' => 'confirmed', 'payment_confirmed_at' => now()])->save();
                            Notification::make()->success()->title('Ödəniş təsdiqləndi')->send();
                        }),
                    self::statusAction('status_change'),
                    self::courierAction('courier_assign'),
                    self::onTheWayAction('courier_on_the_way'),
                    // The same words, but by hand, for a customer who reads
                    // WhatsApp sooner than his mail.
                    Tables\Actions\Action::make('whatsapp')
                        ->label('WhatsApp-a yaz')
                        ->icon('heroicon-o-chat-bubble-left-right')
                        ->color('success')
                        ->url(fn (Order $record) => CustomerNotice::whatsapp($record), shouldOpenInNewTab: true)
                        ->visible(fn (Order $record) => filled(CustomerNotice::whatsapp($record))),
                    Tables\Actions\EditAction::make(),
                ]),
            ])
            ->bulkActions([
                self::readyBulkAction(),
                self::statusBulkAction(),
                self::courierBulkAction(),
                Tables\Actions\BulkActionGroup::make([
                    self::paidBulkAction(),
                    self::onTheWayBulkAction(),
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn () => (bool) auth()->user()?->isAdmin())
                        ->modalDescription('Silinən sifarişlərin materialları anbara qayıdır, kitablardan çıxır. Adətən silmək yox, ləğv etmək lazımdır.'),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ItemsRelationManager::class,
            RelationManagers\AdjustmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }

    /* The owner writes down the orders that reach him on WhatsApp
       (Pages\CreateOrder), so the list has its «new» button. */
    public static function canCreate(): bool
    {
        return (bool) auth()->user()?->isStaff();
    }

    public static function getNavigationBadge(): ?string
    {
        // 'pending' is what an order gets only when there is no way to pay at
        // all; with the card on, a new order waits for money instead, and the
        // badge had been dark ever since.
        return static::getModel()::whereIn('status', Order::WAITING)->count() ?: null;
    }
}
