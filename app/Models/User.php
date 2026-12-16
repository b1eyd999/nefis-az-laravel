<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\Contact;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const CUSTOMER = 'customer';

    public const MANAGER = 'manager';

    public const ADMIN = 'admin';

    /* Not staff: a courier sees the orders handed to him and nothing else of
       the shop, so he never reaches the panel at all. His own screen is
       /kuryer. */
    public const COURIER = 'courier';

    /**
     * A company with an account of its own.
     *
     * Not staff and not a courier: an ordinary customer in every way except
     * two — the shop marks it so a manager can see at a glance who he is
     * talking to, and the designs drawn with somebody's logo on them can be
     * ordered into this account and no other.
     */
    public const BUSINESS = 'business';

    /** The roles, as the admin panel names them. */
    public const ROLES = [
        self::CUSTOMER => 'Müştəri',
        self::COURIER => 'Kuryer',
        self::BUSINESS => 'Biznes',
        self::MANAGER => 'Menecer',
        self::ADMIN => 'Admin',
    ];

    protected static function booted(): void
    {
        // `is_admin` follows the role, which the editors and older code check;
        // code that still sets `is_admin` moves the role with it.
        static::saving(function (User $user) {
            if ($user->isDirty('role') || ! $user->exists && $user->role) {
                $user->is_admin = $user->role === self::ADMIN;
            } elseif ($user->isDirty('is_admin')) {
                $user->role = $user->is_admin ? self::ADMIN : ($user->role === self::ADMIN ? self::CUSTOMER : ($user->role ?? self::CUSTOMER));
            }
            $user->role ??= self::CUSTOMER;
        });
    }

    /** Admins and managers get into the panel; managers see the orders only. */
    /**
     * Whoever signs in with this: an e-mail as it is written, or a phone in
     * any of the shapes people type it (+994 55 123 45 67, 0551234567,
     * 55 123 45 67). The last nine digits are the number itself, so they are
     * what is compared; if two accounts answer to them, neither is taken.
     */
    /**
     * The one string that stands for whoever is being looked up.
     *
     * The lock on the login form counts tries against this, not against what
     * was typed: "+994 50 123 45 67", "0501234567" and "994501234567" all
     * reach the same account, so counted apart they bought five fresh tries
     * each.
     */
    public static function loginKey(string $login): string
    {
        $login = trim($login);
        if (str_contains($login, '@')) {
            return 'e:' . \Illuminate\Support\Str::lower($login);
        }
        $digits = preg_replace('/\D/', '', $login);

        return 'p:' . substr((string) $digits, -9);
    }

    /**
     * The address, kept the way addresses are compared: in lower case.
     *
     * Set here rather than in each of the four places that write one — the
     * profile, registration, guest checkout and the admin — so none of them
     * can be the one that forgets.
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value === null ? null : Str::lower(trim($value)),
        );
    }

    public static function byLogin(string $login): ?self
    {
        $login = trim($login);

        if (str_contains($login, '@')) {
            /* Without LOWER() on both sides this is a BINARY comparison on
               SQLite, and a customer who wrote «Leyla@Gmail.com» when she
               registered was told her details were wrong every time she
               typed her own address in lower case — and the other way
               round, since a telephone capitalises the first letter by
               itself. An address is the same address however it is typed. */
            return static::whereRaw('LOWER(email) = ?', [Str::lower($login)])->first();
        }

        $matches = static::samePhone($login)->limit(5)->get();

        if ($matches->count() === 1) {
            return $matches->first();
        }

        /* The same digits on more than one account. If exactly one of them
           is written the way the shop writes numbers — the others being
           older rows kept in some other shape — that is the one meant;
           without this neither owner could sign in by the number at all.
           Two accounts genuinely sharing a telephone still open nothing:
           there is no way to tell which of them is asking. */
        $written = Contact::az($login);
        if ($written === null) {
            return null;
        }

        $exact = $matches->where('phone', $written);

        return $exact->count() === 1 ? $exact->first() : null;
    }

    /**
     * Accounts whose number is this number, however either was typed.
     *
     * The stored value has its spaces, brackets, dashes and plus taken out
     * in the query, and the last nine digits are compared — so +994 55 123
     * 45 67, 0551234567 and 551234567 are all one number.
     */
    /** What he is carrying between sessions, where he has anything. */
    public function savedCart(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(SavedCart::class);
    }

    public function scopeSamePhone($query, ?string $value)
    {
        $key = Contact::key($value);

        if ($key === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereNotNull('phone')
            ->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '(', ''), ')', ''), '+', '') LIKE ?",
                ['%'.$key]);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isStaff();
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ADMIN || (bool) $this->is_admin;
    }

    public function isStaff(): bool
    {
        return $this->isAdmin() || $this->role === self::MANAGER;
    }

    /**
     * A company. It opens nothing in the panel — it is a customer — and the
     * shop's own people count as one wherever a business account may buy,
     * because the order is usually placed for the company by the shop.
     */
    public function isBusiness(): bool
    {
        return $this->role === self::BUSINESS && ! $this->isStaff();
    }

    /** May this person be sold a design drawn for the companies? */
    public function buysBusinessDesigns(): bool
    {
        return $this->isBusiness() || $this->isStaff();
    }

    /**
     * The shop's own people sign in at the panel, and nowhere else.
     *
     * The customers' form, the password-reset page — those are the doors
     * customers use. An admin or a manager who types the right password
     * into one of them is told where his own door is and left outside it.
     *
     * A courier is deliberately not included. He is not staff, he has no
     * panel to sign into, and /kuryer is reached through the ordinary form
     * like any other page a signed-in person sees.
     */
    public function signsInAtThePanel(): bool
    {
        return $this->isStaff();
    }

    /**
     * A courier is not staff and never becomes one by accident: the panel, the
     * phone admin and every resource in them ask `isStaff()`, so adding the
     * role opens nothing. What it opens is the one screen written for him.
     */
    public function isCourier(): bool
    {
        return $this->role === self::COURIER && ! $this->isAdmin();
    }

    /** Everyone the owner can hand a delivery to. */
    public static function couriers(): Collection
    {
        return static::query()->where('role', self::COURIER)->orderBy('name')->get();
    }

    /** The orders handed to this courier. */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Order::class, 'courier_id');
    }

    public function positions(): HasMany
    {
        return $this->hasMany(CourierPosition::class);
    }

    /**
     * Whether his phone is reporting where he is. He turns it on himself when
     * he sets off and it runs out on its own, so nobody is followed quietly:
     * this is the same answer his own screen shows him.
     */
    public function isSharing(): bool
    {
        return $this->sharing_until !== null && $this->sharing_until->isFuture();
    }

    public function lastPosition(): ?CourierPosition
    {
        return $this->positions()->latest('created_at')->latest('id')->first();
    }

    /** Staff with a share of the profit, as the admin handed it out. */
    public static function shareholders(): Collection
    {
        return static::query()->where('profit_percent', '>', 0)->orderByDesc('profit_percent')->orderBy('name')->get();
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'is_admin',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'google_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            // While this stands in the future, his phone may report its place.
            'sharing_until' => 'datetime',
            // Set by the admin with the role, never from a form the user fills in.
            'profit_percent' => 'float',
            // When its owner closed it. See App\Support\AccountWipe.
            'scrubbed_at' => 'datetime',
        ];
    }

    /**
     * An account its owner has closed.
     *
     * The row is still here because the orders hang off it and the books are
     * built on those — but there is no longer a person behind it, so it does
     * not belong in the customer list or in the «someone just ordered» ticker.
     */
    public function isScrubbed(): bool
    {
        return $this->scrubbed_at !== null;
    }

    public function scopeLiving(Builder $query): Builder
    {
        return $query->whereNull('scrubbed_at');
    }
}
