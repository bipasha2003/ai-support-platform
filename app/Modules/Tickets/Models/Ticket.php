<?php

namespace App\Modules\Tickets\Models;

use App\Modules\Tenancy\Models\Concerns\BelongsToOrganization;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tickets\Enums\TicketEventType;
use App\Modules\Tickets\Enums\TicketPriority;
use App\Modules\Tickets\Enums\TicketStatus;
use App\Modules\Tickets\Events\TicketStatusChanged;
use App\Modules\Tickets\Exceptions\TicketRuleViolation;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property int $customer_id
 * @property int|null $assigned_membership_id
 * @property int $number
 * @property string $subject
 * @property TicketStatus $status
 * @property TicketPriority $priority
 * @property Carbon $last_message_at
 * @property Carbon|null $first_response_due_at
 * @property Carbon|null $first_responded_at
 * @property Carbon|null $escalated_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Customer $customer
 * @property-read Membership|null $assignee
 */
#[Fillable(['customer_id', 'assigned_membership_id', 'number', 'subject', 'status', 'priority', 'last_message_at', 'first_response_due_at', 'first_responded_at', 'escalated_at'])]
class Ticket extends Model
{
    use BelongsToOrganization;

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Membership, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'assigned_membership_id');
    }

    /** @return HasMany<TicketMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class);
    }

    /** @return HasMany<TicketEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(TicketEvent::class);
    }

    /**
     * Open tickets past their first-reply deadline that nobody was told about yet.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOverdue(Builder $query): void
    {
        $query->where('status', TicketStatus::Open)
            ->whereNull('first_responded_at')
            ->whereNull('escalated_at')
            ->where('first_response_due_at', '<', now());
    }

    public function isAwaitingFirstReply(): bool
    {
        return $this->status === TicketStatus::Open
            && $this->first_responded_at === null
            && $this->first_response_due_at !== null;
    }

    /**
     * Every status change goes through here, so the rules and history always apply.
     */
    public function moveTo(TicketStatus $next, string $actorName): void
    {
        if ($this->status === $next) {
            return;
        }

        if (! $this->status->canBecome($next)) {
            throw TicketRuleViolation::invalidStatusChange($this->status, $next);
        }

        $previous = $this->status;
        $this->update(['status' => $next]);
        $this->record(TicketEventType::StatusChanged, $actorName, ['from' => $previous->value, 'to' => $next->value]);

        TicketStatusChanged::dispatch($this->id, $previous, $next);
    }

    /**
     * A null actor means the system assigned the ticket.
     */
    public function assignTo(?Membership $member, ?string $actorName): void
    {
        if ($this->assigned_membership_id === $member?->id) {
            return;
        }

        $this->update(['assigned_membership_id' => $member?->id]);

        $member === null
            ? $this->record(TicketEventType::Unassigned, $actorName)
            : $this->record(TicketEventType::Assigned, $actorName, ['to' => $member->user->name]);
    }

    /** @param array<string, string> $data */
    public function record(TicketEventType $type, ?string $actorName, array $data = []): void
    {
        $this->events()->create(['type' => $type, 'actor_name' => $actorName, 'data' => $data]);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'priority' => TicketPriority::class,
            'last_message_at' => 'datetime',
            'first_response_due_at' => 'datetime',
            'first_responded_at' => 'datetime',
            'escalated_at' => 'datetime',
        ];
    }
}
