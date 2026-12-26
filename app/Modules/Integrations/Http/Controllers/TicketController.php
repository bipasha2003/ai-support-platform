<?php

namespace App\Modules\Integrations\Http\Controllers;

use App\Modules\Integrations\Http\Resources\TicketResource;
use App\Modules\Integrations\Support\ApiCaller;
use App\Modules\Tickets\Actions\OpenTicket;
use App\Modules\Tickets\Actions\UpdateTicket;
use App\Modules\Tickets\Enums\TicketPriority;
use App\Modules\Tickets\Enums\TicketStatus;
use App\Modules\Tickets\Models\Customer;
use App\Modules\Tickets\Models\Ticket;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use UnexpectedValueException;

class TicketController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'filter' => 'array:status,customer_email',
            'filter.status' => [Rule::enum(TicketStatus::class)],
            'filter.customer_email' => 'string|email',
            'page' => 'array:size,cursor',
            'page.size' => 'integer|between:1,100',
            'page.cursor' => 'string',
        ]);

        $size = $request->integer('page.size', 25);

        try {
            $tickets = Ticket::query()
                ->with($this->relations($request))
                ->when($request->input('filter.status'), fn ($query, $status) => $query->where('status', $status))
                ->when($request->input('filter.customer_email'), fn ($query, $email) => $query->whereRelation('customer', 'email', Str::lower($email)))
                ->orderByDesc('id')
                ->cursorPaginate($size, cursorName: 'page[cursor]', cursor: $request->input('page.cursor'))
                ->appends(array_filter([
                    'page[size]' => $size,
                    'filter' => $request->input('filter'),
                    'include' => $request->input('include'),
                    'fields' => $request->input('fields'),
                ]));
        } catch (UnexpectedValueException) {
            throw ValidationException::withMessages(['page.cursor' => __('This cursor is not valid. Use the one from the links.')]);
        }

        return TicketResource::collection($tickets);
    }

    public function show(Request $request, int $number): TicketResource
    {
        return new TicketResource($this->find($request, $number));
    }

    public function store(Request $request, OpenTicket $open): JsonResponse
    {
        $attributes = $request->validate([
            'data.type' => 'required|in:tickets',
            'data.attributes.subject' => 'required|string|max:150',
            'data.attributes.body' => 'required|string|max:10000',
            'data.attributes.customer_email' => 'required|string|email|max:255',
            'data.attributes.customer_name' => 'nullable|string|max:100',
        ])['data']['attributes'];

        $ticket = DB::transaction(function () use ($attributes, $open): Ticket {
            $customer = Customer::query()->firstOrCreate(
                ['email' => Str::lower($attributes['customer_email'])],
                ['name' => $attributes['customer_name'] ?? null],
            );

            return $open->handle($customer, $attributes['subject'], $attributes['body']);
        });

        return new TicketResource($this->find($request, $ticket->number))
            ->response($request)
            ->setStatusCode(201)
            ->header('Location', route('api.tickets.show', $ticket->number));
    }

    public function update(Request $request, int $number, UpdateTicket $update): TicketResource
    {
        $changes = $request->validate([
            'data.type' => 'required|in:tickets',
            'data.id' => ['required', Rule::in([(string) $number])],
            'data.attributes' => 'required|array:status,priority',
            'data.attributes.status' => [Rule::enum(TicketStatus::class)],
            'data.attributes.priority' => [Rule::enum(TicketPriority::class)],
        ])['data']['attributes'];

        $ticket = $this->find($request, $number);
        $actor = __('API (:token)', ['token' => ApiCaller::token($request)?->name]);

        // Both changes happen, or neither.
        DB::transaction(function () use ($changes, $ticket, $update, $actor): void {
            if (isset($changes['priority'])) {
                $update->priority($ticket->id, TicketPriority::from($changes['priority']), $actor);
            }

            if (isset($changes['status'])) {
                $update->status($ticket->id, TicketStatus::from($changes['status']), $actor);
            }
        });

        return new TicketResource($this->find($request, $number));
    }

    private function find(Request $request, int $number): Ticket
    {
        return Ticket::query()->with($this->relations($request))->where('number', $number)->firstOrFail();
    }

    /**
     * Load what the answer needs in one go, instead of once per ticket.
     *
     * @return array<int|string, mixed>
     */
    private function relations(Request $request): array
    {
        $wantsMessages = in_array('messages', explode(',', $request->string('include')->toString()), true);

        return [
            'customer',
            'assignee.user',
            ...($wantsMessages ? ['messages' => fn (Relation $messages) => $messages->getQuery()->orderBy('id')] : []),
        ];
    }
}
