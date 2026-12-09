<?php

namespace App\Enums;

enum CallOutcome: string
{
    case Answered = 'answered';
    case NoAnswer = 'no_answer';
    case Busy = 'busy';
    case WrongNumber = 'wrong_number';
    case CallBack = 'call_back';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
