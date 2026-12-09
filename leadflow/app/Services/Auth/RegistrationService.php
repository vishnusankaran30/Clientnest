<?php

namespace App\Services\Auth;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RegistrationService
{
    /**
     * Create a company and its first user (always an admin).
     *
     * Both inserts happen in one database transaction: if either fails,
     * neither is saved, so we never end up with an orphaned company.
     *
     * @param  array{name: string, email: string, password: string, company_name: string}  $data
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $company = Company::create(['name' => $data['company_name']]);

            $user = $company->users()->make([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);

            // The first user of a new company is its admin.
            $user->role = UserRole::Admin;
            $user->save();

            Audit::log('user.registered', ['user_id' => $user->id]);

            return $user;
        });
    }
}
