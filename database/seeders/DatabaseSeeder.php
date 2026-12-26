<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use App\Modules\Tickets\Actions\OpenTicket;
use App\Modules\Tickets\Actions\ReplyAsAgent;
use App\Modules\Tickets\Models\Customer;
use App\Modules\Tickets\Models\Ticket;
use Closure;
use Illuminate\Database\Seeder;

/**
 * Two demo companies with tickets. Safe to run more than once. Every password is "password".
 */
class DatabaseSeeder extends Seeder
{
    public function run(CurrentOrganization $current): void
    {
        $this->company($current, 'ShoeKart', [
            ['Priya Shah', 'priya@shoekart.test', Role::Admin],
            ['Arjun Rao', 'arjun@shoekart.test', Role::Agent],
        ], function (): void {
            $this->ticket('rahul@example.test', 'Rahul Verma', 'Shoes do not fit', "Hi, I bought running shoes last week and they are too small.\n\nCan I still return them after 10 days?");
            $answered = $this->ticket('sara@example.test', 'Sara Khan', 'Where is my order?', 'My order was meant to arrive on Monday. Can you check it?');

            app(ReplyAsAgent::class)->handle(
                Membership::query()->where('role', Role::Agent)->firstOrFail(),
                $answered->id,
                'Sorry about the delay. The courier now expects to deliver it tomorrow.',
                (int) $answered->messages()->max('id'),
            );
        });

        $this->company($current, 'GreenGrocer', [
            ['Meera Iyer', 'meera@greengrocer.test', Role::Admin],
        ], function (): void {
            $this->ticket('rahul@example.test', 'Rahul Verma', 'Missing item', 'The tomatoes were missing from my delivery today.');
        });
    }

    /**
     * @param  list<array{string, string, Role}>  $members
     * @param  Closure(): void  $addTickets
     */
    private function company(CurrentOrganization $current, string $name, array $members, Closure $addTickets): void
    {
        $organization = Organization::query()->firstOrCreate(['slug' => str($name)->slug()->toString()], ['name' => $name]);

        $current->runFor($organization, function () use ($members, $addTickets): void {
            foreach ($members as [$memberName, $email, $role]) {
                $user = User::query()->firstWhere('email', $email)
                    ?? User::factory()->create(['name' => $memberName, 'email' => $email]);

                Membership::query()->firstOrCreate(['user_id' => $user->id], ['role' => $role]);
            }

            if (Ticket::query()->doesntExist()) {
                $addTickets();
            }
        });
    }

    private function ticket(string $email, string $name, string $subject, string $body): Ticket
    {
        $customer = Customer::query()->firstOrCreate(['email' => $email], ['name' => $name]);

        return app(OpenTicket::class)->handle($customer, $subject, $body);
    }
}
