<?php

namespace App\Services\Auth;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

class FirebaseCustomers
{
    public function find(string $uid): ?User
    {
        $user = User::where('firebase_uid', $uid)->first();

        return $user && hash_equals($user->firebase_uid, $uid) ? $user : null;
    }

    public function enroll(stdClass $claims, ?string $name): User
    {
        $provider = match ($claims->firebase->sign_in_provider ?? null) {
            'password' => null,
            'google.com' => 'google',
            'facebook.com' => 'facebook',
            default => abort(403, 'This sign-in provider is unavailable for customer accounts.'),
        };
        $providerId = $provider ? ($claims->firebase->identities->{$claims->firebase->sign_in_provider}[0] ?? null) : null;

        try {
            return DB::transaction(function () use ($claims, $name, $provider, $providerId) {
                $user = $this->find($claims->sub);
                if ($user) {
                    return $this->activeCustomer($user);
                }

                if ($provider && is_string($providerId)) {
                    $account = SocialAccount::where('provider', $provider)
                        ->where('provider_user_id', $providerId)->first();
                    if ($account && hash_equals($account->provider_user_id, $providerId)) {
                        $user = $this->activeCustomer($account->user()->lockForUpdate()->firstOrFail());
                        abort_if($user->firebase_uid !== null && $user->firebase_uid !== $claims->sub, 409, 'This customer is already linked to another Firebase account.');
                        $user->forceFill(['firebase_uid' => $claims->sub])->save();

                        return $user;
                    }
                }

                $email = $claims->email ?? null;
                abort_unless(is_string($email) && strlen($email) <= 255 && filter_var($email, FILTER_VALIDATE_EMAIL), 422, 'Use a Firebase account with a valid email address.');
                abort_if(User::where('email', $email)->exists(), 409, 'This email already belongs to a store account. Contact support to link it.');

                $displayName = $name ?: (is_string($claims->name ?? null) ? trim($claims->name) : '');
                $user = new User([
                    'name' => Str::limit($displayName ?: Str::before($email, '@'), 255, ''),
                    'email' => $email,
                    'role_id' => 2,
                    'password' => Str::random(64),
                ]);
                $user->forceFill([
                    'firebase_uid' => $claims->sub,
                    'email_verified_at' => ($claims->email_verified ?? false) === true ? now() : null,
                ])->save();

                if ($provider && is_string($providerId)) {
                    $user->socialAccounts()->create(['provider' => $provider, 'provider_user_id' => $providerId]);
                }

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            $user = $this->find($claims->sub);
            abort_unless($user, 409, 'This account could not be linked. Try signing in again or contact support.');

            return $this->activeCustomer($user);
        }
    }

    private function activeCustomer(User $user): User
    {
        abort_unless($user->is_active && ! $user->isAdmin(), 403, 'This customer account is unavailable.');

        return $user;
    }
}
