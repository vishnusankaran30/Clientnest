<?php

namespace App\Services\Leads;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\Note;
use App\Models\User;

class NoteService
{
    /**
     * @param  User|null  $author  null for notes added by the system
     */
    public function add(?User $author, Lead|Customer $subject, string $body): Note
    {
        $note = new Note(['body' => $body]);
        $note->company_id = $subject->company_id;
        $note->notable()->associate($subject);
        $note->user_id = $author?->id;
        $note->save();

        return $note;
    }
}
