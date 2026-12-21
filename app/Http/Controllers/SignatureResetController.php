<?php

namespace App\Http\Controllers;

use App\Models\SignatureResetRequest;
use App\Services\ClaveFirmaPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class SignatureResetController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->role === 'admin', 403);

        return view('signature-resets.index', [
            'pending' => SignatureResetRequest::query()->where('status', 'pending')->with('user')->latest()->get(),
            'recent' => SignatureResetRequest::query()->where('status', '!=', 'pending')->with(['user', 'reviewer'])->latest()->limit(50)->get(),
        ]);
    }

    public function approve(Request $request, SignatureResetRequest $resetRequest)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        abort_unless($resetRequest->status === 'pending', 422);

        $token = bin2hex(random_bytes(32));
        $resetRequest->forceFill([
            'status' => 'approved',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addMinutes(30),
        ])->save();

        return back()->with('reset_link', url('/firma-clave/reset/'.$token));
    }

    public function reject(Request $request, SignatureResetRequest $resetRequest)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        abort_unless($resetRequest->status === 'pending', 422);

        $resetRequest->forceFill([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        return back();
    }

    public function resetForm(string $token): View
    {
        $resetRequest = $this->findUsableRequest($token);

        return view('signature-resets.reset', [
            'token' => $token,
            'employee' => $resetRequest->user,
        ]);
    }

    public function reset(Request $request, string $token)
    {
        $resetRequest = $this->findUsableRequest($token);
        $datos = $request->validate([
            'clave_firma' => ['required', 'string', 'regex:/^\d{6}$/'],
        ]);

        app(ClaveFirmaPolicy::class)->assertDoesNotContainPersonalData(
            $datos['clave_firma'],
            null,
            $resetRequest->user->dni,
            $resetRequest->user->legajo,
        );

        $resetRequest->user->forceFill(['clave_firma' => $datos['clave_firma']])->save();
        $resetRequest->forceFill([
            'used_at' => now(),
            'status' => 'used',
        ])->save();
        Cache::forget('signature-failures:'.$resetRequest->user_id);
        Cache::forget('signature-lock:'.$resetRequest->user_id);

        return view('signature-resets.complete');
    }

    private function findUsableRequest(string $token): SignatureResetRequest
    {
        $resetRequest = SignatureResetRequest::query()
            ->where('token_hash', hash('sha256', $token))
            ->where('status', 'approved')
            ->with('user')
            ->first();

        if (! $resetRequest || $resetRequest->expires_at === null || $resetRequest->expires_at->isPast() || $resetRequest->used_at !== null) {
            abort(410, 'El enlace venció, ya fue utilizado o no es válido.');
        }

        return $resetRequest;
    }
}
