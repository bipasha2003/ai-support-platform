# API and webhooks

Admins create tokens and webhooks in the app under **API and webhooks**.

- Base address: `http://localhost:8000/api/v1`
- Format: [JSON:API](https://jsonapi.org)
- Limit: 120 requests per minute for each token

## Tokens

Send the token with every request. It belongs to one company, and it can only reach that company's tickets.

```shell
curl http://localhost:8000/api/v1/tickets \
  -H "Authorization: Bearer YOUR_TOKEN"
```

| Access | Allows |
|---|---|
| Read tickets (`tickets:read`) | The two `GET` requests |
| Read and change (`tickets:read`, `tickets:write`) | Everything below |

## Requests

| Request | What it does |
|---|---|
| `GET /tickets` | List tickets, newest first |
| `GET /tickets/{number}` | Get one ticket |
| `POST /tickets` | Open a ticket for a customer |
| `POST /tickets/{number}/messages` | Add a message from the customer |
| `PATCH /tickets/{number}` | Change `status` or `priority` |

**Options for both `GET` requests**

| Option | Example |
|---|---|
| Include the conversation | `?include=messages` |
| Only some fields | `?fields[tickets]=subject,status` |

**Options for the list**

| Option | Example |
|---|---|
| Filter by status | `?filter[status]=open` (`open`, `pending`, `resolved`, `closed`) |
| Filter by customer | `?filter[customer_email]=sara@example.com` |
| Page size, 1 to 100 | `?page[size]=50` |
| Next page | Follow `links.next` until it is `null` |

### Open a ticket

```shell
curl -X POST http://localhost:8000/api/v1/tickets \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/vnd.api+json" \
  -H "Idempotency-Key: contact-form-8412" \
  -d '{
    "data": {
      "type": "tickets",
      "attributes": {
        "subject": "Shoes do not fit",
        "body": "Can I return them after 10 days?",
        "customer_email": "sara@example.com",
        "customer_name": "Sara"
      }
    }
  }'
```

### Change a ticket

```json
{ "data": { "type": "tickets", "id": "47", "attributes": { "status": "resolved" } } }
```

### Repeat a request safely

If you do not get an answer, you cannot know whether the ticket was opened. Send an `Idempotency-Key` that is unique for each action, and repeat the request with the same key. The work happens once, and you get the first answer again with the header `Idempotency-Replayed: true`. Keys are kept for a day. Failed requests do not use up a key.

## Errors

```json
{
  "errors": [
    {
      "status": "422",
      "title": "Unprocessable Content",
      "detail": "The data.attributes.subject field is required.",
      "source": { "pointer": "/data/attributes/subject" }
    }
  ]
}
```

| Status | Meaning |
|---|---|
| 401 | The token is missing, wrong, expired or deleted |
| 403 | The token may only read |
| 404 | No such ticket in this company |
| 409 | Not allowed right now, such as reopening a closed ticket |
| 422 | Something in the request is wrong. `source` says where |
| 429 | Too many requests. Wait for the seconds in `Retry-After` |

## Webhooks

| Event | Sent when | `data` contains |
|---|---|---|
| `ticket.created` | A ticket is opened | `ticket` |
| `message.created` | A customer or agent writes, including the first message | `ticket`, `message` |
| `ticket.status_changed` | The status changes | `ticket`, `from`, `to` |
| `test` | You press **Send a test** | `message` |

```json
{
  "id": "019b5c1e-7c1a-7e0b-9d43-6f0c5d1a2b3c",
  "type": "ticket.status_changed",
  "timestamp": "2026-12-27T09:30:00Z",
  "data": {
    "ticket": { "number": 47, "subject": "Shoes do not fit", "status": "resolved", "priority": "normal", "customer": { "name": "Sara", "email": "sara@example.com" }, "created_at": "2026-12-27T09:12:00Z" },
    "from": "open",
    "to": "resolved"
  }
}
```

**What your server should do**

1. Check the signature, as shown below.
2. Answer with any `2xx` status within 10 seconds, and do slow work afterwards.
3. Ignore an `id` you have already handled. The same message can arrive twice, and messages can arrive out of order.

Any other answer counts as a failure, including redirects. We try 6 times in about 8 hours. After 10 messages in a row fail completely, the webhook is turned off until an admin turns it on again.

### Check the signature

Messages follow [Standard Webhooks](https://www.standardwebhooks.com), which has ready-made libraries. Without one, in PHP:

```php
$id = $_SERVER['HTTP_WEBHOOK_ID'];
$timestamp = $_SERVER['HTTP_WEBHOOK_TIMESTAMP'];
$body = file_get_contents('php://input'); // The exact text, before decoding it

$key = base64_decode(substr($secret, strlen('whsec_')));
$expected = 'v1,'.base64_encode(hash_hmac('sha256', "{$id}.{$timestamp}.{$body}", $key, true));

$isValid = hash_equals($expected, $_SERVER['HTTP_WEBHOOK_SIGNATURE'])
    && abs(time() - (int) $timestamp) < 300; // Refuse old messages
```

Webhook addresses must use `https` on the normal port and be on the public internet. To test on your own computer, use a tunnel that gives you a public address.
