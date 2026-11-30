<?php

namespace App\Actions\Fortify;

use App\Models\Invitation;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'invitation_token' => ['required', 'string'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => $this->passwordRules(),
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature() ? ['accepted', 'required'] : '',
        ], [
            'invitation_token.required' => 'La création de compte se fait uniquement sur invitation.',
        ])->validate();

        $invitation = Invitation::findValid($input['invitation_token']);

        if (! $invitation || $invitation->email !== mb_strtolower($input['email'])) {
            throw ValidationException::withMessages([
                'email' => 'Le lien d’invitation est invalide, expiré ou ne correspond pas à cet email.',
            ]);
        }

        $user = User::create([
            'name' => $input['name'],
            'email' => mb_strtolower($input['email']),
            'password' => Hash::make($input['password']),
            'role_id' => $invitation->role_id,
            'active' => true,
            'email_verified_at' => now(),
        ]);

        $invitation->forceFill(['accepted_at' => now()])->save();
        AuditLogger::record('user.registered_by_invitation', $user, ['invitation_id' => $invitation->id], $user->id);

        return $user;
    }
}
