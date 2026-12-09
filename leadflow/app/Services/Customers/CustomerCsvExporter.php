<?php

namespace App\Services\Customers;

use App\Models\Customer;
use App\Models\User;
use App\Support\Csv;

class CustomerCsvExporter
{
    private const HEADER = [
        'name', 'company_name', 'email', 'phone', 'gst_number', 'city', 'address',
        'tags', 'status', 'owner', 'lifetime_value', 'created_at',
    ];

    /**
     * Write the customers this user may see, with the list filters applied.
     *
     * @param  array<string, mixed>  $filters
     * @param  resource  $handle
     */
    public function write(User $user, array $filters, $handle): void
    {
        fwrite($handle, "\xEF\xBB\xBF"); // lets Excel detect UTF-8
        fputcsv($handle, self::HEADER, escape: '');

        $customers = Customer::query()->visibleTo($user)->filter($filters)->with('owner')->lazyByIdDesc(500);

        foreach ($customers as $customer) {
            fputcsv($handle, array_map(Csv::safe(...), [
                $customer->name,
                $customer->company_name,
                $customer->email,
                $customer->phone,
                $customer->gst_number,
                $customer->city,
                $customer->address,
                implode(', ', $customer->tags ?? []),
                $customer->status->value,
                $customer->owner?->name,
                $customer->lifetime_value,
                $customer->created_at->format('Y-m-d H:i'),
            ]), escape: '');
        }
    }
}
