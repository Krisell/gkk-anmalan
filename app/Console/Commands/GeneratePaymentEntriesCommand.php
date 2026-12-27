<?php

namespace App\Console\Commands;

use App\MembershipFee;
use App\Models\Competition;
use App\Models\User;
use App\SSFLicense;
use Illuminate\Console\Command;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\select;

class GeneratePaymentEntriesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gkk:generate-payment-entries';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $year = select(
            label: 'Välj år för avgift',
            options: [(string) (now()->year + 1), (string) (now()->year), (string) (now()->year - 1)],
        );

        $type = select(
            label: 'Välj typ av avgift',
            options: [
                'MEMBERSHIP' => 'Medlemsavgift',
                'SSFLICENSE' => 'Tävlingslicens',
            ],
        );

        $handlers = [
            'MEMBERSHIP' => 'generateMembershipPayments',
            'SSFLICENSE' => 'generateLicensePayments',
        ];

        if (! \array_key_exists($type, $handlers)) {
            $this->error('Invalid payment type.');
            exit;
        }

        $this->{$handlers[$type]}($year);
    }

    private function generateLicensePayments($year)
    {
        // Find users registered to competitions in the selected year but without a generated payment entry.
        $yearCompetitions = Competition::whereBetween('date', ["{$year}-01-01", "{$year}-12-31"])->get();
        $registeredUserIds = $yearCompetitions->flatMap(function ($competition) {
            return $competition->registrations->where('status', true)->pluck('user_id');
        })->unique();

        $registeredUsers = User::whereIn('id', $registeredUserIds)->get();
        $missingLicensesUsers = $registeredUsers->filter(fn ($user) => ! $user->payments()->where('type', 'SSFLICENSE')->where('year', $year)->exists());

        if ($missingLicensesUsers->count() === 0) {
            $this->info('No users found that need license payments.');

            return;
        }

        $target = select(
            label: 'Välj målgrupp',
            options: [
                'SINGLE' => 'Enskild medlem',
                'ALL' => "Alla ({$missingLicensesUsers->count()} användare)",
            ],
        );

        if ($target === 'SINGLE') {
            $users = $this->getSingleUserFromCollection($missingLicensesUsers);
        } else {
            $users = $missingLicensesUsers;
        }

        $confirmed = confirm("{$users->count()} license payments will be created. Do you want to continue?");

        if (! $confirmed) {
            return;
        }

        foreach ($users as $user) {
            SSFLicense::createFor($user, $year);
        }

        $this->info("{$users->count()} license payments created successfully.");
    }

    private function generateMembershipPayments($year)
    {
        $target = select(
            label: 'Välj målgrupp',
            options: [
                'SINGLE' => 'Enskild medlem',
                'MULTIPLE' => 'Flera på en gång',
            ],
        );

        $users = $target === 'SINGLE' ? $this->getSingleUser() : $this->getMultipleUsers($year);

        $count = 0;

        foreach ($users as $user) {
            if ($user->payments()->where('type', 'MEMBERSHIP')->where('year', $year)->exists()) {
                continue;
            }

            if ($user->is_honorary_member) {
                $this->info("{$user->email} is an honorary member so no payment was created.");

                continue;
            }

            if ($user->inactivated_at) {
                continue;
            }

            // The fee depends on the member's age
            if ($user->birth_year === null) {
                $this->warn("{$user->email} has no birth year so no payment was created.");

                continue;
            }

            $count++;

            MembershipFee::createFor($user, $year);
        }

        $this->info("{$count} membership payments created successfully.");
    }

    private function getMultipleUsers($year)
    {
        $take = $this->ask('Hur många användare vill du hämta?');

        return User::where('inactivated_at', null)->whereNotExists(function ($query) use ($year) {
            $query->select('id')
                ->from('payments')
                ->whereColumn('payments.user_id', 'users.id')
                ->where('payments.type', 'MEMBERSHIP')
                ->where('payments.year', $year);
        })->take($take)->get();
    }

    private function getSingleUser()
    {
        $search = $this->ask('Sök efter användare');

        $users = User::where('email', 'like', "%{$search}%")->get();

        if ($users->count() === 0) {
            $this->error('No users found.');
            exit;
        }

        $email = select(
            label: 'Välj användare',
            options: $users->map(fn ($user) => $user->email)->toArray(),
        );

        return $users->where('email', $email);
    }

    private function getSingleUserFromCollection($users)
    {
        $email = select(
            label: 'Välj användare',
            options: $users->map(fn ($user) => $user->email)->values()->toArray(),
        );

        $filteredUsers = $users->where('email', \trim($email));

        if ($filteredUsers->count() === 0) {
            $this->error("Could not find user with email: '{$email}'");
            $this->error('Available emails: '.$users->pluck('email')->implode(', '));
            exit;
        }

        return $filteredUsers;
    }
}
