<?php

namespace App\Filament\Pages;

use App\Models\Expense;
use App\Models\Income;
use App\Models\Order;
use App\Support\Price;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * The daily book: what came in and what went out on one day, written down by
 * the owner every evening. Spending is the same `expenses` the Balance page
 * already counts; money in is his own record (cash, transfers, WhatsApp
 * sales), kept apart from the site's orders so nothing is counted twice.
 */
class DailyBook extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Mühasibatlıq';

    protected static ?string $navigationLabel = 'Gündəlik hesab';

    protected static ?string $title = 'Gündəlik hesab';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.daily-book';

    /** The day on the page, Y-m-d. */
    public string $day = '';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function mount(): void
    {
        $this->day = today()->toDateString();
    }

    public function date(): Carbon
    {
        try {
            return Carbon::parse($this->day)->startOfDay();
        } catch (\Throwable) {
            return today();
        }
    }

    public function shift(int $days): void
    {
        $this->day = $this->date()->addDays($days)->toDateString();
    }

    public function goToday(): void
    {
        $this->day = today()->toDateString();
    }

    public function deleteIncome(int $id): void
    {
        Income::whereKey($id)->delete();
        Notification::make()->success()->title('Gəlir silindi')->send();
    }

    public function deleteExpense(int $id): void
    {
        Expense::whereKey($id)->delete();
        Notification::make()->success()->title('Xərc silindi')->send();
    }

    private static function entryForm(array $categories, string $example): array
    {
        return [
            Forms\Components\DatePicker::make('on')->label('Tarix')->required()->native(false)->displayFormat('d.m.Y'),
            Forms\Components\TextInput::make('amount')->label('Məbləğ')->numeric()->minValue(0.01)->step(0.01)
                ->suffix('₼')->required()->autofocus(),
            Forms\Components\TextInput::make('category')->label('Növ')->required()->maxLength(60)
                ->datalist($categories)->placeholder($example),
            Forms\Components\TextInput::make('note')->label('Qeyd')->maxLength(255),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('income')
                ->label('Gəlir yaz')
                ->icon('heroicon-o-arrow-down-circle')
                ->color('success')
                ->modalHeading('Gəlir yaz')
                ->modalSubmitActionLabel('Yaz')
                ->fillForm(fn () => ['on' => $this->day])
                ->form(self::entryForm(Income::CATEGORIES, 'Məs. Nağd satış'))
                ->action(function (array $data) {
                    Income::create([
                        'received_on' => $data['on'],
                        'amount' => round((float) $data['amount'], 2),
                        'category' => trim($data['category']),
                        'note' => $data['note'] ?? null,
                        'user_id' => auth()->id(),
                    ]);
                    $this->day = Carbon::parse($data['on'])->toDateString();
                    Notification::make()->success()->title('Gəlir yazıldı — ' . Price::format((float) $data['amount']))->send();
                }),
            Actions\Action::make('expense')
                ->label('Xərc yaz')
                ->icon('heroicon-o-arrow-up-circle')
                ->color('danger')
                ->modalHeading('Xərc yaz')
                ->modalSubmitActionLabel('Yaz')
                ->fillForm(fn () => ['on' => $this->day])
                ->form(self::entryForm(Expense::CATEGORIES, 'Məs. Kuryer'))
                ->action(function (array $data) {
                    Expense::create([
                        'spent_on' => $data['on'],
                        'amount' => round((float) $data['amount'], 2),
                        'category' => trim($data['category']),
                        'note' => $data['note'] ?? null,
                        'user_id' => auth()->id(),
                    ]);
                    $this->day = Carbon::parse($data['on'])->toDateString();
                    Notification::make()->success()->title('Xərc yazıldı — ' . Price::format((float) $data['amount']))->send();
                }),
        ];
    }

    /** Everything the page shows for the chosen day, and the week up to it. */
    public function getBookProperty(): array
    {
        $day = $this->date();

        $incomes = Income::whereDate('received_on', $day)->orderBy('id')->get();
        $expenses = Expense::whereDate('spent_on', $day)->orderBy('id')->get();

        // The site's own orders paid that day — shown for reference only.
        $siteOrders = Order::whereNotNull('payment_confirmed_at')
            ->whereBetween('payment_confirmed_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])
            ->where('status', '!=', 'cancelled')
            ->get();

        $week = [];
        $from = $day->copy()->subDays(6);
        $inByDay = Income::whereBetween('received_on', [$from->toDateString(), $day->toDateString()])
            ->get()->groupBy(fn ($r) => $r->received_on->toDateString())->map->sum('amount');
        $outByDay = Expense::whereBetween('spent_on', [$from->toDateString(), $day->toDateString()])
            ->get()->groupBy(fn ($r) => $r->spent_on->toDateString())->map->sum('amount');
        for ($d = $day->copy(); $d->gte($from); $d->subDay()) {
            $key = $d->toDateString();
            $in = (float) ($inByDay[$key] ?? 0);
            $out = (float) ($outByDay[$key] ?? 0);
            $week[] = ['day' => $d->copy(), 'in' => $in, 'out' => $out, 'net' => $in - $out];
        }

        $monthIn = (float) Income::whereBetween('received_on', [$day->copy()->startOfMonth()->toDateString(), $day->copy()->endOfMonth()->toDateString()])->sum('amount');
        $monthOut = (float) Expense::whereBetween('spent_on', [$day->copy()->startOfMonth()->toDateString(), $day->copy()->endOfMonth()->toDateString()])->sum('amount');

        return [
            'incomes' => $incomes,
            'expenses' => $expenses,
            'in' => (float) $incomes->sum('amount'),
            'out' => (float) $expenses->sum('amount'),
            'site_count' => $siteOrders->count(),
            'site_sum' => (float) $siteOrders->sum(fn (Order $o) => $o->total()),
            'week' => $week,
            'month_in' => $monthIn,
            'month_out' => $monthOut,
        ];
    }
}
