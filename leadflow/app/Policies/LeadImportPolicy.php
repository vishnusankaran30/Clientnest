<?php

namespace App\Policies;

use App\Models\LeadImport;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class LeadImportPolicy
{
    public function manage(User $user, LeadImport $import): Response
    {
        if ($user->company_id !== $import->company_id) {
            return Response::denyAsNotFound();
        }

        return $user->isAdmin() ? Response::allow() : Response::deny();
    }
}
