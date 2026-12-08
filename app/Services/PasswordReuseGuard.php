<?php

namespace App\Services;

use App\Models\PasswordHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PasswordReuseGuard
{
    public function assertNotReused(string $password): void
    {
        $this->lockCredentialWrites();

        foreach (User::query()->whereNotNull('password')->select(['id', 'password'])->cursor() as $candidate) {
            $hash = $candidate->getRawOriginal('password');
            if (is_string($hash) && Hash::check($password, $hash)) {
                throw ValidationException::withMessages([
                    'password' => 'No podés reutilizar una contraseña activa de esta u otra cuenta.',
                ]);
            }
        }
    }

    public function changePassword(User $user, string $currentPassword, string $newPassword): void
    {
        DB::transaction(function () use ($user, $currentPassword, $newPassword): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $currentHash = $lockedUser->getRawOriginal('password');

            if (! is_string($currentHash) || ! Hash::check($currentPassword, $currentHash)) {
                throw ValidationException::withMessages([
                    'current_password' => 'La contraseña actual no es correcta.',
                ]);
            }

            $this->assertNotReused($newPassword);
            $this->assertNotInHistory($lockedUser, $newPassword);

            PasswordHistory::query()->create([
                'user_id' => $lockedUser->getKey(),
                'password_hash' => $currentHash,
            ]);

            $lockedUser->forceFill(['password' => $newPassword])->save();
        });
    }

    public function resetPassword(User $user, string $newPassword): void
    {
        DB::transaction(function () use ($user, $newPassword): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $currentHash = $lockedUser->getRawOriginal('password');

            $this->assertNotReused($newPassword);
            $this->assertNotInHistory($lockedUser, $newPassword);

            if (is_string($currentHash) && $currentHash !== '') {
                PasswordHistory::query()->create([
                    'user_id' => $lockedUser->getKey(),
                    'password_hash' => $currentHash,
                ]);
            }

            $lockedUser->forceFill(['password' => $newPassword])->save();
            $lockedUser->tokens()->delete();
        });
    }

    private function assertNotInHistory(User $user, string $password): void
    {
        foreach (
            PasswordHistory::query()
                ->where('user_id', $user->getKey())
                ->select('password_hash')
                ->cursor() as $entry
        ) {
            $hash = $entry->getRawOriginal('password_hash');
            if (is_string($hash) && Hash::check($password, $hash)) {
                throw ValidationException::withMessages([
                    'password' => 'No podés reutilizar una contraseña que ya usaste anteriormente.',
                ]);
            }
        }
    }

    private function lockCredentialWrites(): void
    {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException('Password reuse validation requires an active transaction.');
        }

        $lock = DB::table('credential_write_locks')
            ->where('id', 1)
            ->lockForUpdate()
            ->first();

        if ($lock === null) {
            throw new \RuntimeException('The credential write lock is not initialized.');
        }
    }
}
