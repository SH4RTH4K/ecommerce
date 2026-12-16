<?php

namespace App\Http\Controllers;

use App\Services\CartRecoveryService;
use Illuminate\Http\Request;

class CartRecoveryController extends Controller
{
    public function saveEmail(Request $request, CartRecoveryService $service)
    {
        $this->validate($request, ['email' => 'required|email|max:150']);
        $service->captureEmail($request, (string) $request->email);

        return redirect()->back()->with('success', 'Recovery email saved for this cart.');
    }

    public function restore(Request $request, $token, CartRecoveryService $service)
    {
        $restored = $service->restoreByToken($request, (string) $token);
        abort_unless($restored !== null, 404);

        $redirect = redirect()->route('cart.index')->with('success', 'Your saved cart has been restored.');
        if (! empty($restored['skipped'])) {
            $redirect->with('warning', 'Unavailable items were skipped: '.implode(', ', $restored['skipped']).'.');
        }

        return $redirect;
    }
}
