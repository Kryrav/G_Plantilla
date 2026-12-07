<?php

namespace App\Actions;

use App\Services\Auditoria;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetPassword implements ResetsUserPasswords
{
    public function reset($user, array $input): void
    {
        Validator::make($input, ['password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()->mixedCase()]])->validate();
        DB::transaction(function () use ($user, $input) {
            $user->forceFill(['password' => $input['password'], 'must_change_password' => false, 'auth_version' => $user->auth_version + 1, 'remember_token' => null])->save();
            DB::table('sessions')->where('user_id', $user->getKey())->delete();
            app(Auditoria::class)->registrar('usuario.password_restablecido', 'persona:'.$user->getKey());
        });
    }
}
