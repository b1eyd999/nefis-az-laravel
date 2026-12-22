<?php

use App\Http\Controllers\BoxEditorController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CourierController;
use App\Http\Controllers\CoverController;
use App\Http\Controllers\CoverPrintController;
use App\Http\Controllers\DesktopController;
use App\Http\Controllers\EpointController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\GiftPageController;
use App\Http\Controllers\LivePhotoController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\OrderFileController;
use App\Http\Controllers\OrderKeyController;
use App\Http\Controllers\Phone\LiveController as PhoneLive;
use App\Http\Controllers\Phone\MoneyController as PhoneMoney;
use App\Http\Controllers\Phone\OrderController as PhoneOrders;
use App\Http\Controllers\Phone\StockController as PhoneStock;
use App\Http\Controllers\Phone\TaskController as PhoneTasks;
use App\Http\Controllers\PlaceMapController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PlacePrintController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\SceneEditorController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StarMapController;
use App\Http\Controllers\TelegramController;
use App\Http\Controllers\WhatsAppHookController;
use App\Models\Setting;
use App\Support\Locale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

// ---------------------------------------------------------------------------
// The same in every language: files, feeds and the pages a QR code opens.
// ---------------------------------------------------------------------------

/* None of these four is a page a visitor is on, and all four are asked for
   by the browser itself. Without 'data' Laravel writes them down as the page
   to come back to — and the manifest is asked for on EVERY page, so a wrong
   password dropped the customer onto {"id":"nefis.az",…} instead of the
   login form. See App\Http\Middleware\AnswerIsNotAPage. */

// Artwork lives on Yandex Disk, not on this hosting; this only redirects.
Route::get('/i/{path}', [MediaController::class, 'show'])
    ->where('path', '[A-Za-z0-9][A-Za-z0-9._/-]*')
    ->middleware('data')
    ->name('media');

/* What a phone reads to decide the shop is an application: its name, its
   icon, the window it opens in. One per language, because all three of those
   are different in each. */
Route::get('/manifest-{lang}.webmanifest', [PwaController::class, 'manifest'])
    ->where('lang', '[a-z]{2}')->middleware('data')->name('manifest');

/* What tells Android that the app az.nefis.app speaks for this domain. Without
   it the app opens the shop with Chrome's address bar across the top, which is
   what a Trusted Web Activity exists to avoid.

   It is a route and not a file under public/ because the deploy copies the web
   root with `cp -R public/*`, and that glob passes over anything whose name
   starts with a dot.

   Certificate fingerprints are public by design — they are what a phone checks
   the installed app against, so there is nothing here to keep out of git. The
   first is the key the bundle is signed with before upload; Play App Signing
   re-signs the app with a key of Google's own, whose fingerprint Play Console
   shows under «App integrity» after the first upload and which has to be added
   here too, or the bar comes back for everyone who installs from the store. */
Route::get('/.well-known/assetlinks.json', fn () => response()->json([[
    'relation' => ['delegate_permission/common.handle_all_urls'],
    'target' => [
        'namespace' => 'android_app',
        'package_name' => 'az.nefis.app',
        'sha256_cert_fingerprints' => [
            // Upload key (android/android.keystore, alias "nefis")
            'F9:E7:89:3B:28:EF:15:FF:69:51:76:DB:93:AD:A3:D6:CA:3C:62:9E:92:18:5F:BE:5C:F9:65:18:A0:7E:38:B1',
        ],
    ],
]], 200, [], JSON_UNESCAPED_SLASHES)->header('Cache-Control', 'public, max-age=3600'))->name('assetlinks');

/*
 * The other half of the same question, asked by Apple instead of Google.
 *
 * Apple Pay does not appear until Apple has fetched this file from the
 * domain the merchant was registered under and recognised what it finds.
 * The content is a package Apple itself issued and signed; it names this
 * domain and the team the merchant sits in, and there is nothing in it to
 * keep out of a public repository.
 *
 * Served from a route rather than from public/, because the deploy leaves
 * no other way: `cp -R public/*` does not copy a name that begins with a
 * dot — which is why .htaccess needs a line of its own — and public/ is
 * then deleted from the application directory outright. resources/ is
 * mirrored as it stands, so that is where the file lives.
 *
 * Both spellings answer. Apple's documentation asks for the name without
 * an extension; the address registered for this merchant carries .txt, and
 * a verifier that asks for the other one must not be told there is nothing
 * there.
 */
$appleMerchantDomain = function (Request $request) {
    $file = resource_path('well-known/apple-developer-merchantid-domain-association.txt');

    abort_unless(is_file($file), 404);

    /* The visit is written down, because «did Apple ever come» has already
       been the question twice and the raw access log is the only other
       answer — behind a cPanel sign-in and kept for a month. Throttled to
       one line a minute: the address is public, and a write per request
       would turn a curl loop into database traffic. */
    if (Cache::add('apple-pay-fetch-note', 1, now()->addMinute())) {
        $seen = array_filter((array) json_decode((string) Setting::get(Setting::APPLE_PAY_FETCHED), true), 'is_array');

        array_unshift($seen, [
            'at' => now()->format('Y-m-d H:i'),
            'ip' => (string) $request->ip(),
            'ua' => mb_substr((string) $request->userAgent(), 0, 180),
        ]);

        Setting::put(Setting::APPLE_PAY_FETCHED, json_encode(
            array_slice(array_values($seen), 0, 12),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        ));
    }

    /* Sent as its own bytes rather than through response()->file(), which
       adds an ETag and would answer a second ask with a 304. What Apple
       makes of a 304 here is written down nowhere, and the file is six
       kilobytes. */
    return response(file_get_contents($file), 200, [
        'Content-Type' => 'text/plain; charset=utf-8',
        /* `private`, not `public`: this answer leaves through the web
           group, which stamps the session cookie onto it on the way out,
           and a response that both carries a cookie and invites shared
           caches to keep it is how one visitor's session ends up handed
           to the next. Nothing sits in front of this site today, but the
           header should not be the thing standing in the way. */
        'Cache-Control' => 'private, max-age=300',
    ]);
};

Route::get('/.well-known/apple-developer-merchantid-domain-association', $appleMerchantDomain)
    ->name('apple-pay-domain');
Route::get('/.well-known/apple-developer-merchantid-domain-association.txt', $appleMerchantDomain)
    ->name('apple-pay-domain.txt');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->middleware('data')->name('sitemap');
// The designs as a product feed, for Google Merchant Center's free listings.
Route::get('/feed.xml', [FeedController::class, 'index'])->middleware('data')->name('feed');

// A live photo's own page: the address is printed on the box, so it never moves.
// Azerbaijani unless the order it belongs to was placed in another language
// (the controller looks); never whatever the server's own locale happens to be.
Route::get('/canli/{code}', [LivePhotoController::class, 'show'])->where('code', '[a-z0-9]{4,16}')->middleware('locale')->name('live.show');
Route::get('/canli/{code}/video', [LivePhotoController::class, 'video'])->where('code', '[a-z0-9]{4,16}')->name('live.video');
Route::post('/canli-hazirla/{livePhoto}', [LivePhotoController::class, 'storeMind'])->middleware('auth')->name('live.mind');

/* ePoint, paying by card. The result address is the one the gateway itself
   calls, server to server: no session, no language prefix, and the signature
   inside is what makes it trustworthy. The other two are where the bank sends
   the customer back, and they decide nothing. */
/* The link in a letter that opens the page it is about.
   Everything a customer must DO after his order lives behind `auth`, and
   since the checkout started making the account for him he has a password he
   was never told — so the reminder letter's own button opened a sign-in form.
   The signature is checked before anything else runs; see App\Support\OrderKey.
   Registered once, outside the language groups, because it only redirects —
   and to a page in the order's own language. */
Route::get('/acar/{order}/{door}', [OrderKeyController::class, 'open'])
    ->whereNumber('order')
    ->where('door', 'pay|review|extra')
    ->middleware(['signed', 'throttle:20,1'])
    ->name('orders.key');

Route::post('/epoint/result', [EpointController::class, 'result'])->name('epoint.result');
/* Where the bank drops the customer afterwards. These were behind `auth`,
   and the round trip through 3-D Secure can take him into a different
   browser from the Instagram webview he started in — so a man who had just
   paid was shown a sign-in form for an account whose password he was never
   given. We build these two addresses ourselves when the payment starts, so
   we sign them: the signature proves the shop sent him, and nothing has to
   be guessed or remembered. They still decide nothing — only the signed
   callback confirms a payment. */
Route::get('/epoint/ugurlu/{order}', [EpointController::class, 'done'])
    ->whereNumber('order')->middleware('signed')->name('epoint.done');
Route::get('/epoint/xeta/{order}', [EpointController::class, 'failed'])
    ->whereNumber('order')->middleware('signed')->name('epoint.failed');

// A courier taps "I'll take it" in the group and Telegram calls this address.
Route::post('/telegram/kuryer/{secret}', [TelegramController::class, 'courier'])
    ->where('secret', '[a-f0-9]{32}')
    ->name('telegram.courier');

// The chat window on the site: the visitor writes here, the shop answers from
// Telegram and Telegram calls the last of these three.
Route::middleware(['throttle:30,1', 'data'])->prefix('sohbet')->name('chat.')->group(function () {
    Route::post('/yaz', [ChatController::class, 'send'])->name('send');
    Route::get('/oxu', [ChatController::class, 'poll'])->name('poll');
});
Route::post('/telegram/sohbet/{secret}', [ChatController::class, 'hook'])
    ->where('secret', '[A-Za-z0-9]{32}')
    ->name('telegram.chat');

/* WhatsApp. Meta calls the first of these once, when the hook is set up, and
   expects a word it was given beforehand echoed back; afterwards it posts
   every message to the second, signed with the app secret. Neither carries a
   session: the signature is what says the notice is Meta's. */
Route::get('/whatsapp/hook', [WhatsAppHookController::class, 'verify'])->name('whatsapp.verify');
Route::post('/whatsapp/hook', [WhatsAppHookController::class, 'receive'])
    ->middleware('throttle:300,1')
    ->name('whatsapp.hook');

// Address lookups for the checkout map (OpenStreetMap), asked through the site.
Route::middleware(['throttle:40,1', 'data'])->prefix('xerite')->name('map.')->group(function () {
    Route::get('/unvan', [MapController::class, 'reverse'])->name('reverse');
    Route::get('/axtar', [MapController::class, 'search'])->name('search');
});

// The streets behind a map box, and the search that finds a place. Separate
// from the `map.` routes above: those are the checkout's delivery map and are
// bounded to Baku, while a box may hold any corner of the world.
Route::middleware(['throttle:60,1', 'data'])->prefix('lokasiya')->name('place.')->group(function () {
    Route::get('/sekil', [PlaceMapController::class, 'image'])->name('image');
    Route::get('/axtar', [PlaceMapController::class, 'search'])->name('search');
    Route::get('/kafel/{style}/{z}/{x}/{y}', [PlaceMapController::class, 'tile'])
        ->where(['style' => '[a-z]+', 'z' => '[0-9]{1,2}', 'x' => '[0-9]+', 'y' => '[0-9]+'])
        ->name('tile');
});

// ---------------------------------------------------------------------------
// The customer's site, once per language.
// ---------------------------------------------------------------------------

/** Gift pages are read in search results, so their addresses are words. */
$giftPaths = ['az' => 'hediyye', 'ru' => 'podarki', 'en' => 'gifts'];

/** And the blog, which is spelt «bloq» in Azerbaijani. */
$blogPaths = ['az' => 'bloq', 'ru' => 'blog', 'en' => 'blog'];

foreach (Locale::all() as $locale) {
    Route::prefix($locale === Locale::DEFAULT ? '' : $locale)
        ->name($locale === Locale::DEFAULT ? '' : $locale.'.')
        ->middleware('locale:'.$locale)
        ->group(function () use ($locale, $giftPaths, $blogPaths) {
            require base_path('routes/public.php');

            Route::get('/'.$giftPaths[$locale], [GiftPageController::class, 'index'])->name('gifts.index');
            Route::get('/'.$giftPaths[$locale].'/{giftPage:slug}', [GiftPageController::class, 'show'])->name('gifts.show');

            Route::get('/'.$blogPaths[$locale], [PostController::class, 'index'])->name('blog.index');
            Route::get('/'.$blogPaths[$locale].'/{post:slug}', [PostController::class, 'show'])->name('blog.show');
        });
}

// The Russian gift pages were found at /podarki before the language moved into
// the address; search engines are sent on to where they live now.
Route::permanentRedirect('/podarki', '/ru/podarki');
Route::get('/podarki/{slug}', fn (string $slug) => redirect('/ru/podarki/'.$slug, 301))
    ->where('slug', '[A-Za-z0-9-]+');

// ---------------------------------------------------------------------------
// The owner's own tools, in Azerbaijani only.
// ---------------------------------------------------------------------------

/*
 * The shop in a pocket. Its own small pages rather than the desktop panel
 * squeezed into a phone: the owner runs the day from here — what is due, whose
 * order it is, where the money stands, what the stock is down to. Azerbaijani
 * only and outside the language prefixes, because it is not a page for
 * customers; 'locale' with no argument keeps it Azerbaijani whatever the app
 * default says.
 */
// One order line's star map, drawn at printing size for the workshop.
Route::get('/admin-ulduz/{item}', [StarMapController::class, 'show'])
    ->middleware(['auth', 'staff'])->name('star.print');

// And one order line's location map, the same way.
Route::get('/admin-lokasiya/{item}', [PlacePrintController::class, 'show'])
    ->middleware(['auth', 'staff'])->name('place.print');

// One order line's finished box cover — the design with the customer's photos
// and captions on it — drawn at full size for the workshop to download.
Route::get('/admin-qapaq/{item}', [CoverPrintController::class, 'show'])
    ->middleware(['auth', 'staff'])->name('cover.print');

// A customer's own picture off an order line, handed over as a download
// rather than shown — the workshop prints these, it does not look at them.
Route::get('/admin-fayl/{item}/{which}', [OrderFileController::class, 'show'])
    ->where('which', 'mektub|[0-9]{1,2}')
    ->middleware(['auth', 'staff'])->name('order.file');

/* What the desktop app asks every minute: is there anything new? It carries
   the owner's own session, so it needs no key of its own — one more long-lived
   key on a laptop is one more thing to lose. */
Route::get('/admin-masaustu', [DesktopController::class, 'state'])
    ->middleware(['auth', 'staff'])->name('desktop.state');

Route::middleware(['auth', 'locale', 'staff'])->prefix('admin-phone')->name('phone.')->group(function () {
    Route::get('/', [PhoneOrders::class, 'index'])->name('orders.index');
    Route::get('/sifarish/{order}', [PhoneOrders::class, 'show'])->whereNumber('order')->name('orders.show');

    // The work board and the notes: everyone who works here keeps them.
    Route::get('/isler', [PhoneTasks::class, 'index'])->name('tasks.index');
    Route::post('/isler', [PhoneTasks::class, 'store'])->name('tasks.store');
    Route::patch('/isler/{task}', [PhoneTasks::class, 'update'])->whereNumber('task')->name('tasks.update');
    Route::delete('/isler/{task}', [PhoneTasks::class, 'destroy'])->whereNumber('task')->name('tasks.destroy');
    Route::post('/sifarish/{order}/status', [PhoneOrders::class, 'status'])->whereNumber('order')->name('orders.status');
    Route::post('/sifarish/{order}/odenis-tesdiq', [PhoneOrders::class, 'confirmPayment'])
        ->whereNumber('order')->name('orders.pay');
    // Whose delivery it is, and the line the customer waits for.
    Route::post('/sifarish/{order}/kuryer', [PhoneOrders::class, 'courier'])
        ->whereNumber('order')->name('orders.courier');
    Route::post('/sifarish/{order}/yolda', [PhoneOrders::class, 'way'])
        ->whereNumber('order')->name('orders.way');

    // The books, the shelves and the customers' videos are the owner's alone.
    Route::middleware('owner')->group(function () {
        Route::get('/kassa', [PhoneMoney::class, 'index'])->name('money.index');
        Route::post('/kassa/xerc', [PhoneMoney::class, 'storeExpense'])->name('money.expense');
        Route::post('/kassa/magaza', [PhoneMoney::class, 'toggleShop'])->name('money.shop');

        Route::get('/anbar', [PhoneStock::class, 'index'])->name('stock.index');
        Route::post('/anbar/{material}/alis', [PhoneStock::class, 'purchase'])->whereNumber('material')->name('stock.purchase');
        Route::post('/anbar/{material}/sayim', [PhoneStock::class, 'adjust'])->whereNumber('material')->name('stock.adjust');

        Route::get('/canli', [PhoneLive::class, 'index'])->name('live.index');
        Route::post('/canli/kocur', [PhoneLive::class, 'push'])->name('live.push');
    });
});

/*
 * The courier's own screen. Not the panel and not the phone admin: he is not
 * staff, and that is the line both of those draw. Azerbaijani, outside the
 * language prefixes, and every page checks the order it shows is his.
 */
Route::middleware(['auth', 'locale', 'courier'])->prefix('kuryer')->name('courier.')->group(function () {
    Route::get('/', [CourierController::class, 'index'])->name('index');
    Route::get('/sifarish/{order}', [CourierController::class, 'show'])->whereNumber('order')->name('show');
    Route::post('/sifarish/{order}/yolda', [CourierController::class, 'onTheWay'])->whereNumber('order')->name('way');
    Route::post('/sifarish/{order}/tehvil', [CourierController::class, 'delivered'])->whereNumber('order')->name('delivered');
    Route::post('/paylas', [CourierController::class, 'share'])->name('share');
    /* His phone's own readings. Throttled by the account rather than the
       address — several couriers behind one mobile network share an address —
       and marked as data, so a page never comes back to it. */
    Route::post('/yer', [CourierController::class, 'position'])
        ->middleware(['throttle:60,1', 'data'])->name('position');
});

// Where the couriers are, for the owner's map in the panel.
Route::get('/admin-kuryerler/yerler', [CourierController::class, 'live'])
    ->middleware(['auth', 'staff', 'data'])->name('couriers.live');

Route::middleware('auth')->group(function () {
    // The admin's box editor: artwork layers, photo areas and captions.
    Route::prefix('qutu-redaktoru/{product:slug}')->name('box.')->group(function () {
        Route::get('/', [BoxEditorController::class, 'edit'])->name('edit');
        Route::post('/', [BoxEditorController::class, 'save'])->name('save');
        Route::post('/asset', [BoxEditorController::class, 'uploadAsset'])->name('asset');
        Route::post('/kitabxana/{asset}', [BoxEditorController::class, 'useLibrary'])->whereNumber('asset')->name('library');
        Route::post('/kopyala', [BoxEditorController::class, 'copyAsset'])->name('copy');
        Route::get('/sablonlar', [BoxEditorController::class, 'templates'])->name('templates');
        Route::post('/sablon', [BoxEditorController::class, 'keepTemplate'])->name('template.keep');
        Route::post('/sablon/isle', [BoxEditorController::class, 'useTemplate'])->name('template.use');
        Route::delete('/sablon/{template}', [BoxEditorController::class, 'forgetTemplate'])->whereNumber('template')->name('template.forget');
        Route::post('/visual', [BoxEditorController::class, 'uploadVisual'])->name('visual');
        Route::post('/font', [BoxEditorController::class, 'uploadFont'])->name('font');
    });

    // Catalogue covers, drawn in the admin's browser and uploaded.
    Route::get('/qapaq-yarat', [CoverController::class, 'page'])->name('cover.page');
    Route::post('/qapaq/{product}', [CoverController::class, 'store'])->whereNumber('product')->name('cover.store');

    // The admin's scene editor: the mockups customers see their box in.
    Route::prefix('sehne-redaktoru')->name('scene.')->group(function () {
        Route::post('/kitabxana', [SceneEditorController::class, 'uploadAsset'])->name('asset');
        Route::delete('/kitabxana/{asset}', [SceneEditorController::class, 'destroyAsset'])->name('asset.destroy');
        Route::get('/{scene}', [SceneEditorController::class, 'edit'])->whereNumber('scene')->name('edit');
        Route::post('/{scene}', [SceneEditorController::class, 'save'])->whereNumber('scene')->name('save');
    });
});
