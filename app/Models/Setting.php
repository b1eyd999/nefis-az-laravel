<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * A handful of site-wide values the owner sets in the admin, such as the
 * markup on chocolate. Read through a cache, since every page with a price
 * needs them.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    public const CHOCOLATE_MARKUP = 'chocolate_markup';

    public const CHOCOLATE_FROM_SALE = 'chocolate_price_from_sale';

    /** Which languages the site offers; the others are still being written. */
    public const SITE_LANGUAGES = 'site_languages';

    public const MAINTENANCE = 'maintenance';
    /** The corner notice that says what other people have just ordered. */
    public const SALE_TOASTS = 'sale_toasts';

    /* Paying by card through ePoint. The private key signs every request and
       every answer, so it is a secret: it lives here, never in the repository. */
    public const EPOINT_ENABLED = 'epoint_enabled';

    /**
     * Google Pay / Apple Pay through epoint's widget.
     *
     * Its own switch, and off until the gateway has turned the widget on for
     * this merchant: an account without it is answered with a redirect to
     * epoint's own home page, which inside the window is a blank sheet — and
     * a customer who meets that has not paid and does not know why.
     */
    public const EPOINT_WALLET = 'epoint_wallet';
    public const EPOINT_PUBLIC_KEY = 'epoint_public_key';

    /**
     * When a verifier last came for the Apple Pay domain file, and who it said it was.
     *
     * Whether Apple ever fetched the file is the whole question when the
     * verification fails, and the only record of it was the hosting's raw
     * access log: behind a cPanel sign-in, kept for a month, and unreadable
     * from here the moment that sign-in ends. The route writes its own line
     * instead. A JSON list, newest first.
     */
    public const APPLE_PAY_FETCHED = 'apple_pay_fetched';

    /**
     * The designs the owner wants at the front of the home page, in his order.
     *
     * The catalogue opens straight under the banner, and what leads it used
     * to be settled by `sort_order` alone — set by dragging rows in a table
     * of fifty-odd designs, where moving one from the bottom to the top is
     * not a thing anyone does twice. This is a short list of ids instead:
     * everything in it comes first, in this order, and the rest keep the
     * order they had.
     */
    public const HOME_FIRST = 'home_first';
    public const EPOINT_PRIVATE_KEY = 'epoint_private_key';

    /**
     * WhatsApp inside the admin, through Meta's own Cloud API.
     *
     * The number used here is given over to the API and stops working in the
     * ordinary WhatsApp application — which is why the shop keeps two, one
     * for the panel and one for the telephone in the owner's hand.
     *
     * The token and the two secrets are the shop's own: kept encrypted here,
     * never in the repository, and never sent to a browser.
     */
    public const WHATSAPP_ENABLED = 'whatsapp_enabled';

    /** Meta's id for the number, not the number itself. */
    public const WHATSAPP_PHONE_ID = 'whatsapp_phone_id';

    /** The number as a customer would dial it, for the panel to show. */
    public const WHATSAPP_NUMBER = 'whatsapp_number';

    /** A permanent system-user token. Encrypted. */
    public const WHATSAPP_TOKEN = 'whatsapp_token';

    /** The word Meta echoes back when it first calls the hook. Encrypted. */
    public const WHATSAPP_VERIFY = 'whatsapp_verify';

    /** The app secret every notice is signed with. Encrypted. */
    public const WHATSAPP_APP_SECRET = 'whatsapp_app_secret';

    public const MAINTENANCE_MESSAGE = 'maintenance_message';

    /**
     * The customer's WhatsApp through Göndəriş (gonderish.az): the API key
     * (encrypted) and the moments a message goes out on its own — the order
     * written down, the money in, the courier gone, and whichever status
     * changes the owner ticked.
     */
    public const GONDERISH_KEY = 'gonderish_key';

    public const GONDERISH_PLACED = 'gonderish_placed';

    public const GONDERISH_PAID = 'gonderish_paid';

    public const GONDERISH_ON_THE_WAY = 'gonderish_on_the_way';

    /** Order statuses to announce, comma-joined; empty means none. */
    public const GONDERISH_STATUSES = 'gonderish_statuses';

    /**
     * The key that fetches the streets for a map box. Kept encrypted, like the
     * other keys here: it is the shop's own and never reaches the browser.
     */
    public const GEOAPIFY_KEY = 'geoapify_key';

    /** When the scheduler last ran. Written by the scheduler itself, once a minute. */
    public const SCHEDULE_SEEN = 'schedule_seen';

    /** JSON list of {name, percent}: how the net profit is shared out. */
    public const PROFIT_SHARES = 'profit_shares';

    /** JSON list of brand names shown first, in orange, in the customer's bar picker. */
    public const TOP_BRANDS = 'chocolate_top_brands';

    /** The short order page sent in WhatsApp: open or not, its three boxes, its bar. */
    public const QUICK_ORDER = 'quick_order';

    /** The whole corporate page — its words, lists, colours and pictures — as one JSON blob. */
    public const CORPORATE = 'corporate_page';

    /** Whether the shop offers companies their own boxes at all. */
    public const CORPORATE_ENABLED = 'corporate_enabled';

    /** How many orders one payment account takes before the next one is offered. */
    public const PAYMENT_LIMIT = 'payment_limit';

    /** The span those orders are counted over, in hours. */
    public const PAYMENT_WINDOW_HOURS = 'payment_window_hours';

    /** What the customer is told on the payment page. */
    public const PAYMENT_NOTE = 'payment_note';

    /** The home page's slides: whether they turn by themselves, and how often (seconds). */
    public const HERO_AUTOPLAY = 'hero_autoplay';

    public const HERO_INTERVAL = 'hero_interval';

    /** Polaroid letters: on sale or not, their price, and how many characters they take. */
    public const LETTER_ENABLED = 'letter_enabled';

    public const LETTER_PRICE = 'letter_price';

    public const LETTER_MAX = 'letter_max';

    /** JSON: the letter page's wording and the Polaroid's look (see App\Support\Letter::PAGE_DEFAULTS). */
    public const LETTER_PAGE = 'letter_page';

    /** JSON: which lines the "Məhsullar" menu shows, their badges and their order. */
    public const MENU = 'menu_items';

    /** JSON: the wording of the xonça page (see App\Support\Xonca::DEFAULTS). */
    public const XONCA = 'xonca_page';

    /** JSON: the mini box page's wording and its banner (see App\Support\MiniBox::DEFAULTS). */
    public const MINI_BOX = 'mini_box_page';

    /** JSON: the live photo page's wording (see App\Support\LivePage::DEFAULTS). */
    public const LIVE_PAGE = 'live_page';

    /**
     * JSON: the three pages that answer a visitor before he buys — how it
     * works, the questions, and how to reach a person (see App\Support\Info).
     */
    public const INFO_PAGES = 'info_pages';

    /** Live photos (AR) sold to customers: on sale or not, and the price. */
    public const AR_ENABLED = 'ar_enabled';

    public const AR_PRICE = 'ar_price';

    /** The biggest video a customer may send, in MB (the hosting has its own ceiling). */
    public const AR_VIDEO_MB = 'ar_video_mb';

    /**
     * The owner's Yandex Disk, where customers' videos are put: an OAuth token
     * (kept encrypted — see App\Support\YandexDisk::token()) and the folder.
     */
    public const YANDEX_TOKEN = 'yandex_token';

    public const YANDEX_FOLDER = 'yandex_folder';

    /* Cloudflare R2, where customers' live-photo videos are kept now. The
       owner pastes these in «Canlı şəkillər»; the secret is encrypted. */
    public const R2_ACCOUNT = 'r2_account';

    public const R2_BUCKET = 'r2_bucket';

    public const R2_KEY = 'r2_key';

    public const R2_SECRET = 'r2_secret';

    /** Where the world reads the bucket: the r2.dev address or his domain. */
    public const R2_PUBLIC = 'r2_public';

    /** Ownership codes from Google Search Console, Yandex Webmaster and Bing Webmaster Tools. */
    public const SEO_GOOGLE = 'seo_google_verification';

    public const SEO_YANDEX = 'seo_yandex_verification';

    public const SEO_BING = 'seo_bing_verification';

    /**
     * The owner's Telegram bot: its token (kept encrypted — see
     * App\Support\Telegram::token()) and the chat new orders are sent to.
     */
    public const TELEGRAM_TOKEN = 'telegram_token';

    public const TELEGRAM_CHAT = 'telegram_chat';

    /**
     * The couriers' own bot and the group it writes to: an order that is ready
     * is written there, not to the owner. The token is kept encrypted.
     */
    public const TELEGRAM_COURIER_TOKEN = 'telegram_courier_token';

    public const TELEGRAM_COURIER_CHAT = 'telegram_courier_chat';

    /**
     * A bot of its own for new accounts, so the owner hears a customer arrive
     * without that message landing among the orders. The token is encrypted.
     */
    public const TELEGRAM_SIGNUP_TOKEN = 'telegram_signup_token';

    public const TELEGRAM_SIGNUP_CHAT = 'telegram_signup_chat';

    /** The secret in the address Telegram calls when a courier taps a message. */
    public const TELEGRAM_HOOK_SECRET = 'telegram_hook_secret';

    /** A letter at the shop's mailbox, read out in Telegram as well. */
    public const MAIL_TELEGRAM = 'mail_telegram';

    /** Which chat hears about it; blank means the one the orders go to. */
    public const MAIL_TELEGRAM_CHAT = 'mail_telegram_chat';

    /** The weight of bar the boxes take — the owner widens or narrows it. */
    public const CHOCOLATE_MIN_G = 'chocolate_min_grams';

    public const CHOCOLATE_MAX_G = 'chocolate_max_grams';

    /**
     * When a box can be delivered: how many days the shop needs before an
     * order is ready, and the parts of the day it hands orders over in.
     */
    public const DELIVERY_LEAD_DAYS = 'delivery_lead_days';

    public const DELIVERY_SLOTS = 'delivery_slots';

    /** What a customer pays to have his order made before the others; 0 hides the offer. */
    public const RUSH_FEE = 'rush_fee';

    /** How customers reach the shop: the phone (WhatsApp too) and when it is answered. */
    public const CONTACT_PHONE = 'contact_phone';

    /**
     * A second number, shown beside the first.
     *
     * The shop's own line and the owner's old one are both answered, and
     * both are on WhatsApp. Only CONTACT_PHONE is the main one though: the
     * WhatsApp button and the telephone Google reads point at that, because
     * a search result and a single button can each carry one number.
     */
    public const CONTACT_PHONE_2 = 'contact_phone_2';

    public const CONTACT_HOURS = 'contact_hours';

    /**
     * Who the shop is on paper: the registered name, the taxpayer number and
     * the legal address. Printed at the foot of every page when filled in —
     * a bank, a payment gateway and an ordinary customer all look for it.
     */
    public const LEGAL_NAME = 'legal_name';

    public const LEGAL_VOEN = 'legal_voen';

    public const LEGAL_ADDRESS = 'legal_address';

    /** Google Analytics measurement id (G-XXXXXXX); empty means no counter on the site. */
    public const SEO_ANALYTICS = 'seo_google_analytics';

    /** The «Sign in with Google» client ID; empty means no button. Not a secret. */
    public const GOOGLE_CLIENT_ID = 'google_client_id';

    /**
     * The strip at the foot of the page asking whether Google Analytics may
     * run. Only shown when there is actually something to decide — see
     * App\Support\CookieNotice.
     */
    public const COOKIE_NOTICE = 'cookie_notice';

    /** The chat on the site: its own bot, where it writes, and whether it is open. */
    public const CHAT_ENABLED = 'chat_enabled';

    public const CHAT_TOKEN = 'chat_token';

    public const CHAT_CHAT = 'chat_chat';

    public const CHAT_HOOK = 'chat_hook_secret';

    /** Whether a customer is written to by e-mail when his order moves on. */
    public const NOTIFY_EMAIL = 'notify_customer_email';

    /**
     * How many hours after an order is written the shop reminds somebody who
     * never paid. 0 switches the reminder off.
     *
     * One letter per order, ever — a reminder sent every hour is a reason to
     * block the sender.
     */
    public const PAYMENT_REMIND_AFTER = 'payment_remind_after';

    /**
     * The letter that follows a handover: thank you, how was it, and a code
     * off the next box.
     *
     * Switched on or off; how long after the handover it goes; what the code
     * takes off and how long it lasts. A percent of 0 sends the letter
     * without a code — still worth sending for the review it asks for.
     */
    public const AFTER_SALE = 'after_sale';

    public const AFTER_SALE_AFTER = 'after_sale_after';

    public const AFTER_SALE_PERCENT = 'after_sale_percent';

    public const AFTER_SALE_DAYS = 'after_sale_days';

    /**
     * A copy of the database each night, and how many copies to keep.
     *
     * Everything the shop knows sits in one database on a shared host, and
     * there was no copy of it anywhere.
     */
    public const BACKUP = 'backup';

    public const BACKUP_KEEP = 'backup_keep';

    /**
     * The one message that tells the owner the day without being asked: what
     * goes out today, what is already late, what is owed, what is waiting.
     * Sent to the same Telegram chat as the orders.
     */
    public const MORNING_NOTE = 'morning_note';

    public const MORNING_NOTE_AT = 'morning_note_at';

    /**
     * The basket from which the shop carries the delivery itself, in manats.
     *
     * Empty or 0 and nothing is given away — the owner can still waive the
     * delivery on one order by hand, which is a different thing: that is his
     * decision after the fact, this is a promise the checkout makes before.
     */
    public const FREE_DELIVERY_FROM = 'free_delivery_from';

    /** What each setting is until the owner changes it. */
    /**
     * The moment the books start from. Set when the owner zeroes the
     * accounts; everything earlier stays in the database but is not counted
     * on the Balance page any more.
     */
    public const BOOKS_FROM = 'books_from';

    /**
     * Samira, the assistant on the owner's own computer, reading the shop.
     *
     * Only the SHA-256 of her key is kept — the key itself is shown to the
     * owner once, on the «Samira» page, and exists after that only on his
     * computer. Blank means she is switched off and every call is refused.
     * See App\Support\SamiraKey.
     */
    public const SAMIRA_KEY_HASH = 'samira_key_hash';

    /** When the current key was made, as a unix time. */
    public const SAMIRA_KEY_MADE = 'samira_key_made';

    /** When she last read the shop with it (unix time), and from where. */
    public const SAMIRA_SEEN = 'samira_seen';

    public const SAMIRA_SEEN_IP = 'samira_seen_ip';

    public const DEFAULTS = [
        self::COOKIE_NOTICE => '1',
        self::AR_ENABLED => '1',
        self::AR_PRICE => '5',
        self::AR_VIDEO_MB => '18',
        self::YANDEX_FOLDER => 'Nefis canlı şəkillər',
        self::R2_ACCOUNT => '',
        self::R2_BUCKET => '',
        self::R2_KEY => '',
        self::R2_SECRET => '',
        self::R2_PUBLIC => '',
        self::LETTER_ENABLED => '1',
        self::CORPORATE_ENABLED => '1',
        self::LETTER_PRICE => '3',
        self::LETTER_MAX => '180',
        self::HERO_AUTOPLAY => '1',
        self::HERO_INTERVAL => '6',
        self::TOP_BRANDS => '["Milka","Alpen Gold"]',
        self::PAYMENT_LIMIT => '5',
        self::PAYMENT_WINDOW_HOURS => '24',
        self::PAYMENT_NOTE => 'Köçürmədən sonra çeki (qəbzi) buraya yükləyin. Ödənişi 1 saat ərzində yoxlayıb sifarişinizi təsdiqləyirik.',
        self::CHOCOLATE_MARKUP => '30',
        self::CHOCOLATE_FROM_SALE => '0',
        self::CONTACT_HOURS => 'Hər gün 10:00–20:00',
        self::CHOCOLATE_MIN_G => '90',
        self::CHOCOLATE_MAX_G => '105',
        self::DELIVERY_LEAD_DAYS => '2',
        self::RUSH_FEE => '3',
        self::DELIVERY_SLOTS => "10:00–14:00
14:00–18:00
18:00–21:00",
        self::NOTIFY_EMAIL => '1',
        self::FREE_DELIVERY_FROM => '0',
        self::PAYMENT_REMIND_AFTER => '3',
        self::MORNING_NOTE => '1',
        self::BACKUP => '1',
        self::BACKUP_KEEP => '14',
        self::MORNING_NOTE_AT => '09:00',
        self::AFTER_SALE => '1',
        self::AFTER_SALE_AFTER => '24',
        self::AFTER_SALE_PERCENT => '10',
        self::AFTER_SALE_DAYS => '30',
        self::CHAT_ENABLED => '0',
        self::SITE_LANGUAGES => 'az',
        self::MAINTENANCE => '0',
        self::SALE_TOASTS => '1',
        self::MAIL_TELEGRAM => '0',
        self::MAIL_TELEGRAM_CHAT => '',
        self::EPOINT_ENABLED => '0',
        self::EPOINT_WALLET => '0',
        self::APPLE_PAY_FETCHED => '[]',
        self::HOME_FIRST => '[]',
        self::GEOAPIFY_KEY => '',
        self::WHATSAPP_ENABLED => '0',
        self::WHATSAPP_PHONE_ID => '',
        self::WHATSAPP_NUMBER => '',
        self::WHATSAPP_TOKEN => '',
        self::WHATSAPP_VERIFY => '',
        self::WHATSAPP_APP_SECRET => '',
        self::EPOINT_PUBLIC_KEY => '',
        self::EPOINT_PRIVATE_KEY => '',
        self::MAINTENANCE_MESSAGE => 'Saytda texniki işlər aparılır. Tezliklə qayıdacağıq!',
        self::PROFIT_SHARES => '[{"name":"Sahibkar","percent":33.34},{"name":"Menecer 1","percent":33.33},{"name":"Menecer 2","percent":33.33}]',
        // Off until the owner makes a key on the «Samira» page.
        self::SAMIRA_KEY_HASH => '',
        self::SAMIRA_KEY_MADE => '',
        self::SAMIRA_SEEN => '',
        self::SAMIRA_SEEN_IP => '',
    ];

    /** @return array<int, array{name: string, percent: float}> */
    public static function profitShares(): array
    {
        return array_values(array_filter((array) json_decode((string) static::get(self::PROFIT_SHARES), true), fn ($s) => is_array($s) && isset($s['name'])));
    }

    /** @return array<int, string> */
    public static function topBrands(): array
    {
        return array_values(array_filter((array) json_decode((string) static::get(self::TOP_BRANDS), true), 'is_string'));
    }

    /**
     * The home page's front row, as design ids in the owner's order.
     *
     * @return array<int, int>
     */
    public static function homeFirst(): array
    {
        $saved = json_decode((string) static::get(self::HOME_FIRST), true);

        /* A list, or nothing. An object read as «the values are the ids»
           turns `{"a":1}` into design number one, which is a real design
           and would quietly take the front of the shop. */
        if (! is_array($saved) || ! array_is_list($saved)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map('intval', $saved),
            fn (int $id) => $id > 0,
        )));
    }

    public static function get(string $key): ?string
    {
        return Cache::rememberForever('setting:' . $key, fn () => static::find($key)?->value ?? (self::DEFAULTS[$key] ?? null));
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value]);
        Cache::forget('setting:' . $key);
    }
}
