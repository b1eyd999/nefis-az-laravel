<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Signing in with a Google account.
 *
 * Google's own button gives the page a signed note saying who the visitor
 * is, and the note is checked here against Google's public certificates.
 * Nothing secret is involved: the shop holds only its client ID, which is
 * printed in the page anyway, so there is no key to keep or to lose.
 */
class GoogleSignIn
{
    private const CERTS = 'https://www.googleapis.com/oauth2/v1/certs';

    private const NONCE = 'google_nonce';

    /** The shop's client ID, or an empty string while there is none. */
    public static function clientId(): string
    {
        return self::cleanId(Setting::get(Setting::GOOGLE_CLIENT_ID));
    }

    /** The ID alone, whatever it was pasted together with. */
    public static function cleanId(?string $value): string
    {
        return preg_match('/\d+-[a-z0-9]+\.apps\.googleusercontent\.com/', (string) $value, $m) ? $m[0] : '';
    }

    /** No client ID, no button: the page never offers a door that is not there. */
    public static function on(): bool
    {
        return self::clientId() !== '';
    }

    /**
     * A word Google writes into the note, so that a note made for another
     * visit is no use in this one. One for the whole session: a customer may
     * have the sign-in and the checkout open side by side.
     */
    public static function nonce(): string
    {
        if (! session()->has(self::NONCE)) {
            session([self::NONCE => Str::random(40)]);
        }

        return session(self::NONCE);
    }

    /**
     * Who the note is about, or null when it is not to be believed.
     *
     * @return array{id: string, email: string, name: string, sure: bool}|null
     */
    public static function read(string $note): ?array
    {
        $parts = explode('.', $note);
        if (! self::on() || count($parts) !== 3) {
            return null;
        }

        $head = json_decode(self::decode($parts[0]), true);
        $says = json_decode(self::decode($parts[1]), true);

        // The method is fixed here, never taken from the note itself.
        if (! is_array($head) || ! is_array($says) || ($head['alg'] ?? null) !== 'RS256') {
            return null;
        }

        $cert = self::cert((string) ($head['kid'] ?? ''));
        if ($cert === null || openssl_verify($parts[0] . '.' . $parts[1], self::decode($parts[2]), $cert, OPENSSL_ALGO_SHA256) !== 1) {
            return null;
        }

        $email = Str::lower(trim((string) ($says['email'] ?? '')));
        $nonce = (string) session(self::NONCE, '');

        $good = ($says['aud'] ?? null) === self::clientId()
            && in_array($says['iss'] ?? null, ['accounts.google.com', 'https://accounts.google.com'], true)
            && (int) ($says['exp'] ?? 0) > time() - 60
            && $nonce !== '' && hash_equals($nonce, (string) ($says['nonce'] ?? ''))
            && filled($says['sub'] ?? null)
            && filter_var($email, FILTER_VALIDATE_EMAIL)
            && ($says['email_verified'] ?? false) === true;

        if (! $good) {
            return null;
        }

        return [
            'id' => (string) $says['sub'],
            'email' => $email,
            'name' => Str::limit(trim((string) ($says['name'] ?? '')), 250, '') ?: Str::before($email, '@'),
            /* Google vouches for the address today only where it runs the
               mailbox itself: gmail.com, or a company's own Google domain.
               Any other address was proved once, when the Google account was
               opened, and may belong to somebody else by now. */
            'sure' => str_ends_with($email, '@gmail.com') || filled($says['hd'] ?? null),
        ];
    }

    /** The certificate the note was signed with. */
    private static function cert(string $kid): ?string
    {
        $all = Cache::get('google:certs');

        // Google changes them every few days; an unknown one means ask again.
        if (! is_array($all) || ! isset($all[$kid])) {
            try {
                $all = Http::timeout(8)->get(self::CERTS)->throw()->json();
                Cache::put('google:certs', $all, now()->addHours(6));
            } catch (\Throwable $e) {
                Log::warning('google sign-in: no certificates', ['error' => $e->getMessage()]);

                return null;
            }
        }

        return is_string($all[$kid] ?? null) ? $all[$kid] : null;
    }

    private static function decode(string $part): string
    {
        return (string) base64_decode(strtr($part, '-_', '+/'));
    }
}
