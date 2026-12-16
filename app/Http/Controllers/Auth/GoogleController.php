<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Cart;
use App\Support\GoogleSignIn;
use App\Support\Telegram;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * The Google button: one press signs a customer in, and opens the account
 * first if he has none.
 */
class GoogleController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $who = GoogleSignIn::read($request->string('credential')->toString());

        if ($who === null) {
            return $this->refuse(__('Google ilə daxil olmaq alınmadı. Yenidən yoxlayın və ya e-poçtla daxil olun.'));
        }

        $user = User::where('google_id', $who['id'])->first();
        $says = null;

        if (! $user && $user = User::whereRaw('LOWER(email) = ?', [$who['email']])->first()) {
            // Staff are turned away before anything on their account is touched.
            if ($user->signsInAtThePanel()) {
                return $this->staff();
            }

            if (! $who['sure'] || filled($user->google_id)) {
                return $this->refuse(__('Bu e-poçtla artıq hesab var. Şifrənizlə daxil olun.'));
            }

            $user->forceFill(['google_id' => $who['id']]);

            /* The sign-up never proves an address, so this account may have
               been opened by somebody else with her e-mail. Google has just
               proved whose it is: the old password stops working and every
               other session is closed, exactly as after a password reset. */
            if (! $user->email_verified_at) {
                $user->forceFill([
                    'password' => Hash::make(Str::random(40)),
                    'remember_token' => null,
                    'email_verified_at' => now(),
                ]);
                DB::table('sessions')->where('user_id', $user->id)->delete();
                $says = __('Hesabınız Google ilə bağlandı. Köhnə şifrə artıq işləmir: Google ilə daxil olun və ya «Şifrəni unutmusunuz?» ilə yenisini seçin.');
            }

            $user->save();
        }

        if ($user?->signsInAtThePanel()) {
            return $this->staff();
        }

        $new = ! $user;
        if ($new) {
            $user = new User([
                'name' => $who['name'],
                'email' => $who['email'],
                // Nobody knows it, the customer included; a letter sets one.
                'password' => Hash::make(Str::random(40)),
            ]);
            $user->forceFill(['google_id' => $who['id'], 'email_verified_at' => now()])->save();

            // After the page has gone: Telegram is slow to answer from here.
            defer(fn () => Telegram::signedUp($user));
            $says = __('Qeydiyyat uğurla tamamlandı, xoş gəldiniz!');
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        if ($new) {
            // The basket was built before there was anybody to keep it for.
            Cart::keep();
        }

        $to = $request->input('next') === 'checkout'
            ? redirect(lroute('checkout.index'))
            : ($says && ! $new
                // His old password has just stopped working: said on his own
                // page, because the home page has nowhere to say it.
                ? redirect(lroute('profile.index'))
                : redirect()->intended(lroute('home')));

        return $says ? $to->with('status', $says) : $to;
    }

    private function staff(): RedirectResponse
    {
        return $this->refuse(__('Bu, işçi hesabıdır. İdarə panelindən daxil olun: :link', ['link' => url('/admin')]));
    }

    private function refuse(string $says): RedirectResponse
    {
        return redirect(lroute('login'))->withErrors(['login' => $says]);
    }
}
