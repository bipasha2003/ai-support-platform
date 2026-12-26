<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Knowledge\Actions\SaveArticle;
use App\Modules\Knowledge\Models\Article;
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
            $this->article('Returns and refunds', "You can return shoes within 15 days of delivery. They must be unworn and in the original box.\n\nReturns are free. Open your order, choose \"Return\" and print the label.\n\nWe refund you to the original payment method within 5 working days after the shoes reach our warehouse.");
            $this->article('Delivery times', "Standard delivery takes 3 to 5 working days. Express delivery takes 1 to 2 working days and costs 99 rupees.\n\nYou get a tracking link by email when your order ships. If tracking has not changed for 3 working days, contact us and we will check with the courier.");
            $this->article('Exchanging for another size', "You can exchange shoes for another size within 15 days of delivery, if that size is in stock. The exchange is free.\n\nOpen your order, choose \"Exchange\" and pick the new size. We ship it when the courier collects the old pair.");

            if (Ticket::query()->exists()) {
                return;
            }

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
            $this->article('Missing or damaged items', 'Tell us within 24 hours of delivery if something is missing or damaged. We refund the item to your GreenGrocer wallet the same day.');

            if (Ticket::query()->exists()) {
                return;
            }

            $this->ticket('rahul@example.test', 'Rahul Verma', 'Missing item', 'The tomatoes were missing from my delivery today.');
        });
    }

    /**
     * @param  list<array{string, string, Role}>  $members
     * @param  Closure(): void  $addContent
     */
    private function company(CurrentOrganization $current, string $name, array $members, Closure $addContent): void
    {
        $organization = Organization::query()->firstOrCreate(['slug' => str($name)->slug()->toString()], ['name' => $name]);

        $current->runFor($organization, function () use ($members, $addContent): void {
            foreach ($members as [$memberName, $email, $role]) {
                $user = User::query()->firstWhere('email', $email)
                    ?? User::factory()->create(['name' => $memberName, 'email' => $email]);

                Membership::query()->firstOrCreate(['user_id' => $user->id], ['role' => $role]);
            }

            $addContent();
        });
    }

    private function article(string $title, string $body): void
    {
        if (Article::query()->where('title', $title)->doesntExist()) {
            app(SaveArticle::class)->handle(null, $title, $body, publish: true);
        }
    }

    private function ticket(string $email, string $name, string $subject, string $body): Ticket
    {
        $customer = Customer::query()->firstOrCreate(['email' => $email], ['name' => $name]);

        return app(OpenTicket::class)->handle($customer, $subject, $body);
    }
}
