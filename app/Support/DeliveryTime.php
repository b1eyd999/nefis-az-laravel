<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * When a box can be at the customer's door. Every order is made by hand, so
 * the shop needs a couple of days before it can hand anything over; the
 * customer picks the day and the part of the day from there on, and is told
 * the earliest date up front instead of finding out after paying.
 */
class DeliveryTime
{
    public const DEFAULT_SLOTS = ['10:00–14:00', '14:00–18:00', '18:00–21:00'];

    /** How many days the shop needs before a box is ready. */
    public static function leadDays(): int
    {
        return max(0, (int) Setting::get(Setting::DELIVERY_LEAD_DAYS));
    }

    /** What jumping the queue costs; 0 when the shop does not offer it. */
    public static function rushFee(): float
    {
        return max(0, round((float) Setting::get(Setting::RUSH_FEE), 2));
    }

    /** A rushed order is made within a day; never slower than the shop's own pace. */
    public const RUSH_DAYS = 1;

    /** The first day the customer may choose; sooner when he pays for the rush. */
    public static function earliest(bool $rush = false): CarbonInterface
    {
        $days = $rush && self::rushFee() > 0 ? min(self::RUSH_DAYS, self::leadDays()) : self::leadDays();

        return Carbon::today()->addDays($days);
    }

    /** How far ahead an order may be booked. */
    public static function latest(): CarbonInterface
    {
        return Carbon::today()->addDays(self::leadDays() + 60);
    }

    /** @return array<int, string> the parts of the day the owner delivers in */
    public static function slots(): array
    {
        $slots = array_values(array_filter(array_map(
            'trim',
            preg_split('/\r\n|\r|\n/', (string) Setting::get(Setting::DELIVERY_SLOTS)) ?: []
        )));

        return $slots ?: self::DEFAULT_SLOTS;
    }

    /** The day written the way people read it: "26 sentyabr, cümə". */
    public static function day(CarbonInterface|string|null $date): string
    {
        if (blank($date)) {
            return '';
        }
        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        /* Through __(), so the day a Russian or English customer is given
           is written in his own language: «26 сентября, пятница» rather
           than «26 sentyabr, cümə». The Azerbaijani words are the keys, as
           everywhere else in the shop, so nothing changes for a reader of
           Azerbaijani. */
        $months = ['yanvar', 'fevral', 'mart', 'aprel', 'may', 'iyun', 'iyul', 'avqust', 'sentyabr', 'oktyabr', 'noyabr', 'dekabr'];
        $days = ['bazar', 'bazar ertəsi', 'çərşənbə axşamı', 'çərşənbə', 'cümə axşamı', 'cümə', 'şənbə'];

        return $date->day . ' ' . __($months[$date->month - 1]) . ', ' . __($days[$date->dayOfWeek]);
    }

    /** What the customer is told before choosing. */
    public static function notice(bool $rush = false): string
    {
        $days = self::leadDays();

        if ($rush && $days > 0 && self::rushFee() > 0) {
            return __('Təcili sifariş 1 gün ərzində hazır olur. Ən tez :day tarixinə çatdıra bilərik.', [
                'day' => self::day(self::earliest(true)),
            ]);
        }

        return $days === 0
            ? __('Sifarişi seçdiyiniz gün çatdırırıq.')
            : __('Hər qutu əl ilə hazırlanır: sifariş :days gündən sonra hazır olur. Ən tez :day tarixinə çatdıra bilərik.', [
                'days' => $days,
                'day' => self::day(self::earliest()),
            ]);
    }

    /** The same for the customer who comes for the box himself. */
    public static function pickupNotice(bool $rush = false): string
    {
        return __('Sifarişi ən tez :day götürə bilərsiniz.', ['day' => self::day(self::earliest($rush))]);
    }
}
