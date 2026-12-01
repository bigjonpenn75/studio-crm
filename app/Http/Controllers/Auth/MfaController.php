<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\ClickSend;
use App\Services\Mfa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MfaController extends Controller
{
    public function __construct(private Mfa $mfa) {}

    public function show(Request $request): View|RedirectResponse
    {
        if ($this->mfa->isVerified($request)) {
            return redirect()->route('home');
        }
        $user = $request->user();

        if (! ClickSend::isMobile($user->phone)) {
            return view('auth.mfa', ['noPhone' => true, 'sentTo' => null]);
        }

        $sentTo = null;
        $pending = $request->session()->get('mfa_code');
        if (! $pending || $pending['user'] !== $user->id || now()->timestamp > $pending['expires']) {
            try {
                $sentTo = $this->mfa->sendCode($request, $user);
            } catch (\Throwable $e) {
                report($e);

                return view('auth.mfa', ['noPhone' => false, 'sentTo' => null, 'sendError' => 'We could not send the text message. Try again in a moment.']);
            }
        } else {
            $sentTo = Mfa::mask($user->phone);
        }

        return view('auth.mfa', ['noPhone' => false, 'sentTo' => $sentTo]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6'], 'trust' => ['nullable', 'boolean']]);
        $result = $this->mfa->verify($request, $request->user(), $data['code']);

        if ($result !== true) {
            return back()->withErrors(['code' => $result]);
        }
        if ($request->boolean('trust', true)) {
            $this->mfa->trustThisBrowser($request, $request->user());
        }

        return redirect()->intended(route('home'));
    }

    public function resend(Request $request): RedirectResponse
    {
        if (! $this->mfa->canResend($request)) {
            return back()->withErrors(['code' => 'Please wait a moment before requesting another code.']);
        }
        try {
            $this->mfa->sendCode($request, $request->user());
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['code' => 'We could not send the text message. Try again in a moment.']);
        }

        return back()->with('status', 'A new code has been sent.');
    }
}
