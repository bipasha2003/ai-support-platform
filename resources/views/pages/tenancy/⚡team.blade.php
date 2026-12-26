<?php

use App\Modules\Tenancy\Actions\ChangeMemberRole;
use App\Modules\Tenancy\Actions\InviteMember;
use App\Modules\Tenancy\Actions\RemoveMember;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Exceptions\TenancyRuleViolation;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Team')] class extends Component {
    public string $email = '';
    public string $role = 'agent';

    #[Computed]
    public function organization(): Organization
    {
        return app(CurrentOrganization::class)->get();
    }

    /** @return Collection<int, Membership> */
    #[Computed]
    public function memberships(): Collection
    {
        return Membership::query()->with('user')->oldest('id')->get();
    }

    /** @return Collection<int, Invitation> */
    #[Computed]
    public function invitations(): Collection
    {
        return Invitation::query()->unaccepted()->latest('id')->get();
    }

    public function invite(InviteMember $invite): void
    {
        $this->authorize('manageMembers', $this->organization);

        $this->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'role' => ['required', Rule::enum(Role::class)],
        ]);

        // Stops one company from sending unlimited email.
        $key = 'invitations:'.$this->organization->id;

        if (RateLimiter::tooManyAttempts($key, maxAttempts: 20)) {
            $this->addError('email', __('Too many invitations. Please try again in an hour.'));

            return;
        }

        try {
            $invite->handle(Auth::user(), $this->email, Role::from($this->role));
        } catch (TenancyRuleViolation $violation) {
            $this->addError('email', $violation->getMessage());

            return;
        }

        RateLimiter::hit($key, decaySeconds: 3600);

        $this->reset('email', 'role');
        Flux::toast(variant: 'success', text: __('Invitation sent.'));
    }

    public function cancelInvitation(int $invitationId): void
    {
        $this->authorize('manageMembers', $this->organization);

        Invitation::query()->unaccepted()->findOrFail($invitationId)->delete();
    }

    public function changeRole(int $membershipId, string $role, ChangeMemberRole $change): void
    {
        $this->authorize('manageMembers', $this->organization);

        $newRole = Role::tryFrom($role) ?? abort(422);

        $this->attempt(fn () => $change->handle($membershipId, $newRole));
    }

    public function remove(int $membershipId, RemoveMember $remove): void
    {
        $this->authorize('manageMembers', $this->organization);

        $this->attempt(fn () => $remove->handle($membershipId));

        if (Auth::user()->roleIn($this->organization) === null) {
            $this->redirectRoute('dashboard');
        }
    }

    private function attempt(Closure $action): void
    {
        try {
            $action();
        } catch (TenancyRuleViolation $violation) {
            Flux::toast(variant: 'danger', text: $violation->getMessage());
        }

        unset($this->memberships);
    }
}; ?>

<section class="max-w-3xl space-y-8">
    <div>
        <flux:heading size="xl" level="1">{{ __('Team') }}</flux:heading>
        <flux:subheading>{{ __('Admins manage the team. Agents answer tickets.') }}</flux:subheading>
    </div>

    @can('manageMembers', $this->organization)
        <form wire:submit="invite" class="flex flex-col gap-4 sm:flex-row sm:items-start">
            <flux:field class="flex-1">
                <flux:label>{{ __('Invite by email') }}</flux:label>
                <flux:input wire:model="email" type="email" required placeholder="name@example.com" />
                <flux:error name="email" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Role') }}</flux:label>
                <flux:select wire:model="role">
                    @foreach (Role::cases() as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="role" />
            </flux:field>

            <flux:button variant="primary" type="submit" class="sm:mt-6.5">{{ __('Send invitation') }}</flux:button>
        </form>
    @endcan

    <flux:table>
        <flux:table.columns>
            <flux:table.column>{{ __('Member') }}</flux:table.column>
            <flux:table.column>{{ __('Role') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @foreach ($this->memberships as $membership)
                <flux:table.row :key="'member-'.$membership->id">
                    <flux:table.cell>
                        <flux:heading>{{ $membership->user->name }}</flux:heading>
                        <flux:text>{{ $membership->user->email }}</flux:text>
                    </flux:table.cell>
                    <flux:table.cell>{{ $membership->role->label() }}</flux:table.cell>
                    <flux:table.cell align="end">
                        @can('manageMembers', $this->organization)
                            <flux:dropdown align="end">
                                <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" :aria-label="__('Manage :name', ['name' => $membership->user->name])" />
                                <flux:menu>
                                    @foreach (Role::cases() as $option)
                                        @if ($option !== $membership->role)
                                            <flux:menu.item wire:click="changeRole({{ $membership->id }}, '{{ $option->value }}')">
                                                {{ __('Change role to :role', ['role' => $option->label()]) }}
                                            </flux:menu.item>
                                        @endif
                                    @endforeach
                                    <flux:menu.item variant="danger" wire:click="remove({{ $membership->id }})" :wire:confirm="__('Remove this person from the team?')">
                                        {{ __('Remove from team') }}
                                    </flux:menu.item>
                                </flux:menu>
                            </flux:dropdown>
                        @endcan
                    </flux:table.cell>
                </flux:table.row>
            @endforeach

            @can('manageMembers', $this->organization)
                @foreach ($this->invitations as $invitation)
                    <flux:table.row :key="'invitation-'.$invitation->id">
                        <flux:table.cell>
                            <flux:heading>{{ $invitation->email }}</flux:heading>
                            <flux:text>
                                {{ $invitation->isUsable() ? __('Invited, expires :when', ['when' => $invitation->expires_at->isoFormat('D MMM')]) : __('Invitation expired') }}
                            </flux:text>
                        </flux:table.cell>
                        <flux:table.cell>{{ $invitation->role->label() }}</flux:table.cell>
                        <flux:table.cell align="end">
                            <flux:button size="sm" variant="ghost" wire:click="cancelInvitation({{ $invitation->id }})">{{ __('Cancel') }}</flux:button>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            @endcan
        </flux:table.rows>
    </flux:table>
</section>
