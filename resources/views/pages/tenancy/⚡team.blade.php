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

<section class="space-y-5">
    <x-ui.page-header :title="__('Team')">{{ __('Agents answer tickets. Admins also manage the team and settings.') }}</x-ui.page-header>

    @can('manageMembers', $this->organization)
        <x-ui.panel>
            <form wire:submit="invite" class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_10rem_auto] sm:items-start">
                <x-ui.input wire:model="email" type="email" :label="__('Invite by email')" required placeholder="name@example.com" />
                <x-ui.select wire:model="role" :label="__('Role')">
                    @foreach (Role::cases() as $option)
                        <option value="{{ $option->value }}">{{ $option->label() }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.button variant="primary" type="submit" class="sm:mt-6.5">{{ __('Send invitation') }}</x-ui.button>
            </form>
        </x-ui.panel>
    @endcan

    <ul class="divide-y divide-line border-y border-line">
        @foreach ($this->memberships as $membership)
            <li wire:key="member-{{ $membership->id }}" class="flex items-center gap-3 py-2.5">
                <x-ui.avatar :name="$membership->user->name" />
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium">{{ $membership->user->name }}</p>
                    <p class="truncate text-sm text-muted">{{ $membership->user->email }}</p>
                </div>
                <span class="text-sm text-muted">{{ $membership->role->label() }}</span>
                @can('manageMembers', $this->organization)
                    <x-ui.menu :label="__('Manage :name', ['name' => $membership->user->name])" align="end">
                        <x-slot:trigger>
                            <button type="button" class="grid size-9 max-sm:size-11 cursor-pointer place-content-center rounded-md hover:bg-subtle" aria-label="{{ __('Manage :name', ['name' => $membership->user->name]) }}">
                                <flux:icon name="ellipsis-horizontal" />
                            </button>
                        </x-slot:trigger>
                        @foreach (Role::cases() as $option)
                            @if ($option !== $membership->role)
                                <x-ui.menu-item wire:click="changeRole({{ $membership->id }}, '{{ $option->value }}')">{{ __('Change role to :role', ['role' => $option->label()]) }}</x-ui.menu-item>
                            @endif
                        @endforeach
                        <x-ui.menu-item danger wire:click="remove({{ $membership->id }})" :wire:confirm="__('Remove this person from the team?')">{{ __('Remove from team') }}</x-ui.menu-item>
                    </x-ui.menu>
                @endcan
            </li>
        @endforeach

        @can('manageMembers', $this->organization)
            @foreach ($this->invitations as $invitation)
                <li wire:key="invitation-{{ $invitation->id }}" class="flex items-center gap-3 py-2.5">
                    <span class="grid size-8 shrink-0 place-content-center rounded-full border border-line text-muted"><flux:icon name="envelope" variant="mini" class="size-4" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ $invitation->email }}</p>
                        <p class="text-sm text-muted">{{ $invitation->isUsable() ? __('Invited, expires :when', ['when' => $invitation->expires_at->isoFormat('D MMM')]) : __('Invitation expired') }}</p>
                    </div>
                    <span class="text-sm text-muted">{{ $invitation->role->label() }}</span>
                    <x-ui.button size="sm" variant="quiet" wire:click="cancelInvitation({{ $invitation->id }})">{{ __('Cancel') }}</x-ui.button>
                </li>
            @endforeach
        @endcan
    </ul>
</section>
