<?php

namespace App\Services\Intake;

use App\Models\Lead;

class IntakeResult
{
    /**
     * @param  bool  $created  false when an existing lead matched
     */
    public function __construct(public readonly Lead $lead, public readonly bool $created)
    {
    }
}
