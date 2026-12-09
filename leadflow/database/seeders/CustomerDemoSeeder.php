<?php

namespace Database\Seeders;

use App\Support\Demo;
use App\Enums\CallChannel;
use App\Enums\CallDirection;
use App\Enums\CallOutcome;
use App\Enums\CustomerStatus;
use App\Enums\DealStatus;
use App\Enums\LeadStatus;
use App\Enums\MeetingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\ActivityLog;
use App\Models\CallLog;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Meeting;
use App\Models\Payment;
use App\Models\User;
use App\Models\WhatsappTemplate;
use App\Support\PhoneNumber;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Customer-side demo data for the demo company: 30 customers (12 converted from
 * won leads), contacts, deals, payments, call logs, WhatsApp templates and meetings.
 *
 * Runs after DemoSeeder. Like it, it uses forceFill() for the columns that are
 * deliberately not mass assignable.
 */
class CustomerDemoSeeder extends Seeder
{
    private const CUSTOMERS = 30;

    private const CONVERTED = 12;

    private const CALLS = 60;

    private const TEMPLATES = [
        'Greeting' => 'Hello {name}, this is {user} from {company}. Thank you for your interest. When is a good time to talk?',
        'Payment reminder' => 'Hello {name}, a gentle reminder from {company} that your payment is due. Please let {user} know once it is done.',
        'Renewal' => 'Hello {name}, your plan with {company} is due for renewal soon. Shall we schedule a call to go over it?',
        'Thank you' => 'Thank you for your payment, {name}. Regards, {user}, {company}.',
    ];

    private const DEALS = [
        'Annual maintenance contract', 'Website redesign', 'Interior fit-out', 'Solar installation',
        'Marketing retainer', 'Software licence', 'Training programme', 'Equipment supply',
    ];

    private const MEETINGS = ['Product demo', 'Requirements review', 'Quote walkthrough', 'Renewal discussion', 'Onboarding call'];

    public function run(): void
    {
        if (app()->isProduction() && ! Demo::enabled()) {
            $this->command?->warn('Demo data is not seeded in production.');

            return;
        }

        $admin = User::where('email', DemoSeeder::ADMIN_EMAIL)->first();

        if ($admin === null) {
            $this->command?->warn('Run DemoSeeder first: there is no demo company.');

            return;
        }

        DB::transaction(function () use ($admin) {
            if (Customer::withTrashed()->where('company_id', $admin->company_id)->exists()) {
                $this->command?->info('The demo company already has customers. Nothing added.');

                return;
            }

            $team = User::where('company_id', $admin->company_id)->get();

            $customers = $this->createCustomers($admin, $team);
            $this->createDealsAndPayments($customers);
            $this->createTemplates($admin);
            $this->createCalls($admin, $team, $customers);
            $this->createMeetings($admin, $team, $customers);
        });
    }

    /**
     * @param  Collection<int, User>  $team
     * @return Collection<int, Customer>
     */
    private function createCustomers(User $admin, Collection $team): Collection
    {
        $won = Lead::where('company_id', $admin->company_id)
            ->where('status', LeadStatus::Won)->orderBy('id')->limit(self::CONVERTED)->get();
        $sales = $team->where('role.value', 'sales')->values();
        $customers = collect();

        foreach ($won as $lead) {
            $owner = $lead->assigned_to ?? $admin->id;
            $customer = $this->makeCustomer($admin, $owner, [
                'name' => $lead->name, 'email' => $lead->email, 'phone' => $lead->phone,
            ], $lead->updated_at);
            $customer->forceFill(['lead_id' => $lead->id])->save();

            // The same change LeadConversionService makes: the lead is closed out and linked.
            $lead->forceFill(['status' => LeadStatus::Converted, 'customer_id' => $customer->id])->save();
            (new ActivityLog())->forceFill([
                'company_id' => $admin->company_id, 'lead_id' => $lead->id, 'customer_id' => $customer->id,
                'user_id' => $owner, 'type' => ActivityLog::CONVERTED,
                'properties' => ['customer_name' => $customer->name], 'created_at' => $customer->created_at,
            ])->save();

            $customers->push($customer);
        }

        for ($i = $customers->count(); $i < self::CUSTOMERS; $i++) {
            $owner = $sales->isEmpty() ? $admin->id : $sales[$i % $sales->count()]->id;
            $customers->push($this->makeCustomer($admin, $owner, [
                'name' => fake()->name(), 'email' => fake()->unique()->safeEmail(), 'phone' => '9'.fake()->numerify('#########'),
            ], $this->between(now()->subMonths(6), now()->subDays(2))));
        }

        return $customers;
    }

    /**
     * @param  array{name: string, email: ?string, phone: ?string}  $person
     */
    private function makeCustomer(User $admin, int $ownerId, array $person, CarbonInterface $createdAt): Customer
    {
        $customer = new Customer($person + [
            'company_name' => fake()->company(),
            'city' => fake()->randomElement(['Chennai', 'Bengaluru', 'Mumbai', 'Hyderabad', 'Pune', 'Kochi', 'Delhi']),
            'tags' => fake()->randomElements(['vip', 'retail', 'b2b', 'referral', 'renewal'], fake()->numberBetween(0, 2)),
            'status' => fake()->boolean(90) ? CustomerStatus::Active : CustomerStatus::Inactive,
        ]);
        $customer->forceFill([
            'company_id' => $admin->company_id, 'owner_id' => $ownerId,
            'created_at' => $createdAt, 'updated_at' => $createdAt,
        ])->save();

        $this->contact($customer, $person['name'], $person['email'], $person['phone'], 'Owner', true);

        // Some customers have a second contact, so the contacts tab and WhatsApp buttons have variety.
        if (fake()->boolean(40)) {
            $this->contact($customer, fake()->name(), fake()->unique()->safeEmail(), '9'.fake()->numerify('#########'), 'Accounts', false);
        }

        return $customer;
    }

    private function contact(Customer $customer, string $name, ?string $email, ?string $phone, string $role, bool $primary): void
    {
        $contact = new CustomerContact(['name' => $name, 'designation' => $role, 'email' => $email, 'phone' => $phone, 'is_primary' => $primary]);
        $contact->company_id = $customer->company_id;
        $customer->contacts()->save($contact);
    }

    /**
     * Each customer gets 1-3 deals. Won deals are paid in instalments: some paid,
     * some pending, some overdue, so every payment status and the dashboard cards have data.
     *
     * @param  Collection<int, Customer>  $customers
     */
    private function createDealsAndPayments(Collection $customers): void
    {
        foreach ($customers as $index => $customer) {
            $count = $customer->lead_id ? 1 : fake()->numberBetween(1, 3);
            $count = $index % 4 === 0 ? $count + 1 : $count;

            for ($n = 0; $n < $count; $n++) {
                $status = $this->dealStatus($n, $index);
                $amount = fake()->numberBetween(20, 400) * 1000;
                $closedAt = $this->between($customer->created_at, now());

                $deal = new Deal([
                    'title' => fake()->randomElement(self::DEALS), 'amount' => $amount, 'status' => $status,
                    'expected_close_date' => today()->addDays(fake()->numberBetween(5, 60)),
                    // A few renewals fall inside the next 7 days, for the reminder command.
                    'renewal_date' => $status === DealStatus::Won && $index % 6 === 0 ? today()->addDays(($index % 5) + 1) : null,
                ]);
                $deal->forceFill([
                    'company_id' => $customer->company_id, 'customer_id' => $customer->id, 'owner_id' => $customer->owner_id,
                    'closed_at' => $status === DealStatus::Open ? null : $closedAt,
                    'created_at' => $customer->created_at, 'updated_at' => $customer->created_at,
                ])->save();

                if ($status === DealStatus::Won) {
                    $this->createPayments($deal, $index + $n);
                }
            }
        }
    }

    private function dealStatus(int $n, int $index): DealStatus
    {
        // A converted customer's first deal is always won, as LeadConversionService makes it.
        if ($n === 0) {
            return DealStatus::Won;
        }

        return [DealStatus::Open, DealStatus::Won, DealStatus::Lost][($index + $n) % 3];
    }

    private function createPayments(Deal $deal, int $seed): void
    {
        $parts = [2, 3, 1][$seed % 3];
        $each = round((float) $deal->amount / $parts, 2);

        for ($k = 0; $k < $parts; $k++) {
            // First instalments are paid; later ones are overdue or still to come.
            [$status, $due, $paidOn] = match (true) {
                $k === 0 && $seed % 5 !== 4 => [PaymentStatus::Paid, today()->subDays(fake()->numberBetween(1, 40)), null],
                ($seed + $k) % 3 === 0 => [PaymentStatus::Overdue, today()->subDays(fake()->numberBetween(2, 30)), null],
                default => [PaymentStatus::Pending, today()->addDays(fake()->numberBetween(3, 45)), null],
            };
            // Every third paid payment landed this month, so "revenue this month" is never zero.
            $paidOn = $status === PaymentStatus::Paid ? ($seed % 3 === 0 ? today()->subDays($seed % max(1, today()->day)) : $due) : null;

            $payment = new Payment([
                'amount' => $each, 'due_date' => $due, 'paid_on' => $paidOn, 'status' => $status,
                'method' => $status === PaymentStatus::Paid ? fake()->randomElement(PaymentMethod::cases())->value : null,
                'reference' => $status === PaymentStatus::Paid ? strtoupper(Str::random(10)) : null,
            ]);
            $payment->company_id = $deal->company_id;
            $deal->payments()->save($payment); // the observer recalculates lifetime_value
        }
    }

    private function createTemplates(User $admin): void
    {
        foreach (self::TEMPLATES as $name => $body) {
            $template = new WhatsappTemplate(['name' => $name, 'body' => $body]);
            $template->company_id = $admin->company_id;
            $template->save();
        }
    }

    /**
     * @param  Collection<int, User>  $team
     * @param  Collection<int, Customer>  $customers
     */
    private function createCalls(User $admin, Collection $team, Collection $customers): void
    {
        $leads = Lead::where('company_id', $admin->company_id)->whereNotNull('phone')->limit(30)->get();
        $outcomes = CallOutcome::cases();

        for ($i = 0; $i < self::CALLS; $i++) {
            // Cycling spreads calls over the 30-day chart window; the first few are today.
            $subject = $i % 3 === 0 ? $leads[$i % max(1, $leads->count())] ?? $customers[$i % $customers->count()] : $customers[$i % $customers->count()];
            $user = $subject instanceof Customer ? $subject->owner_id : ($subject->assigned_to ?? $admin->id);
            $channel = match ($i % 6) {
                4 => CallChannel::Whatsapp,
                5 => CallChannel::Video,
                default => CallChannel::Phone,
            };

            $this->forceCreate(new CallLog(), [
                'company_id' => $admin->company_id,
                'user_id' => $user,
                'callable_type' => $subject->getMorphClass(),
                'callable_id' => $subject->id,
                'phone' => PhoneNumber::e164($subject->phone),
                'channel' => $channel,
                'direction' => $i % 7 === 0 ? CallDirection::Incoming : CallDirection::Outgoing,
                'outcome' => $channel === CallChannel::Phone ? $outcomes[$i % count($outcomes)] : null,
                'duration_seconds' => $channel === CallChannel::Phone ? fake()->numberBetween(20, 900) : null,
                'notes' => $i % 4 === 0 ? 'Discussed pricing and next steps.' : null,
                'started_at' => $i < 6 ? now()->subHours($i)->min(now()) : $this->between(now()->subDays(29), now()->subHour()),
            ]);
        }
    }

    /**
     * @param  Collection<int, User>  $team
     * @param  Collection<int, Customer>  $customers
     */
    private function createMeetings(User $admin, Collection $team, Collection $customers): void
    {
        foreach ($customers->take(12) as $i => $customer) {
            // Alternate past (completed or cancelled) and upcoming meetings.
            $past = $i % 3 === 0;

            $this->forceCreate(new Meeting(), [
                'company_id' => $admin->company_id,
                'user_id' => $customer->owner_id,
                'meetable_type' => $customer->getMorphClass(),
                'meetable_id' => $customer->id,
                'title' => fake()->randomElement(self::MEETINGS),
                'scheduled_at' => $past
                    ? now()->subDays(fake()->numberBetween(1, 20))->setTime(11, 0)
                    : now()->addDays(fake()->numberBetween(1, 14))->setTime(fake()->numberBetween(10, 17), 30),
                'duration_minutes' => fake()->randomElement([15, 30, 45, 60]),
                'meeting_link' => 'https://meet.jit.si/ClientNest-'.Str::random(32),
                'status' => $past ? ($i % 6 === 0 ? MeetingStatus::Completed : MeetingStatus::Cancelled) : MeetingStatus::Scheduled,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function forceCreate(Model $model, array $attributes): void
    {
        $model->forceFill($attributes)->save();
    }

    private function between(CarbonInterface $from, CarbonInterface $to): CarbonInterface
    {
        return $from->copy()->addSeconds(random_int(0, max(0, (int) $from->diffInSeconds($to))));
    }
}
