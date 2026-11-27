<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Halaman web reset kata sandi (dipakai administrator DAN teknisi lewat tautan email). */
class PasswordResetController extends Controller
{
    public const GENERIC = 'Jika email terdaftar dan akunnya aktif, tautan untuk mengatur ulang kata sandi telah dikirim. Periksa kotak masuk Anda.';

    public function __construct(private PasswordResetService $service) {}

    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:150']]);
        $this->service->sendLink($data['email']);

        return back()->with('success', self::GENERIC);
    }

    public function form(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:200'],
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'max:100', \Illuminate\Validation\Rules\Password::min(10)->letters()->numbers(), 'confirmed'],
        ]);

        $status = $this->service->reset($data['email'], $data['token'], $data['password']);

        if ($status !== \Illuminate\Support\Facades\Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))->withErrors(['email' => PasswordResetService::message($status)]);
        }

        return redirect()->route('login')->with('success', PasswordResetService::message($status));
    }
}
