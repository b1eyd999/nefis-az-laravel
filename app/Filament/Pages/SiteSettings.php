<?php

namespace App\Filament\Pages;

use App\Models\DeliveryMethod;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Support\ChatBot;
use App\Support\Contact;
use App\Support\CustomerNotice;
use App\Support\DeliveryTime;
use App\Support\Epoint;
use App\Support\Gonderish;
use App\Support\Scheduler;
use App\Support\MailToTelegram;
use App\Support\Telegram;
use App\Support\Seo;
use Filament\Actions;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * Site-wide switches: closing the site for maintenance, payments, how the net
 * profit is shared out, and the codes that prove the site is the owner's to
 * Google, Yandex and Bing.
 */
class SiteSettings extends Page implements HasActions, HasForms
{
    use InteractsWithActions;
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Tənzimləmələr';

    protected static ?string $title = 'Tənzimləmələr';

    protected static ?string $slug = 'settings';

    protected static ?int $navigationSort = 90;

    protected static string $view = 'filament.pages.site-settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function mount(): void
    {
        $this->form->fill([
            'maintenance' => Setting::get(Setting::MAINTENANCE) === '1',
            Setting::COOKIE_NOTICE => Setting::get(Setting::COOKIE_NOTICE) === '1',
            'maintenance_message' => Setting::get(Setting::MAINTENANCE_MESSAGE),
            'payment_limit' => (int) Setting::get(Setting::PAYMENT_LIMIT),
            'payment_window_hours' => (int) Setting::get(Setting::PAYMENT_WINDOW_HOURS),
            'payment_note' => Setting::get(Setting::PAYMENT_NOTE),
            'epoint_enabled' => Setting::get(Setting::EPOINT_ENABLED) === '1',
            'epoint_wallet' => Setting::get(Setting::EPOINT_WALLET) === '1',
            'whatsapp_enabled' => Setting::get(Setting::WHATSAPP_ENABLED) === '1',
            'whatsapp_phone_id' => Setting::get(Setting::WHATSAPP_PHONE_ID),
            'whatsapp_number' => Setting::get(Setting::WHATSAPP_NUMBER),
            'whatsapp_token' => \App\Support\WhatsApp::token(),
            'whatsapp_verify' => \App\Support\WhatsApp::verifyWord(),
            'whatsapp_app_secret' => \App\Support\WhatsApp::appSecret(),
            'gonderish_key' => Gonderish::key(),
            'gonderish_placed' => Setting::get(Setting::GONDERISH_PLACED) === '1',
            'gonderish_paid' => Setting::get(Setting::GONDERISH_PAID) === '1',
            'gonderish_on_the_way' => Setting::get(Setting::GONDERISH_ON_THE_WAY) === '1',
            'gonderish_statuses' => Gonderish::statuses(),
            'epoint_public_key' => Epoint::publicKey(),
            'epoint_private_key' => Epoint::privateKey(),
            'geoapify_key' => \App\Support\MapImage::key(),
            'seo_google' => Setting::get(Setting::SEO_GOOGLE),
            'seo_yandex' => Setting::get(Setting::SEO_YANDEX),
            'seo_bing' => Setting::get(Setting::SEO_BING),
            'seo_analytics' => Setting::get(Setting::SEO_ANALYTICS),
            'google_client_id' => Setting::get(Setting::GOOGLE_CLIENT_ID),
            'contact_phone' => Setting::get(Setting::CONTACT_PHONE),
            'contact_phone_2' => Setting::get(Setting::CONTACT_PHONE_2),
            'contact_hours' => Setting::get(Setting::CONTACT_HOURS),
            'legal_name' => Setting::get(Setting::LEGAL_NAME),
            'legal_voen' => Setting::get(Setting::LEGAL_VOEN),
            'legal_address' => Setting::get(Setting::LEGAL_ADDRESS),
            'delivery_lead_days' => (int) Setting::get(Setting::DELIVERY_LEAD_DAYS),
            'delivery_slots' => Setting::get(Setting::DELIVERY_SLOTS),
            'rush_fee' => DeliveryTime::rushFee(),
            'free_delivery_from' => DeliveryMethod::freeFrom(),
            'chocolate_min_g' => (int) Setting::get(Setting::CHOCOLATE_MIN_G),
            'chocolate_max_g' => (int) Setting::get(Setting::CHOCOLATE_MAX_G),
            'notify_email' => Setting::get(Setting::NOTIFY_EMAIL) === '1',
            'payment_remind_after' => (int) Setting::get(Setting::PAYMENT_REMIND_AFTER),
            'morning_note' => Setting::get(Setting::MORNING_NOTE) === '1',
            'morning_note_at' => Setting::get(Setting::MORNING_NOTE_AT),
            'after_sale' => Setting::get(Setting::AFTER_SALE) === '1',
            'after_sale_after' => (int) Setting::get(Setting::AFTER_SALE_AFTER),
            'after_sale_percent' => (float) Setting::get(Setting::AFTER_SALE_PERCENT),
            'after_sale_days' => (int) Setting::get(Setting::AFTER_SALE_DAYS),
            'sale_toasts' => Setting::get(Setting::SALE_TOASTS) === '1',
            'telegram_token' => Telegram::token(),
            'telegram_chat' => Telegram::chat(),
            'telegram_courier_token' => Setting::get(Setting::TELEGRAM_COURIER_TOKEN) ? Telegram::courierToken() : null,
            'telegram_courier_chat' => Telegram::courierChat(),
            'telegram_signup_token' => Setting::get(Setting::TELEGRAM_SIGNUP_TOKEN) ? Telegram::signupToken() : null,
            'telegram_signup_chat' => Telegram::signupChat(),
            'mail_telegram' => Setting::get(Setting::MAIL_TELEGRAM) === '1',
            'mail_telegram_chat' => Setting::get(Setting::MAIL_TELEGRAM_CHAT),
            'chat_enabled' => Setting::get(Setting::CHAT_ENABLED) === '1',
            'chat_token' => ChatBot::token(),
            'chat_chat' => ChatBot::chat(),
        ]);
    }

    /** The two buttons that set the bot up: find the chat, then try it. */
    protected function getHeaderActions(): array
    {
        return [
            // Whether the keys in the admin are the ones the gateway knows,
            // answered by the gateway itself. Nothing is charged: it only
            // offers a payment page, and we throw the address away.
            // The Göndəriş key, asked of Göndəriş itself: nothing is sent.
            Actions\Action::make('gonderishCheck')
                ->label('Göndəriş: yoxla')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->color('gray')
                ->action(function () {
                    [$ok, $answer] = Gonderish::check($this->data['gonderish_key'] ?? null);
                    Notification::make()->{$ok ? 'success' : 'danger'}()
                        ->title($answer)->persistent()->send();
                }),
            /*
             * The only check that goes the whole way. «yoxla» above asks
             * Göndəriş about the key and gets an answer even when sending is
             * barred — the terms were never accepted in the cabinet, or the
             * number's queue is paused there — because those refusals belong
             * to the send, not to the key. So one real message.
             */
            Actions\Action::make('gonderishTest')
                ->label('Göndəriş: sınaq mesajı')
                ->icon('heroicon-o-paper-airplane')
                ->color('gray')
                ->form([
                    Forms\Components\TextInput::make('phone')
                        ->label('Hansı nömrəyə')
                        ->tel()
                        ->placeholder('0501234567')
                        ->helperText('Öz nömrənizi yazın — ora bir yoxlama mesajı gedəcək.')
                        ->required(),
                ])
                ->action(function (array $data) {
                    [$ok, $answer] = Gonderish::test((string) ($data['phone'] ?? ''));
                    Notification::make()->{$ok ? 'success' : 'danger'}()
                        ->title($answer)->persistent()->send();
                }),
            Actions\Action::make('epointCheck')
                ->label('Kart: açarları yoxla')
                ->icon('heroicon-o-credit-card')
                ->color('gray')
                ->action(function () {
                    $answer = Epoint::check();

                    if (($answer['status'] ?? null) === Epoint::SUCCESS && ! empty($answer['redirect_url'])) {
                        Notification::make()->success()
                            ->title('Açarlar düzgündür — epoint ödəniş səhifəsi verdi')
                            ->body('İndi sınaq sifarişi verib "Kartla ödə" düyməsini yoxlaya bilərsiniz.')
                            ->persistent()->send();

                        return;
                    }

                    Notification::make()->danger()
                        ->title('Epoint qəbul etmədi: ' . ($answer['message'] ?? 'cavab gəlmədi'))
                        ->body('Açıq və şəxsi açarı kabinetdən yenidən köçürün. Brauzerin öz parolu "Private key" xanasına düşə bilər — əvvəlcə xananı boşaldın.')
                        ->persistent()->send();
                }),
            Actions\Action::make('findChat')
                ->label('Telegram: chat-ı tap')
                ->icon('heroicon-o-magnifying-glass')
                ->color('gray')
                ->action(function () {
                    try {
                        $this->data['telegram_chat'] = Telegram::findChat($this->data['telegram_token'] ?? null);
                        Notification::make()->success()->title('Tapıldı — indi "Saxla" düyməsini basın')->send();
                    } catch (\RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),
            Actions\Action::make('findCourierChat')
                ->label('Telegram: kuryer chat-ı')
                ->icon('heroicon-o-truck')
                ->color('gray')
                ->action(function () {
                    try {
                        $this->data['telegram_courier_chat'] = Telegram::findChat(
                            $this->data['telegram_courier_token'] ?: ($this->data['telegram_token'] ?? null),
                        );
                        Notification::make()->success()->title('Tapıldı — indi "Saxla" düyməsini basın')
                            ->body('Botu kuryer qrupuna əlavə edib qrupda bir mesaj yazın, sonra bu düyməni basın.')->send();
                    } catch (\RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),
            Actions\Action::make('findSignupChat')
                ->label('Telegram: qeydiyyat chat-ı')
                ->icon('heroicon-o-user-plus')
                ->color('gray')
                ->action(function () {
                    try {
                        $this->data['telegram_signup_chat'] = Telegram::findChat(
                            $this->data['telegram_signup_token'] ?: ($this->data['telegram_token'] ?? null),
                        );
                        Notification::make()->success()->title('Tapıldı — indi "Saxla" düyməsini basın')
                            ->body('Bota "/start" yazın (və ya onu qrupa əlavə edib bir mesaj yazın), sonra bu düyməni basın.')->send();
                    } catch (\RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),
            Actions\Action::make('courierTaps')
                ->label('Kuryer düyməsini işə sal')
                ->icon('heroicon-o-cursor-arrow-rays')
                ->color('gray')
                ->visible(fn () => Telegram::courierOn())
                ->action(function () {
                    if (! Telegram::watchTaps()) {
                        Notification::make()->danger()->title('Alınmadı')
                            ->body('Token düzgündürmü? Saytın ünvanı https ilə açılmalıdır.')->persistent()->send();

                        return;
                    }
                    Notification::make()->success()->title('İşə salındı')
                        ->body('İndi qrupda "Mən götürürəm" düyməsinə basan kuryerin adı mesajın altında yazılacaq.')
                        ->persistent()->send();
                }),
            Actions\Action::make('findChatBot')
                ->label('Söhbət: chat-ı tap')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->color('gray')
                ->action(function () {
                    try {
                        $this->data['chat_chat'] = Telegram::findChat($this->data['chat_token'] ?: ChatBot::token());
                        Notification::make()->success()->title('Tapıldı: ' . $this->data['chat_chat'])
                            ->body('İndi "Yadda saxla" düyməsini basın.')->send();
                    } catch (\RuntimeException $e) {
                        Notification::make()->danger()->title('Alınmadı')->body($e->getMessage())->persistent()->send();
                    }
                }),
            Actions\Action::make('testChatBot')
                ->label('Söhbətə test mesajı')
                ->icon('heroicon-o-paper-airplane')
                ->color('gray')
                ->visible(fn () => ChatBot::enabled())
                ->action(fn () => Telegram::send(
                    '✅ Nefis: saytdakı söhbət işləyir. Müştəri yazanda mesaj buraya gələcək, cavab üçün mesaja reply yazın.',
                    ChatBot::chat(),
                    ChatBot::token(),
                ) ? Notification::make()->success()->title('Göndərildi')->send()
                  : Notification::make()->danger()->title('Getmədi')->send()),
            /* The card as a letter would make it, so the owner can see where
               it lands before trusting the mailbox to it. */
            Actions\Action::make('testMail')
                ->label('Poçt → Telegram: test')
                ->icon('heroicon-o-envelope')
                ->color('gray')
                ->visible(fn () => MailToTelegram::on())
                ->action(function () {
                    $card = MailToTelegram::card(MailToTelegram::read(
                        "From: =?UTF-8?B?QXlnw7xuIE3JmWxpa292YQ==?= <aygun@example.com>\n"
                        . "Subject: =?UTF-8?B?U2lmYXJpxZ8gaGFxcsSxbmRh?=\n"
                        . "Date: " . now()->toRfc2822String() . "\n"
                        . "Content-Type: text/plain; charset=UTF-8\n\n"
                        . "Salam! Bu, yoxlama məktubudur — poçta gələn məktublar indi buraya da düşür.\n"
                    ));

                    Telegram::send($card, MailToTelegram::chat())
                        ? Notification::make()->success()->title('Göndərildi')
                            ->body('Telegram-a baxın: məktub kartı belə görünəcək.')->send()
                        : Notification::make()->danger()->title('Getmədi')
                            ->body('Token və ya chat yazılmayıb.')->send();
                }),
            Actions\Action::make('testCourier')
                ->label('Kuryerə test mesajı')
                ->icon('heroicon-o-paper-airplane')
                ->color('gray')
                ->visible(fn () => Telegram::courierOn())
                ->action(fn () => Telegram::send(
                    '🚚 Nefis: kuryer bildirişləri işləyir. Sifariş hazır olanda ünvan və telefon bura gələcək.',
                    Telegram::courierChat(),
                    Telegram::courierToken(),
                )
                    ? Notification::make()->success()->title('Göndərildi — kuryer qrupuna baxın')->send()
                    : Notification::make()->danger()->title('Göndərilmədi. Əvvəlcə "Saxla", sonra token və chat-ı yoxlayın.')->send()),
            Actions\Action::make('testEmail')
                ->label('Test e-poçtu')
                ->icon('heroicon-o-envelope')
                ->color('gray')
                ->action(function () {
                    $to = trim((string) auth()->user()?->email);
                    if ($to === '') {
                        Notification::make()->danger()->title('Hesabınızda e-poçt yoxdur')->send();

                        return;
                    }
                    $error = CustomerNotice::test($to);
                    $error === null
                        ? Notification::make()->success()->title('Göndərildi — ' . $to . ' ünvanına baxın')
                            ->body('Gəlmədisə, spam qovluğunu da yoxlayın.')->persistent()->send()
                        : Notification::make()->danger()->title('Göndərilmədi')->body($error)->persistent()->send();
                }),
            Actions\Action::make('testSignup')
                ->label('Qeydiyyat: test mesajı')
                ->icon('heroicon-o-user-plus')
                ->color('gray')
                ->visible(fn () => Telegram::signupOn())
                ->action(function () {
                    /* Sent with the saved settings, not with what is typed on
                       the page — so a "yes" here means the shop itself can do
                       it, not just this form. */
                    $sent = Telegram::post(
                        'sendMessage',
                        ['text' => '✅ Nefis: qeydiyyat bildirişləri işləyir. '
                            . 'Kimsə hesab açan kimi bura yazacağam.'],
                        Telegram::signupChat(),
                        Telegram::signupToken(),
                    );

                    $sent
                        ? Notification::make()->success()->title('Göndərildi — Telegram-a baxın')->send()
                        : Notification::make()->danger()->title('Göndərilmədi')
                            ->body('Əvvəlcə "Saxla", sonra tokeni və chat-ı yoxlayın.')->send();
                }),
            Actions\Action::make('testMessage')
                ->label('Telegram: test mesajı')
                ->icon('heroicon-o-paper-airplane')
                ->color('gray')
                ->action(fn () => Telegram::send('✅ Nefis: bildirişlər işləyir. Sifariş gələndə bura yazacağam.')
                    ? Notification::make()->success()->title('Göndərildi — Telegram-a baxın')->send()
                    : Notification::make()->danger()->title('Göndərilmədi. Əvvəlcə "Saxla", sonra token və Chat ID-ni yoxlayın.')->send()),
        ];
    }

    public function form(Form $form): Form
    {
        return $form
            ->statePath('data')
            ->schema([
                Forms\Components\Section::make('Texniki işlər')
                    ->description('Açıq olanda müştərilər saytın yerinə "texniki işlər" səhifəsini görür. Siz və menecerlər saytdan və admin paneldən adi qaydada istifadə edirsiniz.')
                    ->schema([
                        Forms\Components\Toggle::make('maintenance')->label('Saytı texniki işlərə bağla')->onColor('danger'),
                        Forms\Components\Textarea::make('maintenance_message')->label('Müştərilərə yazı')->rows(3)->required()->maxLength(500),
                    ]),
                Forms\Components\Section::make('Avtomatik işlər')
                    ->description('Sayt özü gördüyü işlər: ödənilməmiş sifarişlərin ləğvi və materialların anbara qayıtması. '
                        . 'Bunlar hostinqdəki bir "cron" yazısı ilə işə düşür — o yazı yoxdursa, heç biri baş vermir.')
                    ->schema([
                        Forms\Components\Placeholder::make('schedule_seen')
                            ->label('Vəziyyət')
                            ->content(function () {
                                $last = Scheduler::lastRun();

                                if (Scheduler::isRunning()) {
                                    return new \Illuminate\Support\HtmlString(
                                        '<span style="color:#16a34a; font-weight:600;">✓ İşləyir</span> — son yoxlama '
                                        . e($last->format('d.m.Y H:i')) . '.'
                                    );
                                }

                                return new \Illuminate\Support\HtmlString(
                                    '<span style="color:#dc2626; font-weight:600;">⚠ İşləmir</span> — '
                                    . ($last ? 'son yoxlama ' . e($last->format('d.m.Y H:i')) . '.' : 'heç vaxt işə düşməyib.')
                                    . '<br>cPanel → <b>Cron Jobs</b> → hər xanaya <b>*</b> yazın (dəqiqə, saat, gün, ay, həftə günü), '
                                    . '<b>Command</b> xanasına aşağıdakı sətri yapışdırın və <b>Add New Cron Job</b> basın. '
                                    . 'Bir neçə dəqiqədən sonra bu sətir "İşləyir" olacaq.'
                                );
                            }),
                        Forms\Components\Placeholder::make('schedule_cron')
                            ->label('Cron sətri')
                            ->content(fn () => new \Illuminate\Support\HtmlString(
                                '<code style="user-select:all; word-break:break-all; font-size:.8rem;">' . e(Scheduler::cronCommand()) . '</code>'
                            ))
                            ->visible(fn () => ! Scheduler::isRunning()),
                    ]),
                Forms\Components\Section::make('Dizayn şəkilləri (Yandex Disk)')
                    ->description('Qutu şəkilləri yüzlərlə meqabaytdır, ona görə saytda yox, Yandex Diskdə saxlanılır — sayt yalnız linki verir. '
                        . 'Paylaşım açarı serverdəki yandex-media.txt faylındadır və git-ə heç vaxt düşmür.')
                    ->schema([
                        Forms\Components\Placeholder::make('media_key')
                            ->label('Vəziyyət')
                            ->content(fn () => new \Illuminate\Support\HtmlString(
                                filled(config('media.yandex_public_key'))
                                    ? '<span style="color:#16a34a; font-weight:600;">✓ Açar yerindədir</span> — Yandex Diskdəki şəkillər açılır.'
                                    : '<span style="color:#dc2626; font-weight:600;">⚠ Açar yoxdur</span> — yalnız serverdə olan şəkillər görünür; '
                                        . 'Yandex Diskdə saxlananlar açılmayacaq.<br>Faylı geri qoyun: '
                                        . '<code style="user-select:all;">/home/darkftga/nefis-laravel/yandex-media.txt</code> — içində yalnız paylaşım linki olmalıdır.'
                            )),
                    ]),
                Forms\Components\Section::make('Ödəniş')
                    ->description('Müştəri "Ödəniş hesabları"ndakı hesaba köçürür və çeki yükləyir. Bir hesab limitini doldurduqda növbəti hesaba keçilir.')
                    ->schema([
                        Forms\Components\TextInput::make('payment_limit')
                            ->label('Bir hesaba neçə sifariş')->numeric()->minValue(1)->maxValue(500)->required(),
                        Forms\Components\TextInput::make('payment_window_hours')
                            ->label('Neçə saat ərzində')->numeric()->minValue(1)->maxValue(720)->suffix('saat')->required()
                            ->helperText('Bu müddət keçdikcə sayğac özü boşalır.'),
                        Forms\Components\Textarea::make('payment_note')
                            ->label('Ödəniş səhifəsindəki yazı')->rows(2)->maxLength(300)->columnSpanFull(),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Kartla onlayn ödəniş (ePoint)')
                    ->description('Açıq olanda ödəniş səhifəsində "Kartla ödə" düyməsi görünür: müştəri epoint.az-da kartla ödəyir və sifariş '
                        . 'bank təsdiqi gəldiyi kimi özü təsdiqlənir — çek gözləmək lazım deyil. Açarları epoint.az kabinetindən götürürsünüz '
                        . '(Ayarlar → API). Kabinetdə "Nəticə" ünvanı olaraq bunu yazın: ' . self::resultUrl())
                    ->schema([
                        Forms\Components\Toggle::make('epoint_enabled')
                            ->label('Kartla ödəniş açıq olsun')
                            ->helperText('Hər iki açar yazılmayınca düymə görünmür.')
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('epoint_wallet')
                            ->label('Google Pay / Apple Pay düyməsi')
                            ->helperText('Epoint bu xidməti hesabınız üçün açandan sonra işə salın. '
                                . 'Bağlı olanda müştəri yalnız adi kart səhifəsini görür.')
                            ->columnSpanFull(),
                        Forms\Components\Placeholder::make('apple_pay_fetched')
                            ->label('Apple-ın yoxlama faylı')
                            ->content(fn () => new \Illuminate\Support\HtmlString(self::appleVisits()))
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('epoint_public_key')
                            ->label('Public key')
                            ->autocomplete(false)
                            ->maxLength(190),
                        Forms\Components\TextInput::make('epoint_private_key')
                            ->label('Private key')
                            ->password()->revealable()->autocomplete(false)
                            ->maxLength(190)
                            ->helperText('Şifrələnmiş saxlanılır. Heç kimə göndərməyin.'),
                    ])
                    ->columns(2)
                    ->collapsible(),
                Forms\Components\Section::make('WhatsApp (admin panelində)')
                    ->description('Açıq olanda müştərinin WhatsApp yazışması panelin «WhatsApp» '
                        . 'səhifəsində görünür və işçilər oradan cavab verə bilir — hər cavabın '
                        . 'altında kimin yazdığı qalır. Bu nömrə Meta-nın API-sinə verilir və '
                        . 'adi WhatsApp tətbiqində işləməyi dayandırır, ona görə ikinci nömrəni '
                        . 'telefonda saxlayın. Meta-da «Webhook» ünvanı olaraq bunu yazın: '
                        . self::hookUrl())
                    ->schema([
                        Forms\Components\Toggle::make('whatsapp_enabled')
                            ->label('WhatsApp panelə gəlsin')
                            ->helperText('Nömrə və açar yazılmayınca səhifə görünmür.')
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('whatsapp_number')
                            ->label('Nömrə')
                            ->placeholder('+994 55 383 86 89')
                            ->helperText('Yalnız göstərmək üçün — müştəriyə zəng edəndə lazım olur.')
                            ->maxLength(40),
                        Forms\Components\TextInput::make('whatsapp_phone_id')
                            ->label('Phone number ID')
                            ->helperText('Meta-da: WhatsApp → API Setup. Nömrənin özü yox, nömrənin nömrəsi.')
                            ->autocomplete(false)
                            ->maxLength(64),
                        Forms\Components\TextInput::make('whatsapp_token')
                            ->label('Daimi açar (System user token)')
                            ->password()->revealable()->autocomplete(false)
                            ->helperText('Şifrələnmiş saxlanılır. Müvəqqəti açar 24 saatdan sonra ölür — '
                                . 'Business Settings → System users-dən daimi olanı götürün.')
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('whatsapp_verify')
                            ->label('Verify token')
                            ->password()->revealable()->autocomplete(false)
                            ->helperText('Özünüz uydurduğunuz söz. Meta-da webhook qurarkən eynisini yazın.')
                            ->maxLength(190),
                        Forms\Components\TextInput::make('whatsapp_app_secret')
                            ->label('App secret')
                            ->password()->revealable()->autocomplete(false)
                            ->helperText('Meta-da: App settings → Basic. Hər bildirişin doğrudan Meta-dan '
                                . 'gəldiyini yoxlamaq üçündür — onsuz heç nə qəbul edilmir.')
                            ->maxLength(190),
                    ])
                    ->columns(2)
                    ->collapsible(),
                Forms\Components\Section::make('Lokasiya xəritələri')
                    ->description('«lokasiya» qutularında müştərinin seçdiyi yerin küçələri buradan gəlir. '
                        . 'Pulsuz hesab geoapify.com-da açılır (Projects → API Keys). Açar yazılmayınca xəritə '
                        . 'pəncərələri boş görünür.')
                    ->schema([
                        Forms\Components\TextInput::make('geoapify_key')
                            ->label('Geoapify API key')
                            ->autocomplete(false)
                            ->maxLength(190)
                            ->helperText(fn () => \App\Support\MapImage::ready()
                                ? 'Hal-hazırda yazılıb. Şifrələnmiş saxlanılır və brauzerə çıxmır.'
                                : 'Hal-hazırda YAZILMAYIB — xəritə pəncərələri boş görünür.')
                            ->columnSpanFull(),
                        Forms\Components\Actions::make([
                            Forms\Components\Actions\Action::make('test_geoapify')
                                ->label('Açarı yoxla')
                                ->icon('heroicon-m-map-pin')
                                ->color('gray')
                                ->action(function () {
                                    /* Asked of the service itself, with the key
                                       as it is stored now — so the answer is
                                       about the shop, not about this form. */
                                    $r = \App\Support\MapImage::probe();

                                    $title = match ($r['why']) {
                                        'ok' => 'Açar işləyir',
                                        'no-key' => 'Açar yazılmayıb',
                                        'not-a-key' => 'Bu açar deyil — ehtimal ki, bütöv ünvan yapışdırılıb',
                                        'unreachable' => 'Server Geoapify-ə çıxa bilmir',
                                        'refused' => 'Geoapify açarı qəbul etmədi',
                                        default => 'Cavab gəldi, amma boş',
                                    };

                                    $hint = match ($r['why']) {
                                        'ok' => 'Tapıldı: ',
                                        'no-key' => 'Yuxarıdakı sahəyə açarı yazıb səhifəni yadda saxlayın.',
                                        'not-a-key' => 'Yalnız apiKey=-dən sonrakı hissəni yapışdırın: ',
                                        'refused' => 'Kabinetdə açarı bir də yoxlayın. Servisin cavabı: ',
                                        'unreachable' => 'Hostinq kənarə buünvana bağlana bilmir. Xəta: ',
                                        default => 'Servisin cavabı: ',
                                    };

                                    \Filament\Notifications\Notification::make()
                                        ->title($title)
                                        ->body($hint . $r['detail'])
                                        ->status($r['ok'] ? 'success' : 'warning')
                                        ->persistent()
                                        ->send();
                                }),
                        ])->columnSpanFull(),
                    ])
                    ->collapsible(),
                Forms\Components\Section::make('Əlaqə')
                    ->description('Saytın aşağısında və mobil menyuda görünür. Nömrə həm zəng, həm də WhatsApp üçün işlədilir.')
                    ->schema([
                        Forms\Components\TextInput::make('contact_phone')
                            ->label('Əsas telefon (WhatsApp)')
                            ->tel()
                            ->placeholder('+994 55 383 86 89')
                            ->helperText('Ölkə kodu ilə yazın. Boş qalsa, saytda yalnız Instagram göstərilir. '
                                . 'WhatsApp düyməsi və Google-un oxuduğu nömrə — məhz bu.')
                            ->maxLength(30),
                        Forms\Components\TextInput::make('contact_phone_2')
                            ->label('İkinci telefon')
                            ->tel()
                            ->placeholder('+994 99 230 80 50')
                            ->helperText('İstəyə görə. Saytda birincinin yanında göstərilir, '
                                . 'əlaqə səhifəsində öz WhatsApp linki ilə. Boş qoysanız, heç nə dəyişmir.')
                            ->maxLength(30),
                        Forms\Components\TextInput::make('contact_hours')
                            ->label('İş saatları')
                            ->placeholder('Hər gün 10:00 — 20:00')
                            ->maxLength(80),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Çərəzlər')
                    ->description('Səhifənin altındakı zolaq: ziyarətçidən Google Analytics-in işləməsinə icazə soruşur.')
                    ->schema([
                        Forms\Components\Toggle::make(\App\Models\Setting::COOKIE_NOTICE)
                            ->label('Çərəz zolağını göstər')
                            ->helperText('Zolaq yalnız Google Analytics qoşulubsa görünür — başqa heç nə '
                                . 'könüllü deyil: səbət, forma qorunması və yadda qalan rəng saytın '
                                . 'işləməsi üçündür, onlardan imtina səbətsiz qalmaq deməkdir. '
                                . 'Analitika qoşulmayıbsa, soruşulacaq bir şey yoxdur və zolaq çıxmır.')
                            ->default(true),
                    ])
                    ->collapsible(),

                Forms\Components\Section::make('Hüquqi məlumat')
                    ->description('Saytın ən aşağısında göstərilir. Boş qalan sahə yazılmır. VÖEN-i özünüz yazın.')
                    ->schema([
                        Forms\Components\TextInput::make('legal_name')
                            ->label('Rəsmi ad')
                            ->placeholder('«Nefis» MMC')
                            ->maxLength(120),
                        Forms\Components\TextInput::make('legal_voen')
                            ->label('VÖEN')
                            ->placeholder('1234567891')
                            ->helperText('Vergi ödəyicisinin eyniləşdirmə nömrəsi — 10 rəqəm.')
                            ->maxLength(20),
                        Forms\Components\TextInput::make('legal_address')
                            ->label('Hüquqi ünvan')
                            ->placeholder('Bakı, ...')
                            ->maxLength(200)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->collapsible(),
                Forms\Components\Section::make('Çatdırılma vaxtı')
                    ->description('Müştəri sifariş verəndə tarix və vaxt seçir. Qutular əl ilə hazırlandığına görə ən tez tarix bu gündən neçə gün sonra olacağını siz deyirsiniz.')
                    ->schema([
                        Forms\Components\TextInput::make('delivery_lead_days')
                            ->label('Sifariş neçə gündən sonra hazır olur')
                            ->numeric()->minValue(0)->maxValue(30)->required()
                            ->suffix('gün')
                            ->helperText('Müştəri bundan tez tarix seçə bilmir; səbətdə bu barədə yazı görünür.'),
                        Forms\Components\TextInput::make('rush_fee')
                            ->label('Növbədənkənar hazırlamaq')
                            ->numeric()->minValue(0)->step(0.01)->suffix('₼')
                            ->helperText('Dizayn səhifəsində müştəriyə yazılır: sifariş neçə günə hazırlanır və tezləşdirmək üçün nə qədər əlavə ödəniş lazımdır. Təcili sifariş 1 gün ərzində hazırlanır: müştəri sabahkı günü seçə bilir. 0 yazsanız, bu təklif görünmür.'),
                        Forms\Components\Textarea::make('delivery_slots')
                            ->label('Vaxt aralıqları')
                            ->rows(3)
                            ->helperText('Hər sətirdə bir aralıq, məs. "10:00 — 14:00".'),
                        Forms\Components\TextInput::make('free_delivery_from')
                            ->label('Bu məbləğdən yuxarı çatdırılma bizdən')
                            ->numeric()->minValue(0)->step(0.01)->suffix('₼')
                            ->helperText('Məhsulların cəmi bu məbləğə çatanda çatdırılma pulsuz olur — səbətdə və '
                                . 'sifariş səhifəsində müştəriyə yazılır. 0 yazsanız, heç bir sifarişdə pulsuz olmur. '
                                . 'Bir sifarişdə çatdırılmanı əl ilə bağışlamaq isə ayrı şeydir, sifarişin öz '
                                . 'səhifəsindədir.'),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Şokolad plitkaları')
                    ->description('Marketlərdən yalnız qutuya sığan plitkalar götürülür.')
                    ->schema([
                        Forms\Components\TextInput::make('chocolate_min_g')
                            ->label('Ən az çəki')->numeric()->minValue(10)->maxValue(500)->required()->suffix('q'),
                        Forms\Components\TextInput::make('chocolate_max_g')
                            ->label('Ən çox çəki')->numeric()->minValue(10)->maxValue(500)->required()->suffix('q')
                            ->helperText('Dəyişdikdən sonra Şokoladlar səhifəsində "Yenilə" düyməsini basın.'),
                    ])
                    ->columns(2)
                    ->collapsible(),
                Forms\Components\Section::make('Müştəri bildirişləri')
                    ->description('Sifarişin statusu dəyişən kimi müştəriyə e-poçt gedir: nə baş verdiyi, çatdırılma günü və sifarişin linki. '
                        . 'WhatsApp isə əl ilə: sifariş siyahısında "WhatsApp-a yaz" düyməsi hazır mətnlə müştərinin söhbətini açır.')
                    ->schema([
                        Forms\Components\Toggle::make('notify_email')
                            ->label('Status dəyişəndə müştəriyə e-poçt göndər')
                            ->helperText('Yuxarıdakı "Test e-poçtu" düyməsi ilə yoxlaya bilərsiniz.'),
                        Forms\Components\Toggle::make('sale_toasts')
                            ->label('Saytda "kim nə sifariş etdi" bildirişi görünsün')
                            ->helperText('Sağ aşağı küncdə son sifarişlər növbə ilə göstərilir: ad və soyadın ilk hərfi, '
                                . 'neçə qutu və hansı dizayn. Səbət və ödəniş səhifələrində görünmür.'),
                    ]),
                Forms\Components\Section::make('Müştəriyə WhatsApp (Göndəriş)')
                    ->description('Müştəriyə WhatsApp mesajı özü gedir: sifarişin nömrəsi, statusu, çatdırılma günü, '
                        . 'məbləğ və link — məktubdakı eyni sözlər, sifarişin verildiyi dildə. Mesaj Göndəriş-də '
                        . '(gonderish.az) qoşulmuş nömrədən, fasilələrlə və limitlə gedir. Açarı Göndəriş kabinetində '
                        . '«API» bölməsində yaradın. Yuxarıdakı «Göndəriş: yoxla» açarı və nömrəni yoxlayır, '
                        . '«Göndəriş: sınaq mesajı» isə həqiqətən bir mesaj göndərir — şərtlər qəbul edilməyibsə '
                        . 'yalnız bu görünür.')
                    ->schema([
                        Forms\Components\TextInput::make('gonderish_key')
                            ->label('Göndəriş API açarı')
                            ->password()->revealable()->autocomplete(false)
                            ->placeholder('gnd_…')
                            ->helperText('Şifrələnmiş saxlanılır.')
                            ->maxLength(190)
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('gonderish_placed')
                            ->label('Sifariş veriləndə yaz')
                            ->helperText('«Sifarişiniz qeydə alındı» + ödəniş linki.'),
                        Forms\Components\Toggle::make('gonderish_paid')
                            ->label('Ödəniş təsdiqlənəndə yaz')
                            ->helperText('«Ödəniş təsdiqləndi, sifarişiniz hazırlanır».'),
                        Forms\Components\Toggle::make('gonderish_on_the_way')
                            ->label('Kuryer yola düşəndə yaz')
                            ->helperText('Sifarişin səhifəsindəki «Kuryer yoldadır» düyməsi ilə: kuryerin adı, '
                                . 'nömrəsi və qapıda ödəniləcək məbləğ.'),
                        Forms\Components\CheckboxList::make('gonderish_statuses')
                            ->label('Status dəyişəndə yaz')
                            ->options(Order::STATUSES)
                            ->helperText('Sifarişin statusu bu siyahıdakı birinə keçəndə müştəriyə mesaj gedir. '
                                . 'Hər status üçün bir dəfə — eyni statusa ikinci dəfə keçsə, təkrar getmir.')
                            ->columns(2)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->collapsible(),
                Forms\Components\Section::make('Özü gedən məktublar')
                    ->description('İki məktub, heç kim heç nə basmadan. Hər ikisi hər sifariş üçün yalnız bir dəfə gedir. '
                        . 'Bunların işləməsi üçün "Avtomatik işlər" (cron) qurulmalıdır — aşağıda yazılıb.')
                    ->schema([
                        Forms\Components\TextInput::make('payment_remind_after')
                            ->label('Ödəməyənə neçə saatdan sonra xatırladaq')
                            ->numeric()->minValue(0)->maxValue(72)->suffix('saat')
                            ->helperText('Sifariş verib ödəniş səhifəsindən çıxan müştəriyə bir məktub gedir: '
                                . 'sifarişin yerində olduğu, məbləğ və linki. 0 yazsanız, heç bir xatırlatma getmir. '
                                . 'Sifarişin özü ləğv olunan saatdan əvvəl olmalıdır (yuxarıda "Ödənişi gözləmə müddəti").'),
                        Forms\Components\Toggle::make('after_sale')
                            ->label('Çatdırılmadan sonra təşəkkür məktubu getsin')
                            ->helperText('Təşəkkür, rəy üçün dəvət və növbəti sifarişə kod — bir məktubda.')
                            ->live(),
                        Forms\Components\TextInput::make('after_sale_after')
                            ->label('Çatdırılmadan neçə saat sonra')
                            ->numeric()->minValue(0)->maxValue(168)->suffix('saat')
                            ->visible(fn (Forms\Get $get) => (bool) $get('after_sale'))
                            ->helperText('Bir gün yaxşı işləyir: axşam verilən qutu həmin axşam hədiyyə olunur, '
                                . 'məktub isə hədiyyədən əvvəl çatmamalıdır.'),
                        Forms\Components\TextInput::make('after_sale_percent')
                            ->label('Kod nə qədər endirim edir')
                            ->numeric()->minValue(0)->maxValue(100)->suffix('%')
                            ->visible(fn (Forms\Get $get) => (bool) $get('after_sale'))
                            ->helperText('Hər müştəriyə öz kodu yaranır: bir dəfəlik, yalnız onun üçün. '
                                . '0 yazsanız, məktub kodsuz gedir — rəy dəvəti yerində qalır.'),
                        Forms\Components\TextInput::make('after_sale_days')
                            ->label('Kod neçə gün işləyir')
                            ->numeric()->minValue(0)->maxValue(365)->suffix('gün')
                            ->visible(fn (Forms\Get $get) => (bool) $get('after_sale'))
                            ->helperText('0 yazsanız, kodun vaxtı bitmir.'),
                        Forms\Components\Toggle::make('morning_note')
                            ->label('Səhər Telegram-a günün xülasəsi gəlsin')
                            ->helperText('Bir mesaj: bu gün neçə çatdırılma var, nə qədəri gecikir, nə qədər pul '
                                . 'gözlənilir, oxunmamış rəy və mesaj var. Sifarişlərin getdiyi çata gəlir.')
                            ->live(),
                        Forms\Components\TextInput::make('morning_note_at')
                            ->label('Saat neçədə')
                            ->placeholder('09:00')
                            ->visible(fn (Forms\Get $get) => (bool) $get('morning_note'))
                            ->helperText('SS:DD şəklində, Bakı vaxtı ilə.')
                            ->rule('regex:/^([01][0-9]|2[0-3]):[0-5][0-9]$/'),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Telegram bildirişləri')
                    ->description('Sifariş gələn kimi Telegram-a mesaj gəlir. Bot sizindir: Telegram-da @BotFather-ə "/newbot" yazıb bot yaradın, verdiyi tokeni bura yapışdırın, sonra öz botunuza "/start" yazıb "Chat-ı tap" düyməsini basın.')
                    ->schema([
                        Forms\Components\TextInput::make('telegram_token')
                            ->label('Bot tokeni')
                            ->password()
                            ->revealable()
                            ->placeholder('123456789:AA...')
                            ->helperText('@BotFather verir. Saytda şifrələnmiş saxlanılır.')
                            ->maxLength(200),
                        Forms\Components\TextInput::make('telegram_courier_token')
                        ->label('Kuryer botunun tokeni (istəyə görə)')
                        ->password()->revealable()->autocomplete(false)
                        ->helperText('Kuryerlər üçün ayrıca bot: onlar yalnız çatdırılmaları görür. Boş qalsa, yuxarıdakı bot işlədilir.'),
                    Forms\Components\TextInput::make('telegram_courier_chat')
                        ->label('Kuryer qrupunun chat-ı')
                        ->helperText('Sifarişin statusu "Hazırdır" olanda kuryerə ad, telefon, tarix, saat, ünvan və xəritə linki gedir. '
                            . 'Botu qrupa əlavə edin, qrupda bir mesaj yazın, sonra yuxarıdakı "Telegram: kuryer chat-ı" düyməsini basın. Boş buraxsanız, heç nə göndərilmir.')
                        ->rule('regex:/^-?\d*$/'),
                    Forms\Components\TextInput::make('telegram_signup_token')
                        ->label('Qeydiyyat botunun tokeni (istəyə görə)')
                        ->password()->revealable()->autocomplete(false)
                        ->helperText('Yeni hesablar üçün ayrıca bot: kim qeydiyyatdan keçibsə, '
                            . 'adı, telefonu və e-poçtu bura gəlir — sifarişlərin arasında itmir. '
                            . 'Boş qalsa, yuxarıdakı bot işlədilir.'),
                    Forms\Components\TextInput::make('telegram_signup_chat')
                        ->label('Qeydiyyat chat-ı')
                        ->helperText('Boş buraxsanız, qeydiyyat haqqında heç nə göndərilmir. '
                            . 'Yuxarıdakı "Telegram: qeydiyyat chat-ı" düyməsi özü tapır.')
                        ->rule('regex:/^-?\d*$/'),
                    Forms\Components\TextInput::make('telegram_chat')
                            ->label('Chat ID')
                            ->placeholder('123456789')
                            ->helperText('Mesajların gedəcəyi söhbət. Aşağıdakı düymə özü tapır.')
                            ->maxLength(40),
                    Forms\Components\Toggle::make('mail_telegram')
                        ->label('Poçta gələn məktublar da Telegram-a düşsün')
                        ->helperText(new \Illuminate\Support\HtmlString(
                            'Məktub poçt qutusunda qalır — bu, əlavə bildirişdir. İşə düşməsi üçün cPanel-də bir dəfə '
                            . 'yönləndirmə qurmaq lazımdır: <b>Email → Forwarders → Add Forwarder</b>, ünvanı seçin, '
                            . '<b>Pipe to a Program</b> variantını işarələyin və bura yazın:<br>'
                            . '<code style="user-select:all">nefis-laravel/mailpipe</code><br>'
                            . 'Bu fayl hər deploy-da özü yazılır, sizin əlinizlə heç nə yükləmək lazım deyil.'
                        ))
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('mail_telegram_chat')
                        ->label('Məktublar üçün ayrıca chat (istəyə görə)')
                        ->helperText('Boş qalsa, məktublar sifarişlərlə eyni söhbətə gəlir.')
                        ->rule('regex:/^-?\d*$/'),
                    ])
                    ->columns(2)
                    ->collapsible(),
                Forms\Components\Section::make('Saytdakı söhbət')
                    ->description('Saytın küncündəki söhbət pəncərəsi. Müştəri ora yazır (ekran şəkli də göndərə bilir), mesaj sizin Telegram-a gəlir; '
                        . 'cavab vermək üçün həmin mesaja Telegram-da "reply" yazın, cavabınız müştərinin pəncərəsində görünür. '
                        . 'Ayrıca bot lazımdır: @BotFather-də "/newbot", tokeni bura yapışdırın, botu qrupa əlavə edin, qrupda bir mesaj yazın və yuxarıdakı "Söhbət: chat-ı tap" düyməsini basın.')
                    ->schema([
                        Forms\Components\Toggle::make('chat_enabled')
                            ->label('Söhbət pəncərəsi açıq olsun')
                            ->helperText('Söndürülsə, küncdə heç nə görünmür.')
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('chat_token')
                            ->label('Söhbət botunun tokeni')
                            ->password()->revealable()->autocomplete(false)
                            ->placeholder('123456789:AA...')
                            ->helperText('Şifrələnmiş saxlanılır.'),
                        Forms\Components\TextInput::make('chat_chat')
                            ->label('Mesajların gedəcəyi chat')
                            ->helperText('Qrup və ya öz chat-ınız. Yuxarıdakı düymə özü tapır.')
                            ->rule('regex:/^-?\d*$/'),
                    ])
                    ->columns(2)
                    ->collapsible(),
                Forms\Components\Section::make('Google ilə giriş')
                    ->description('Müştəri şifrə yazmadan, Google hesabı ilə qeydiyyatdan keçir və daxil olur. Düymə giriş, qeydiyyat və sifariş səhifələrində görünür.')
                    ->schema([
                        Forms\Components\TextInput::make('google_client_id')
                            ->label('Client ID')
                            ->placeholder('1234567890-abc….apps.googleusercontent.com')
                            ->helperText('Google Cloud → Google Auth Platform → Clients. Gizli açar (client secret) lazım deyil. Boş qalsa, düymə görünmür.')
                            ->regex('/^\s*\d+-[a-z0-9]+\.apps\.googleusercontent\.com\s*$/')
                            ->maxLength(200),
                    ])
                    ->collapsible(),
                Forms\Components\Section::make('Axtarış sistemləri (SEO)')
                    ->description('Google Search Console, Yandex Webmaster və Bing Webmaster-də saytı təsdiqləmək üçün. Oradan "HTML tag" üsulunu seçin və verilən kodu (və ya bütün <meta …> sətrini) buraya yapışdırın. Sayt xəritəsi: ' . url('/sitemap.xml'))
                    ->schema([
                        Forms\Components\TextInput::make('seo_google')->label('Google (google-site-verification)')->maxLength(300),
                        Forms\Components\TextInput::make('seo_yandex')->label('Yandex (yandex-verification)')->maxLength(300),
                        Forms\Components\TextInput::make('seo_bing')->label('Bing (msvalidate.01)')->maxLength(300),
                        Forms\Components\TextInput::make('seo_analytics')
                            ->label('Google Analytics (ölçmə ID-si)')
                            ->placeholder('G-XXXXXXXXXX')
                            ->helperText('Saytın ziyarətçilərini saymaq üçün. Analytics-dən "G-" ilə başlayan ID-ni (və ya bütün kodu) yapışdırın. Boş qalsa, sayğac işləmir.')
                            ->maxLength(500)
                            ->columnSpan(3),
                    ])
                    ->columns(3)
                    ->collapsible(),
                // Shares are given with the role now, one per staff member.
                Forms\Components\Section::make('Mənfəətin bölgüsü')
                    ->description('Payları "Balans" səhifəsindəki «Payları dəyiş» düyməsi ilə dəyişin (hər menecerin payı «İstifadəçilər» bölməsində də görünür). Menecer öz payını "Balansım" səhifəsində görür.')
                    ->schema([
                        Forms\Components\Placeholder::make('shares_now')
                            ->label('Hazırkı paylar')
                            ->content(function () {
                                $holders = User::shareholders();
                                if ($holders->isEmpty()) {
                                    return 'Hələ heç kimə pay verilməyib.';
                                }
                                $pct = fn (float $v) => rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.') . '%';

                                return $holders->map(fn (User $u) => $u->name . ' — ' . $pct($u->profit_percent))->implode(', ')
                                    . ' · cəmi ' . $pct((float) $holders->sum('profit_percent'));
                            }),
                    ]),
            ]);
    }

    /** The address ePoint reports payments to; the owner copies it into his cabinet. */
    /**
     * Who has come for the Apple Pay domain file, newest first.
     *
     * Apple will not show the wallet button until its own verifier has
     * fetched that file from this domain, and when verification fails the
     * first thing worth knowing is whether it ever arrived at all. The
     * hosting's access log says so too, but only behind a cPanel sign-in
     * and only for a month, so the route keeps its own short list.
     */
    public static function appleVisits(): string
    {
        $seen = array_filter((array) json_decode((string) Setting::get(Setting::APPLE_PAY_FETCHED), true), 'is_array');

        if ($seen === []) {
            return '<span style="color:#b45309; font-weight:600;">Fayl üçün hələ heç kim gəlməyib.</span>'
                . '<br>Fayl yerindədir: <code style="user-select:all;">'
                . e(url('/.well-known/apple-developer-merchantid-domain-association')) . '</code>'
                . '<br>Apple-ın robotu gələndə tarix burada görünəcək.';
        }

        $lines = [];

        foreach (array_slice($seen, 0, 8) as $visit) {
            $ua = (string) ($visit['ua'] ?? '');

            /* Apple's verifier names itself in its own user agent. Everything
               else that asks is a person or a crawler, and the two are worth
               telling apart before anyone reads this as proof. */
            $apple = $ua !== '' && preg_match('/apple/i', $ua) === 1;

            $lines[] = ($apple
                    ? '<span style="color:#16a34a; font-weight:600;">✓ Apple</span>'
                    : '<span style="color:#64748b;">başqası</span>')
                . ' — ' . e((string) ($visit['at'] ?? '?'))
                . ' · <span style="color:#64748b;">' . e((string) ($visit['ip'] ?? '?')) . '</span>'
                . ($ua === '' ? '' : '<br><span style="color:#94a3b8; font-size:11px;">' . e($ua) . '</span>');
        }

        return 'Fayl üçün son gələnlər (yeni əvvəldə):<br>' . implode('<br>', $lines);
    }

    public static function resultUrl(): string
    {
        return route('epoint.result');
    }

    /** The one address Meta is given, for both the handshake and the messages. */
    public static function hookUrl(): string
    {
        return route('whatsapp.hook');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        Setting::put(Setting::PAYMENT_LIMIT, (int) $data['payment_limit']);
        Setting::put(Setting::PAYMENT_WINDOW_HOURS, (int) $data['payment_window_hours']);
        Setting::put(Setting::PAYMENT_NOTE, $data['payment_note'] ?? '');
        Setting::put(Setting::WHATSAPP_ENABLED, ! empty($data['whatsapp_enabled']));
        Setting::put(Setting::WHATSAPP_PHONE_ID, trim((string) ($data['whatsapp_phone_id'] ?? '')));
        Setting::put(Setting::WHATSAPP_NUMBER, trim((string) ($data['whatsapp_number'] ?? '')));
        \App\Support\WhatsApp::saveToken($data['whatsapp_token'] ?? '');
        \App\Support\WhatsApp::saveVerifyWord($data['whatsapp_verify'] ?? '');
        \App\Support\WhatsApp::saveAppSecret($data['whatsapp_app_secret'] ?? '');
        Gonderish::saveKey($data['gonderish_key'] ?? '');
        Setting::put(Setting::GONDERISH_PLACED, ! empty($data['gonderish_placed']));
        Setting::put(Setting::GONDERISH_PAID, ! empty($data['gonderish_paid']));
        Setting::put(Setting::GONDERISH_ON_THE_WAY, ! empty($data['gonderish_on_the_way']));
        Gonderish::saveStatuses($data['gonderish_statuses'] ?? []);
        Setting::put(Setting::EPOINT_PUBLIC_KEY, trim((string) ($data['epoint_public_key'] ?? '')));
        Epoint::savePrivateKey($data['epoint_private_key'] ?? '');
        \App\Support\MapImage::saveKey($data['geoapify_key'] ?? '');
        Setting::put(Setting::EPOINT_ENABLED, ! empty($data['epoint_enabled']));
        Setting::put(Setting::EPOINT_WALLET, ! empty($data['epoint_wallet']));
        Setting::put(Setting::MAINTENANCE, (bool) $data['maintenance']);
        Setting::put(Setting::MAINTENANCE_MESSAGE, $data['maintenance_message']);
        Setting::put(Setting::SEO_GOOGLE, Seo::cleanCode($data['seo_google'] ?? ''));
        Setting::put(Setting::SEO_YANDEX, Seo::cleanCode($data['seo_yandex'] ?? ''));
        Setting::put(Setting::SEO_BING, Seo::cleanCode($data['seo_bing'] ?? ''));
        Setting::put(Setting::SEO_ANALYTICS, Seo::measurementId($data['seo_analytics'] ?? ''));
        Setting::put(Setting::GOOGLE_CLIENT_ID, \App\Support\GoogleSignIn::cleanId($data['google_client_id'] ?? ''));
        Setting::put(Setting::COOKIE_NOTICE, ! empty($data[Setting::COOKIE_NOTICE]));
        Setting::put(Setting::CONTACT_PHONE, Contact::clean($data['contact_phone'] ?? ''));
        Setting::put(Setting::CONTACT_PHONE_2, Contact::clean($data['contact_phone_2'] ?? ''));
        Setting::put(Setting::CONTACT_HOURS, trim((string) ($data['contact_hours'] ?? '')));
        Setting::put(Setting::LEGAL_NAME, trim((string) ($data['legal_name'] ?? '')));
        // Only the digits: a number typed with spaces or "VÖEN:" in front of
        // it should still print the same way.
        Setting::put(Setting::LEGAL_VOEN, preg_replace('/\D+/', '', (string) ($data['legal_voen'] ?? '')));
        Setting::put(Setting::LEGAL_ADDRESS, trim((string) ($data['legal_address'] ?? '')));
        Setting::put(Setting::DELIVERY_LEAD_DAYS, max(0, (int) ($data['delivery_lead_days'] ?? 2)));
        Setting::put(Setting::DELIVERY_SLOTS, trim((string) ($data['delivery_slots'] ?? '')));
        Setting::put(Setting::RUSH_FEE, max(0, round((float) ($data['rush_fee'] ?? 0), 2)));
        Setting::put(Setting::FREE_DELIVERY_FROM, max(0, round((float) ($data['free_delivery_from'] ?? 0), 2)));
        Setting::put(Setting::CHOCOLATE_MIN_G, max(1, (int) ($data['chocolate_min_g'] ?? 90)));
        Setting::put(Setting::CHOCOLATE_MAX_G, max((int) ($data['chocolate_min_g'] ?? 90), (int) ($data['chocolate_max_g'] ?? 105)));
        Setting::put(Setting::NOTIFY_EMAIL, ! empty($data['notify_email']));
        Setting::put(Setting::PAYMENT_REMIND_AFTER, max(0, (int) ($data['payment_remind_after'] ?? 0)));
        Setting::put(Setting::MORNING_NOTE, ! empty($data['morning_note']));
        Setting::put(Setting::MORNING_NOTE_AT, preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) ($data['morning_note_at'] ?? ''))
            ? $data['morning_note_at'] : '09:00');
        /* Switching the letter off hides its three fields, so they are not
           in what the form sends — and a `?? 0` then wrote nothing over the
           terms he had set. They are kept as they were, and are waiting when
           he turns the letter back on. */
        Setting::put(Setting::AFTER_SALE, ! empty($data['after_sale']));
        Setting::put(Setting::AFTER_SALE_AFTER,
            max(0, (int) ($data['after_sale_after'] ?? Setting::get(Setting::AFTER_SALE_AFTER))));
        Setting::put(Setting::AFTER_SALE_PERCENT,
            max(0, min(100, round((float) ($data['after_sale_percent'] ?? Setting::get(Setting::AFTER_SALE_PERCENT)), 2))));
        Setting::put(Setting::AFTER_SALE_DAYS,
            max(0, (int) ($data['after_sale_days'] ?? Setting::get(Setting::AFTER_SALE_DAYS))));
        Setting::put(Setting::SALE_TOASTS, ! empty($data['sale_toasts']));
        Telegram::saveToken($data['telegram_token'] ?? '');
        Setting::put(Setting::TELEGRAM_CHAT, preg_replace('/[^0-9-]/', '', (string) ($data['telegram_chat'] ?? '')));
        Telegram::saveCourierToken($data['telegram_courier_token'] ?? '');
        Setting::put(Setting::TELEGRAM_COURIER_CHAT, preg_replace('/[^0-9-]/', '', (string) ($data['telegram_courier_chat'] ?? '')));
        Telegram::saveSignupToken($data['telegram_signup_token'] ?? '');
        Setting::put(Setting::TELEGRAM_SIGNUP_CHAT, preg_replace('/[^0-9-]/', '', (string) ($data['telegram_signup_chat'] ?? '')));
        Setting::put(Setting::MAIL_TELEGRAM, ! empty($data['mail_telegram']));
        Setting::put(Setting::MAIL_TELEGRAM_CHAT, preg_replace('/[^0-9-]/', '', (string) ($data['mail_telegram_chat'] ?? '')));
        ChatBot::saveToken($data['chat_token'] ?? '');
        Setting::put(Setting::CHAT_CHAT, preg_replace('/[^0-9-]/', '', (string) ($data['chat_chat'] ?? '')));
        Setting::put(Setting::CHAT_ENABLED, ! empty($data['chat_enabled']));
        // Telegram only sends the shop's answers once it has been asked to.
        if (ChatBot::enabled()) {
            ChatBot::watch();
        }

        Notification::make()->success()
            ->title($data['maintenance'] ? 'Saxlanıldı — sayt müştərilər üçün bağlıdır' : 'Saxlanıldı')
            ->send();
    }
}
