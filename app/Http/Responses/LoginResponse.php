<?php

namespace App\Http\Responses;

use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

/**
 * Setelah login, kembali ke halaman asal bila permintaan membawa `redirect`
 * yang aman. Selain itu gunakan tujuan bawaan Fortify.
 */
class LoginResponse implements LoginResponseContract
{
    /**
     * @param  Request  $request
     * @return Response
     */
    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        $redirect = $request->input('redirect');

        if (is_string($redirect) && $this->isLocalPath($redirect)) {
            return redirect()->to($redirect);
        }

        return redirect()->intended(Fortify::redirects('login'));
    }

    /**
     * Hanya izinkan path relatif pada host yang sama.
     */
    private function isLocalPath(string $path): bool
    {
        return str_starts_with($path, '/')
            && ! str_starts_with($path, '//')
            && ! str_contains($path, '\\');
    }
}
