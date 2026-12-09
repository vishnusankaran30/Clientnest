<?php

namespace Database\Seeders;

use App\Support\Demo;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Note;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * One demo company: an admin, three sales users and 100 leads with history.
 *
 * forceFill() is used because company_id, role, assigned_to and the timestamps are
 * deliberately not mass assignable. That protects web requests, not our own seeder.
 */
class DemoSeeder extends Seeder
{
    public const ADMIN_EMAIL = 'demo@clientnest.test';

    public const PASSWORD = 'Demo@1234';

    private const LEADS = 100;

    private const NOTES = [
        'Called and explained our packages. Asked for a written quote.',
        'Prefers to be contacted after 6 pm.',
        'Budget is flexible if we can finish before next month.',
        'Sent the brochure by email.',
        'Comparing us with another vendor. Follow up soon.',
        'Visited the site and took measurements.',
        'Decision maker is travelling this week.',
        'Asked about a discount for a larger order.',
    ];

    private const TASKS = [
        'Call to confirm requirements',
        'Send the revised quote',
        'Schedule a site visit',
        'Check on the decision',
        'Share reference projects',
    ];

    public function run(): void
    {
        // A password printed in the README must never exist on a live site (unless
        // this is the public demo, DEMO_MODE=true).
        if (app()->isProduction() && ! Demo::enabled()) {
            $this->command?->warn('Demo data is not seeded in production.');

            return;
        }

        // All or nothing: a half-seeded database is confusing.
        DB::transaction(function () {
            $admin = User::where('email', self::ADMIN_EMAIL)->first()
                ?? $this->createUser(Company::create(['name' => 'ClientNest Demo Co']), 'Demo Admin', self::ADMIN_EMAIL, UserRole::Admin);

            // Safe to run twice: never add a second batch of leads.
            if ($admin->company->leads()->withTrashed()->exists()) {
                $this->command?->info('The demo company already has leads. Nothing added.');

                return;
            }

            $sales = collect(['Priya Sharma', 'Arjun Nair', 'Meera Iyer'])->map(
                fn (string $name, int $i) => User::where('email', $email = 'sales'.($i + 1).'@clientnest.test')->first()
                    ?? $this->createUser($admin->company, $name, $email, UserRole::Sales),
            );

            $this->createLeads($admin, $sales);
        });
    }

    private function createUser(Company $company, string $name, string $email, UserRole $role): User
    {
        $user = (new User())->forceFill([
            'company_id' => $company->id,
            'name' => $name,
            'email' => $email,
            'password' => Hash::make((string) config('demo.password', self::PASSWORD)),
            'role' => $role,
            'email_verified_at' => now(),
        ]);
        $user->save();

        return $user;
    }

    /**
     * @param  Collection<int, User>  $sales
     */
    private function createLeads(User $admin, Collection $sales): void
    {
        $statuses = LeadStatus::selectable();
        $sources = LeadSource::cases();

        for ($i = 0; $i < self::LEADS; $i++) {
            // The first 12 arrived this week, the rest over the last six months.
            $createdAt = $this->between($i < 12 ? now()->startOfWeek() : now()->subMonths(6), now());

            // Cycling guarantees every status and source appears.
            $status = $statuses[$i % count($statuses)];
            $owner = $i % 10 === 9 ? null : $sales[intdiv($i, count($statuses)) % $sales->count()];

            $lead = (new Lead())->forceFill([
                'company_id' => $admin->company_id,
                'assigned_to' => $owner?->id,
                'name' => fake()->name(),
                'email' => fake()->unique()->safeEmail(),
                'phone' => '9'.fake()->unique()->numerify('#########'),
                'source' => $sources[intdiv($i, 3) % count($sources)],
                'status' => $status,
                'value' => fake()->numberBetween(10, 500) * 1000,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
            $lead->save();

            $author = $owner ?? $admin;
            $this->addHistory($lead, $author, $createdAt);
            $this->addNotes($lead, $author, $createdAt);
            $this->addFollowUp($lead, $author, $i, $createdAt);
        }
    }

    /** A lead past "new" gets the status change that put it there. */
    private function addHistory(Lead $lead, User $author, CarbonInterface $createdAt): void
    {
        if ($lead->status === LeadStatus::New) {
            return;
        }

        (new ActivityLog())->forceFill([
            'company_id' => $lead->company_id,
            'lead_id' => $lead->id,
            'user_id' => $author->id,
            'type' => ActivityLog::STATUS_CHANGED,
            'properties' => ['from' => LeadStatus::New->value, 'to' => $lead->status->value],
            'created_at' => $this->between($createdAt, now()),
        ])->save();
    }

    private function addNotes(Lead $lead, User $author, CarbonInterface $createdAt): void
    {
        foreach (fake()->randomElements(self::NOTES, fake()->numberBetween(0, 2)) as $body) {
            $at = $this->between($createdAt, now());

            (new Note())->forceFill([
                'company_id' => $lead->company_id,
                'notable_type' => $lead->getMorphClass(),
                'notable_id' => $lead->id,
                'user_id' => $author->id,
                'body' => $body,
                'created_at' => $at,
                'updated_at' => $at,
            ])->save();
        }
    }

    /**
     * Open leads get overdue, due-today and upcoming follow-ups in turn, so both
     * dashboard widgets have content. Closed leads get a completed one.
     */
    private function addFollowUp(Lead $lead, User $author, int $i, CarbonInterface $createdAt): void
    {
        $closed = in_array($lead->status, [LeadStatus::Won, LeadStatus::Lost], true);

        $dueAt = $closed
            ? $this->between($createdAt, now())
            : match ($i % 4) {
                0 => today()->subDays(fake()->numberBetween(1, 10))->setTime(11, 0),
                1 => today()->setTime(fake()->numberBetween(9, 18), 0),
                default => today()->addDays(fake()->numberBetween(1, 14))->setTime(15, 0),
            };

        (new FollowUp())->forceFill([
            'company_id' => $lead->company_id,
            'followable_type' => $lead->getMorphClass(),
            'followable_id' => $lead->id,
            'user_id' => $author->id,
            'title' => fake()->randomElement(self::TASKS),
            'due_at' => $dueAt,
            'completed_at' => $closed ? $dueAt : null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ])->save();
    }

    /** A random moment from $from to $to. */
    private function between(CarbonInterface $from, CarbonInterface $to): CarbonInterface
    {
        return $from->copy()->addSeconds(random_int(0, max(0, (int) $from->diffInSeconds($to))));
    }
}
