<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\TextSlot;
use App\Models\Wrapping;
use App\Support\Contact;
use App\Support\Locale;
use App\Support\Media;
use App\Support\Price;
use App\Support\QuickOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** The short order page the shop sends in WhatsApp. See App\Support\QuickOrder. */
class QuickOrderController extends Controller
{
    public function show(ProductController $designs): View
    {
        $open = QuickOrder::settings()['enabled'];

        $boxes = ! $open ? collect() : QuickOrder::boxes()->map(function (Product $box) use ($designs) {
            $seen = [];

            return [
                'id' => $box->id,
                'name' => $box->tr('name'),
                'image' => Media::url($box->catalogImageSmall() ?: $box->catalogImage()),
                'price' => QuickOrder::price($box),
                'chocolate' => QuickOrder::chocolateFor($box)?->name,
                'view' => $designs->flatView($box),
                'photos' => $box->photoSlots->values()
                    ->map(fn ($slot) => $slot->label ? __($slot->tr('label')) : __('Şəkil'))->all(),
                'texts' => $box->textSlots->values()->map(function ($slot) use (&$seen) {
                    // The same words asked for twice in a design are asked once.
                    $repeat = $slot->link_key && in_array($slot->link_key, $seen, true);
                    if ($slot->link_key) {
                        $seen[] = $slot->link_key;
                    }

                    return [
                        'ask' => ! $slot->isGiven() && ! $repeat,
                        'given' => $slot->isGiven(),
                        'link' => $slot->link_key ?: null,
                        'label' => $slot->label ? __($slot->tr('label')) : __('Mətn'),
                        'example' => (string) $slot->default_value,
                        'max' => $slot->limit(),
                        'time' => $slot->isTime(),
                        'long' => ! $slot->isTime() && ($slot->max_lines > 1 || str_contains((string) $slot->default_value, "\n")),
                    ];
                })->all(),
            ];
        });

        $wraps = $open ? Wrapping::shown()->get()->map->toCustomer()->values() : collect();

        return view('quick.show', compact('boxes', 'wraps'));
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless(QuickOrder::settings()['enabled'], 404);

        /* A phone that lost the answer sends the same order again; it is
           handed the order it already has. */
        $request->validate(['key' => ['required', 'string', 'size:32', 'alpha_num'], 'product_id' => ['required', 'integer']]);
        $seen = 'quick-order:'.$request->input('key');
        if ($id = Cache::get($seen)) {
            return $this->answer(Order::findOrFail($id));
        }

        $box = Product::with(['photoSlots', 'textSlots'])->findOrFail($request->integer('product_id'));
        abort_unless(QuickOrder::fits($box), 404);

        $request->merge(['texts' => array_map(
            fn ($t) => is_string($t) ? trim(str_replace("\r\n", "\n", $t)) : $t,
            (array) $request->input('texts', [])
        )]);

        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'surname' => ['required', 'string', 'min:2', 'max:60'],
            'phone' => ['required', 'string', 'max:30', function ($attribute, $value, $fail) {
                if (Contact::az($value) === null) {
                    $fail(__('Nömrəni düzgün yazın, məs. 050 123 45 67.'));
                }
            }],
            'note' => ['nullable', 'string', 'max:500'],
            'wrapping_id' => ['nullable', 'integer', Rule::exists('wrappings', 'id')->where('is_active', true)],
            'total' => ['required', 'numeric'],
        ];
        $names = ['name' => __('Ad'), 'surname' => __('Soyad'), 'phone' => __('Telefon')];

        foreach ($box->photoSlots->values() as $i => $slot) {
            $rules["photos.$i"] = ['required', 'image', 'max:'.CartController::PHOTO_MAX_KB];
            $rules["frames.$i"] = ['nullable', 'string', 'max:300', 'json'];
            $names["photos.$i"] = $slot->label ? __($slot->tr('label')) : __('Şəkil');
        }
        foreach ($box->textSlots->values() as $i => $slot) {
            if ($slot->isGiven()) {
                continue;
            }
            $rules["texts.$i"] = [filled($slot->default_value) || $slot->isTime() ? 'required' : 'nullable',
                'string', $slot->isTime() ? 'regex:'.TextSlot::TIME_PATTERN : 'max:'.$slot->limit()];
            $names["texts.$i"] = $slot->label ? __($slot->tr('label')) : __('Mətn');
        }

        $data = $request->validate($rules, [
            'required' => __(':attribute boş ola bilməz.'),
            'min' => __(':attribute çox qısadır.'),
            'max' => __(':attribute :max simvoldan uzun ola bilməz.'),
            'regex' => __(':attribute dəq:san şəklində olmalıdır, məs. 03:45.'),
            'photos.*.required' => __(':attribute üçün şəkil yükləyin.'),
            'photos.*.image' => __(':attribute şəkil olmalıdır (JPG, PNG və s.).'),
            'photos.*.max' => __(':attribute 8 MB-dan böyük ola bilməz.'),
            'wrapping_id.exists' => __('Seçdiyiniz qablaşdırma artıq yoxdur, başqasını seçin.'),
        ], $names);

        $wrap = empty($data['wrapping_id']) ? null : Wrapping::findOrFail($data['wrapping_id']);

        // The figure he agreed to is the figure he is asked for in the chat.
        $total = QuickOrder::price($box) + (float) $wrap?->price;
        if (abs($total - (float) $data['total']) > 0.01) {
            throw ValidationException::withMessages(['total' => __('Qiymət yeniləndi: indi :price. Səhifəni yeniləyib yenidən yoxlayın.', ['price' => Price::format($total)])]);
        }

        $texts = $photos = $frames = [];
        foreach ($box->textSlots->values() as $i => $slot) {
            $texts[] = $slot->isGiven() ? (string) $slot->default_value : (string) ($data['texts'][$i] ?? '');
        }
        foreach ($box->photoSlots->values() as $i => $slot) {
            $photos[] = $request->file("photos.$i")->store('cart-photos', 'public');
            $frames[] = OrderItem::frameOrNull(json_decode((string) $request->input("frames.$i"), true));
        }

        $order = QuickOrder::place($box, $wrap, [
            'name' => trim($data['name']).' '.trim($data['surname']),
            'phone' => $data['phone'],
            'note' => $data['note'] ?? null,
            'texts' => $texts, 'photos' => $photos, 'frames' => $frames,
        ]);
        Cache::put($seen, $order->id, now()->addDay());

        return $this->answer($order);
    }

    /** Opened by its signed address alone, and shows nothing of the customer's own. */
    public function done(Order $order): View
    {
        abort_unless($order->source === Order::FROM_WHATSAPP_LINK, 404);
        $order->load('items');
        $line = $order->items->first();

        $text = __('Salam! Saytda sifariş etdim: №:id, :box, :price. Ödəniş və çatdırılma barədə yazıram.', [
            'id' => $order->id, 'box' => $line?->product_name, 'price' => Price::format($order->total())]);

        return view('quick.done', [
            'order' => $order,
            'line' => $line,
            'whatsapp' => Contact::has() ? Contact::whatsapp().'?text='.rawurlencode($text) : null,
        ]);
    }

    private function answer(Order $order): JsonResponse
    {
        return response()->json(['to' => URL::signedRoute(Locale::route('quick.done'), ['order' => $order->id])]);
    }
}
