<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WhatsappTemplate;
use Illuminate\Auth\Access\Response;

class WhatsappTemplatePolicy
{
    /** Admins, and only their own company's templates. */
    public function manage(User $user, WhatsappTemplate $template): Response
    {
        if ($template->company_id !== $user->company_id) {
            return Response::denyAsNotFound();
        }

        return $user->isAdmin() ? Response::allow() : Response::deny();
    }
}
