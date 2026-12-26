# Version 1 plan

## Goal

A working app in which a customer opens a ticket, AI drafts a sourced reply, an agent approves it, and the customer sees it live. Two demo companies prove that their data stays separate.

## Scope

| In version 1 | Later |
|---|---|
| Company sign-up, agent invitations, roles | Billing and plan limits |
| Customer portal with emailed 6-digit codes | Public JSON:API and signed webhooks |
| Tickets, replies, assignment, history | Email-to-ticket |
| Help articles written in Markdown | PDF upload |
| AI drafts with sources and human approval | AI replies sent without approval |
| Live chat updates | Embeddable chat widget |
| First-response deadlines and alerts | Reports and analytics |

## Modules

The app is one Laravel codebase split into modules. This keeps deployment and transactions simple while giving each area a clear owner.

| Module | Owns |
|---|---|
| `Tenancy` | Organizations, memberships, roles, invitations, current-company context |
| `Tickets` | Customers, tickets, messages, assignment, deadlines, history |
| `Knowledge` | Articles, chunking, embeddings, search |
| `Assist` | Draft generation, sources, review |
| `Integrations` | Public API, API tokens, webhooks |

Each module lives in `app/Modules/<Name>`. `Tenancy` is the base: every module may use it, and it may not use any of them. Architecture tests enforce this, and also check that every company-owned model is limited to one company.

## Main flow

```mermaid
sequenceDiagram
    participant C as Customer
    participant T as Tickets
    participant Q as Queue
    participant K as Knowledge
    participant A as Assist
    participant S as Agent
    C->>T: Sends a message
    T->>Q: CustomerMessageReceived (after commit)
    Q->>A: Generate draft
    A->>K: Search this company's articles
    K-->>A: Matching chunks
    A-->>S: Draft and sources appear live
    S->>A: Approve, edit or reject
    A->>T: Post approved reply
    T-->>C: Reply appears live
```

If the AI fails or finds no useful article, the ticket still works and the agent writes the reply by hand.

## Database

Every table below except `organizations` and `users` has an `organization_id`.

| Table | Important columns and rules |
|---|---|
| `organizations` | `name`, unique `slug` |
| `users` | Staff logins. One user can belong to several companies |
| `memberships` | `user_id`, `role` (admin, agent). Unique per company and user |
| `invitations` | `email`, `role`, `token_hash`, `expires_at`, `accepted_at` |
| `customers` | `name`, `email`. Email is unique within a company |
| `tickets` | `customer_id`, `assigned_membership_id`, `number`, `subject`, `status`, `priority`, `first_response_due_at`, `first_responded_at`, `escalated_at`. Number is unique within a company |
| `ticket_messages` | `ticket_id`, `author_type`, `author_name`, `membership_id`, `body`. The name is copied, so messages stay readable after an agent leaves |
| `ticket_settings` | `assignment_mode`, `first_response_minutes`. One row per company |
| `ticket_events` | `ticket_id`, `type`, `actor_name`, `data`. Append-only history |
| `articles` | `title`, `body`, `is_published`, `content_hash`, `indexed_at` |
| `article_chunks` | `article_id`, `position`, `content`, `embedding vector(768)`. No vector index on purpose, see below |
| `ai_drafts` | `ticket_id`, `message_id`, `status`, `body`, `provider`, `model`, token counts, `reviewed_by_id`, `was_edited`, `reviewed_at`. Unique per message |
| `article_suggestions` | `ticket_id`, `question_id`, `reply_id`, `status`, `title`, `body`, `article_id`, `reviewed_by_id`. Unique per reply |
| `ai_draft_sources` | `ai_draft_id`, `article_id`, `title`, `excerpt`, `similarity`. Text is copied so later article edits do not change the record |

**Ticket status:** `open`, `pending` (waiting for the customer), `resolved`, `closed`. A customer reply reopens a pending or resolved ticket. A closed ticket cannot be reopened.

**Draft status:** `queued`, then `ready`, `no_answer` or `failed`. A ready draft becomes `approved`, `dismissed` or `superseded`.

## Design decisions

| Problem | Decision |
|---|---|
| One company seeing another's data | A shared database with a global scope that throws when no company is set. Composite foreign keys on `organization_id` stop cross-company links in the database itself |
| Queued jobs losing the company | The current company is kept in Laravel's `Context`, which is copied into each queued job and restored before it runs |
| A removed member still having a page open | The membership check runs again on every Livewire action, not only when the page loads |
| Two admins demoting each other at once | Team changes lock the company row, so a company always keeps at least one admin |
| Two agents replying at once | Each reply says which message the agent last saw. The ticket row is locked, and the reply is held back if a newer message exists. Draft approval will use the same check |
| Two tickets getting the same number | Opening a ticket locks the company row, and a unique index backs it up |
| Customers without passwords | A 6-digit code is emailed. It works once, for 10 minutes and 5 guesses, and only its keyed hash is stored. Staff confirm their address the same way |
| Customer writes again while a draft is waiting | The old draft becomes `superseded` and cannot be approved |
| The same job running twice | The unique `message_id` on `ai_drafts` prevents a second draft for the same message |
| AI making up an answer | The AI is not asked unless an article is similar enough. The app then compares every sentence of the draft with the articles and removes what they do not support. Without support for the first sentence, the draft is dropped. A person must send it |
| Instructions hidden in a customer's message | The message is treated as untrusted text. The AI has no tools that can change data, and search is limited to the company before the AI sees anything |
| AI service slow or down | Queued work with timeouts, retries and backoff, plus a backup provider through the AI SDK |
| Private data leaking through live updates | A live message only says which ticket number changed. Each page then loads it through the normal access checks |
| Live server down or connection lost | Replies still work, and pages reload their data when they reconnect |
| Vector search missing results | A shared vector index would search every company first and filter afterwards, which can drop good matches. Comparing one company's chunks directly is exact, and fast at this size |
| Old article text in answers | Editing an article takes it out of search until the new text is indexed |
| The AI not knowing an answer | The agent's reply is drafted as an article. Every sentence and number must match the reply, and an admin must publish it |
| Deleting an article the AI depends on | Everyone can write and edit, but only admins can delete or approve suggestions |
| An API client repeating a request after a timeout | The `Idempotency-Key` is saved in the same transaction as the work. A second request waits, then gets the same answer |
| Webhooks used to reach our database or AI | Only public `https` addresses are allowed. The address is checked on every attempt and the connection is pinned to it, and redirects are not followed |
| API access when a person leaves | Tokens belong to the company, not to a user |
| Slow AI delaying emails | AI jobs have their own queue and worker |
| Alerting twice about one overdue ticket | The ticket row is locked and checked again before the email is queued |
| Invalid status changes | One status enum defines the allowed moves, and every change goes through it |
| Different ways to assign tickets | An `AssignmentStrategy` interface with manual and least-busy versions, chosen by each company's admin |

**Queue and cache:** PostgreSQL to begin with, so there is one less service to run. Redis can replace it through configuration if load requires it.

**AI provider:** set in `.env`. The default is Ollama, which runs on the same machine for free. Gemini also works for both text and embeddings, with one key. After changing the embedding provider, run `php artisan knowledge:reindex`.

## Laravel 13 features used

| Feature | Where |
|---|---|
| Laravel AI SDK | Drafting agent, embeddings, provider failover, test fakes |
| Vector search | `whereVectorSimilarTo` on article chunks |
| Expanded PHP attributes | Controller authorization, job retries and backoff |
| `Queue::route` | Separate `ai` and `default` queues, so slow AI calls do not delay alerts |
| JSON:API resources | Public API |

## Build order

Each milestone ends with passing tests and a working app.

| # | Milestone | Done when |
|---|---|---|
| 1 ✅ | **Foundation:** Laravel, Docker, PostgreSQL, Pest, PHPStan, Pint, GitHub Actions | One command starts the app, and checks run on every push |
| 2 ✅ | **Tenancy:** sign-up, invitations, roles, company context | Tests prove company A cannot read, change or link to company B's data |
| 3 ✅ | **Tickets:** portal, agent inbox, replies, assignment, history | A customer and an agent can complete a ticket without AI |
| 4 ✅ | **Live updates:** Reverb and private channels | Replies appear without a refresh, and unauthorized users cannot join a channel |
| 5 ✅ | **Knowledge:** articles, chunking, embeddings, search | A question returns the right article, and only from that company |
| 6 ✅ | **AI drafts:** generation, sources, review | The full flow works, including no-answer, failure and two-agent cases |
| 7 ✅ | **Deadlines:** first-response target, scheduler, alerts | An overdue ticket alerts the admins exactly once |
| 8 ✅ | **Finish:** demo data, own design, screenshots, README | A visitor understands the app from the README and can run it with one command |
| 9 ✅ | **API and webhooks:** company tokens, JSON:API, idempotency, signed webhooks | Ten identical requests at once create one ticket, and webhooks cannot reach our own network |

Automated tests use the AI SDK's fakes, so they need no API key and cost nothing.

## Hosting

The full app is not hosted yet. It runs locally with Docker. A static interactive demo, in [`showcase/`](../showcase), is on Netlify, which cannot run PHP applications.

A host must run a web process, an always-on queue worker, a scheduler and a WebSocket server. The Docker images support both x86 and ARM, so most options stay open.

## Git workflow

- Work is committed and pushed directly to `master` in small steps.
- Tests, PHPStan and Pint must pass locally before each push. GitHub Actions runs them again.
- `.env` files and API keys are never committed.
