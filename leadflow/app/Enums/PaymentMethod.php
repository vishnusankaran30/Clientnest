<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Upi = 'upi';
    case BankTransfer = 'bank_transfer';
    case Cash = 'cash';
    case Card = 'card';
    case Cheque = 'cheque';

    public function label(): string
    {
        return $this === self::Upi ? 'UPI' : ucfirst(str_replace('_', ' ', $this->value));
    }
}
