<?php

namespace App\Support;

use App\Models\Expense;
use App\Models\Material;
use App\Models\Order;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\Withdrawal;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The shop's books.
 *
 * Every order takes its materials out of stock as it is placed (what each
 * box needs × how many boxes), at what they cost then; a cancelled order
 * puts them back, and one brought back from cancelled takes them again.
 * Profit is what orders bring in, less what their boxes and chocolate cost
 * and the other expenses — shared out between the owner and the managers.
 * Buying stock is cash going out, not a loss: it only turns into cost as
 * boxes are made from it.
 */
class Accounting
{
    /** The line the profit nobody has been given is shown under. */
    public const BUSINESS = 'Biznesin inkişafı';

    /**
     * The day the books start counting from, if the owner has drawn a line.
     *
     * Nothing is deleted by it: the orders, the expenses and the withdrawals
     * all stay where they are, and the page simply begins after that moment
     * — the way a new ledger begins on a new page.
     */
    public static function booksFrom(): ?\Carbon\CarbonInterface
    {
        $when = Setting::get(Setting::BOOKS_FROM);

        return filled($when) ? \Illuminate\Support\Carbon::parse($when) : null;
    }

    /**
     * How much of each material one order takes, and what that is counted in.
     *
     * A material is spent on every box, on every box somebody asked to have
     * wrapped, or — a ribbon — only on the boxes whose wrap names it. Both
     * `consume()` and `resync()` ask this one question, so an order placed and
     * an order edited can never disagree about what it should hold.
     *
     * @param  Collection<int, Material>  $materials
     * @return array<int, array{units: float, times: int, what: string}>
     */
    public static function needs(Order $order, Collection $materials): array
    {
        $items = $order->items()->get(['product_id', 'quantity', 'wrapping_id', 'wrapping_name', 'ribbon_material_id']);

        // A box is a line with a box on it. A letter or a live photo ordered
        // on its own is not, and takes no paper, ink or glue.
        $boxes = (int) $items->whereNotNull('product_id')->sum('quantity');

        /* A wrap, on the other hand, is a wrap wherever it sits — including a
           line the owner adds by hand with nothing but «Qablaşdırma: Bordo»
           on it. The name is the test rather than the id, because deleting a
           wrap sets every old line's `wrapping_id` to null while the name it
           was sold under stays; the customer paid for it either way. */
        $wrapped = (int) $items
            ->filter(fn ($i) => $i->wrapping_id !== null || filled($i->wrapping_name))
            ->sum('quantity');

        // Which roll each line was tied with, as written down when it was
        // ordered. Nothing here asks the wraps table what it says today.
        $ribbons = [];
        foreach ($items as $item) {
            if ($item->ribbon_material_id) {
                $ribbons[$item->ribbon_material_id] = ($ribbons[$item->ribbon_material_id] ?? 0) + (int) $item->quantity;
            }
        }

        $need = [];
        foreach ($materials as $m) {
            $times = match (true) {
                // Switched off, or spent in no quantity: it takes nothing,
                // whatever it is spent on.
                ! $m->is_active || $m->per_box <= 0 => 0,
                $m->spent_on === Material::WRAP => $wrapped,
                $m->spent_on === Material::RIBBON => $ribbons[$m->id] ?? 0,
                default => $boxes,
            };

            $need[$m->id] = [
                'units' => round($m->per_box * $times, 3),
                'times' => $times,
                'what' => $m->covers(),
            ];
        }

        return $need;
    }

    /** Takes an order's materials out of stock and records what they cost. */
    public static function consume(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $materials = Material::used()->lockForUpdate()->get();
            $need = self::needs($order, $materials);
            $total = 0.0;

            foreach ($materials as $m) {
                ['units' => $qty, 'times' => $times, 'what' => $what] = $need[$m->id];
                if ($qty <= 0) {
                    continue;
                }
                $unit = $m->unitCost();
                StockMovement::create([
                    'material_id' => $m->id, 'order_id' => $order->id, 'type' => StockMovement::USAGE,
                    'quantity' => -$qty, 'unit_cost' => round($unit, 4), 'amount' => round($qty * $unit, 2),
                    'note' => "Sifariş #{$order->id}: {$times} {$what}",
                ]);
                $m->decrement('stock', $qty);
                $total += $qty * $unit;
            }
            $order->forceFill(['materials_cost' => round($total, 2)])->saveQuietly();
        });
    }

    /**
     * Brings an order's materials in line with what it now holds.
     *
     * `consume()` is for a brand new order: it counts every box and writes a
     * fresh set of movements. Call it a second time and it takes the same
     * boxes out of stock again. This one compares what the order should have
     * taken with what it has already taken and moves only the difference —
     * out when a box is added, back when one is removed — so it may be called
     * as often as the order is edited, and after an edit that changed nothing
     * it does nothing at all.
     *
     * An order that is off the books has already given everything back, and
     * is left alone: bringing it back from cancelled is `consume()`'s job.
     */
    public static function resync(Order $order): void
    {
        if (in_array($order->status, Order::OFF_THE_BOOKS, true)) {
            return;
        }

        DB::transaction(function () use ($order) {
            $moves = StockMovement::where('order_id', $order->id)
                ->whereIn('type', [StockMovement::USAGE, StockMovement::RETURN])
                ->get()
                ->groupBy('material_id');

            $materials = Material::used()->lockForUpdate()->get();
            $need = self::needs($order, $materials);

            foreach ($materials as $m) {
                ['units' => $want, 'times' => $times, 'what' => $what] = $need[$m->id];
                $mine = $moves->get($m->id) ?? collect();
                $out = round(-(float) $mine->sum('quantity'), 3);     // what this order holds now
                $delta = round($want - $out, 3);
                if (abs($delta) < 0.0005) {
                    continue;
                }

                // Taking more is valued at today's cost; giving back is valued
                // at the price it went out at, so the two cancel exactly.
                $unit = $delta > 0
                    ? $m->unitCost()
                    : ($mine->firstWhere('type', StockMovement::USAGE)?->unit_cost ?? $m->unitCost());

                // Usage is written negative and a return positive, as the rest
                // of the ledger does — and -$delta is already both.
                StockMovement::create([
                    'material_id' => $m->id,
                    'order_id' => $order->id,
                    'type' => $delta > 0 ? StockMovement::USAGE : StockMovement::RETURN,
                    'quantity' => -$delta,
                    'unit_cost' => round($unit, 4),
                    'amount' => round(abs($delta) * $unit, 2),
                    'note' => "Sifariş #{$order->id} dəyişdi: {$times} {$what}",
                ]);
                $m->decrement('stock', $delta);
            }

            // What the order cost in materials, read back from its own
            // movements: for each material, what is still out, at the price it
            // went out at. Rounded once at the end, as `consume()` rounds, so
            // an order edited and edited back comes to the same figure it had
            // when it was placed rather than drifting by a kopek a time.
            $total = 0.0;
            foreach (StockMovement::where('order_id', $order->id)
                ->whereIn('type', [StockMovement::USAGE, StockMovement::RETURN])
                ->get()->groupBy('material_id') as $mine) {
                $out = -(float) $mine->sum('quantity');
                $total += $out * (float) ($mine->firstWhere('type', StockMovement::USAGE)?->unit_cost ?? 0);
            }

            $order->forceFill(['materials_cost' => round(max(0, $total), 2)])->saveQuietly();
        });
    }

    /** Puts a cancelled order's materials back into stock. */
    public static function restore(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $taken = StockMovement::where('order_id', $order->id)
                ->whereIn('type', [StockMovement::USAGE, StockMovement::RETURN])
                ->get()
                ->groupBy('material_id');
            foreach ($taken as $materialId => $moves) {
                $out = -$moves->sum('quantity');   // what is still out for this order
                if ($out <= 0) {
                    continue;
                }
                $usage = $moves->firstWhere('type', StockMovement::USAGE);
                StockMovement::create([
                    'material_id' => $materialId, 'order_id' => $order->id, 'type' => StockMovement::RETURN,
                    'quantity' => $out, 'unit_cost' => $usage?->unit_cost ?? 0, 'amount' => round($out * ($usage?->unit_cost ?? 0), 2),
                    'note' => "Sifariş #{$order->id} ləğv edildi",
                ]);
                Material::whereKey($materialId)->increment('stock', $out);
            }
        });
    }

    /**
     * Buys stock: packs × pack size go in, the pack price is remembered. The
     * next pack is not always the size of the last one, so a new size may be
     * given and is remembered with the price.
     */
    public static function purchase(Material $m, float $packs, float $packPrice, ?string $note = null, ?float $packSize = null): StockMovement
    {
        return DB::transaction(function () use ($m, $packs, $packPrice, $note, $packSize) {
            if ($packSize !== null && $packSize > 0) {
                $m->pack_size = $packSize;
            }
            $qty = round($packs * $m->pack_size, 3);
            // Buying is also saying what is there: the warehouse stops calling
            // this one «sayılmayıb» from here on.
            $m->forceFill(['pack_price' => $packPrice, 'counted_at' => now()])->save();
            $m->increment('stock', $qty);

            return StockMovement::create([
                'material_id' => $m->id, 'type' => StockMovement::PURCHASE, 'quantity' => $qty,
                'unit_cost' => round($m->unitCost(), 4), 'amount' => round($packs * $packPrice, 2),
                'note' => $note ?: rtrim(rtrim(number_format($packs, 2, '.', ''), '0'), '.') . ' paçka',
                'user_id' => auth()->id(),
            ]);
        });
    }

    /**
     * Puts right a purchase that was written down wrong: how much came in and
     * what was paid for all of it. Everything that followed from the mistake
     * follows the correction too — the stock, the price a unit is counted at,
     * and the cost of the orders made at the wrong price since.
     */
    public static function correctPurchase(StockMovement $move, float $packs, float $packSize, float $total, ?string $note = null): void
    {
        if ($move->type !== StockMovement::PURCHASE || $packs <= 0 || $packSize <= 0) {
            throw new \InvalidArgumentException('Only a purchase can be corrected, and only to something bought.');
        }

        DB::transaction(function () use ($move, $packs, $packSize, $total, $note) {
            $m = Material::whereKey($move->material_id)->lockForUpdate()->firstOrFail();
            $move = StockMovement::whereKey($move->id)->lockForUpdate()->firstOrFail();

            $qty = round($packs * $packSize, 3);
            $was = (float) $move->unit_cost;
            $unit = round($total / $qty, 4);
            $diff = round($qty - $move->quantity, 3);

            $later = fn () => StockMovement::where('material_id', $m->id)->where('id', '>', $move->id);
            $count = $later()->where('type', StockMovement::ADJUST)->orderBy('id')->first();
            $next = $later()->where('type', StockMovement::PURCHASE)->min('id');

            $move->update(['quantity' => $qty, 'unit_cost' => $unit, 'amount' => round($total, 2), 'note' => $note ?: $move->note]);

            if ($count) {
                // The shelf was counted since, and the count is the truth:
                // the stock stands, only the gap it closed was another one.
                $gap = round($count->quantity - $diff, 3);
                $count->update(['quantity' => $gap, 'amount' => round($gap * $count->unit_cost, 2)]);
            } else {
                $m->increment('stock', $diff);
            }

            // A later purchase has set its own price, and that one stands.
            if (! $next) {
                $m->forceFill(['pack_size' => $packSize, 'pack_price' => round($total / $packs, 2)])->save();
            }

            $orders = $later()->where('type', StockMovement::USAGE)
                ->when($next, fn ($q) => $q->where('id', '<', $next))
                ->whereBetween('unit_cost', [$was - 0.00005, $was + 0.00005])
                ->pluck('order_id')->filter()->unique();

            foreach ($orders as $orderId) {
                $change = 0.0;
                $lines = $later()->where('order_id', $orderId)
                    ->whereBetween('unit_cost', [$was - 0.00005, $was + 0.00005])->get();
                foreach ($lines as $line) {
                    $change += -$line->quantity * ($unit - $was);
                    $line->update(['unit_cost' => $unit, 'amount' => round(abs($line->quantity) * $unit, 2)]);
                }

                $order = Order::find($orderId);
                $order?->forceFill(['materials_cost' => round(max(0, (float) $order->materials_cost + $change), 2)])->saveQuietly();
            }
        });
    }

    /**
     * Sets the stock to what was actually counted.
     *
     * The hour is written down whatever the count says — an empty shelf
     * counted is still counted, and from then on the warehouse is entitled to
     * call it «bitib». Only the figure itself is left alone when it matches:
     * a movement of nothing would be a line in the ledger saying nothing.
     */
    public static function adjust(Material $m, float $counted, ?string $note = null): ?StockMovement
    {
        $diff = round($counted - $m->stock, 3);

        if ($diff == 0.0) {
            $m->forceFill(['counted_at' => now()])->save();

            return null;
        }

        return DB::transaction(function () use ($m, $counted, $diff, $note) {
            $m->forceFill(['stock' => $counted, 'counted_at' => now()])->save();

            return StockMovement::create([
                'material_id' => $m->id, 'type' => StockMovement::ADJUST, 'quantity' => $diff,
                'unit_cost' => round($m->unitCost(), 4), 'amount' => round($diff * $m->unitCost(), 2),
                'note' => $note ?: 'Sayım', 'user_id' => auth()->id(),
            ]);
        });
    }

    /**
     * The books for a period (null = all time): what came in, what it cost,
     * the net profit and everyone's share of it.
     */
    public static function report(?CarbonInterface $from = null, ?CarbonInterface $to = null): array
    {
        // Paid, or at least taken on by hand. An order still waiting for its
        // money is a promise, not income — and with the card the only way to
        // pay, a payment page closed half-way is an everyday thing. Counting
        // those inflated the takings, the profit and every share of it.
        // Everything before the line the owner drew is another chapter.
        $start = self::booksFrom();
        if ($start && (! $from || $start->greaterThan($from))) {
            $from = $start;
        }

        $orders = Order::with('items', 'adjustments')
            ->whereNotIn('status', array_merge(Order::OFF_THE_BOOKS, ['awaiting_payment', 'payment_check']))
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
            ->latest()
            ->get();

        $rows = $orders->map(function (Order $o) {
            // What was actually charged for the goods. A promo code came off
            // them before the customer paid, so it never was income; and money
            // still owed either way over a later change has not moved yet — a
            // promise is no more income here than it is anywhere else.
            /* Through discountOff(), like everybody else. Straight off the
               frozen column, an order that shrank after a code was used
               booked negative takings: itemsTotal 20 against a discount of
               40 is −20 of revenue for a month, for an order whose own page
               correctly reads 0. */
            $goods = $o->itemsTotal() - $o->discountOff() - $o->outstanding() + $o->owedBack();
            $delivery = $o->deliveryCharged();
            $chocolate = (float) $o->items->sum(fn ($i) => (float) ($i->chocolate_cost ?? 0) * $i->quantity);
            $materials = (float) ($o->materials_cost ?? 0);
            // The rush fee is charged and settled by the bank like everything
            // else; the books used to leave it out, three manat at a time.
            $rush = (float) ($o->rush_fee ?? 0);
            $revenue = $goods + $delivery + $rush;

            return [
                'order' => $o, 'boxes' => (int) $o->items->whereNotNull('product_id')->sum('quantity'),
                'revenue' => $revenue, 'goods' => $goods, 'delivery' => $delivery, 'rush' => $rush,
                'chocolate' => $chocolate, 'materials' => $materials,
                'profit' => $revenue - $chocolate - $materials,
            ];
        });

        $expenses = (float) Expense::query()
            ->when($from, fn ($q) => $q->whereDate('spent_on', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('spent_on', '<=', $to))
            ->sum('amount');
        $purchases = (float) StockMovement::where('type', StockMovement::PURCHASE)
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
            ->sum('amount');
        // Money carried out of the till. It is not a cost of making the boxes,
        // so the profit stands; only what is left in hand goes down.
        $taken = Withdrawal::query()
            ->when($from, fn ($q) => $q->whereDate('taken_on', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('taken_on', '<=', $to))
            ->orderByDesc('taken_on')->orderByDesc('id')
            ->get();
        $withdrawn = (float) $taken->sum('amount');

        $revenue = $rows->sum('revenue');
        $chocolate = $rows->sum('chocolate');
        $materials = $rows->sum('materials');
        $gross = $revenue - $chocolate - $materials;
        $net = $gross - $expenses;

        // Each staff member's share, as the admin gave it with the role. Until
        // anyone has one, the older list of names from the settings stands.
        $holders = User::shareholders();
        $shares = $holders->isNotEmpty()
            ? $holders->map(fn (User $u) => ['user_id' => $u->id, 'name' => $u->name, 'percent' => $u->profit_percent])
            : collect(Setting::profitShares())->map(fn ($s) => ['user_id' => null, 'name' => $s['name'], 'percent' => (float) $s['percent']]);

        // What nobody takes home stays in the shop. It is a real part of the
        // profit and belongs on the page: the owner wants to see how much is
        // left for the business itself, not to work it out in his head.
        $rest = round(100 - $shares->sum('percent'), 2);
        if ($holders->isNotEmpty() && $rest > 0.005) {
            $shares->push(['user_id' => null, 'name' => self::BUSINESS, 'percent' => $rest, 'rest' => true]);
        }

        // What each person has already drawn against their share. Money taken
        // out with nobody's name on it — tax, cash set aside — is the shop's
        // own and is not charged to anybody.
        $drawn = $taken->whereNotNull('user_id')->groupBy('user_id')->map(fn ($rows) => (float) $rows->sum('amount'));

        $shares = $shares->map(function (array $s) use ($net, $drawn) {
            $amount = round($net * $s['percent'] / 100, 2);
            $tookOut = round((float) ($s['user_id'] ? ($drawn[$s['user_id']] ?? 0) : 0), 2);

            return $s + [
                'amount' => $amount,
                'taken' => $tookOut,
                // What is still his to take. It may go negative: a man who
                // drew more than he had earned is owed nothing and owes the
                // till the difference, and the page should say so plainly.
                'left' => round($amount - $tookOut, 2),
            ];
        })->values()->all();

        return [
            'orders' => $rows->count(),
            'boxes' => $rows->sum('boxes'),
            'revenue' => round($revenue, 2),
            'delivery' => round($rows->sum('delivery'), 2),
            'rush' => round($rows->sum('rush'), 2),
            'chocolate' => round($chocolate, 2),
            'materials' => round($materials, 2),
            'gross' => round($gross, 2),
            'expenses' => round($expenses, 2),
            'net' => round($net, 2),
            'purchases' => round($purchases, 2),
            // Money in hand: what came in, less everything paid out (chocolate
            // is bought for each order; stock in packs, ahead of time) and less
            // whatever has been taken out of the till.
            'cash' => round($revenue - $chocolate - $purchases - $expenses - $withdrawn, 2),
            'withdrawn' => round($withdrawn, 2),
            'withdrawals' => $taken->all(),
            'shares' => $shares,
            'rows' => $rows->take(100)->all(),
        ];
    }
}
