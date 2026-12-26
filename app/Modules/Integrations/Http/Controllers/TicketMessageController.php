<?php

namespace App\Modules\Integrations\Http\Controllers;

use App\Modules\Integrations\Http\Resources\MessageResource;
use App\Modules\Tickets\Actions\ReplyAsCustomer;
use App\Modules\Tickets\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Adds what the customer wrote somewhere else, such as in a contact form.
 * Replies from the team are always written by a person in the app.
 */
class TicketMessageController
{
    public function store(Request $request, int $number, ReplyAsCustomer $reply): JsonResponse
    {
        $body = $request->validate([
            'data.type' => 'required|in:messages',
            'data.attributes.body' => 'required|string|max:10000',
        ])['data']['attributes']['body'];

        $ticket = Ticket::query()->with('customer')->where('number', $number)->firstOrFail();

        return new MessageResource($reply->handle($ticket->customer, $ticket->id, $body))
            ->response($request)
            ->setStatusCode(201);
    }
}
