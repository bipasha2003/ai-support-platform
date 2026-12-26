# Version 1 plan

## Goal

A deployed demo in which a customer opens a ticket, AI drafts a sourced reply, an agent approves it, and the customer sees it live. Two demo companies prove that their data stays separate.

## Scope

| In version 1 | Later |
|---|---|
| Company sign-up, agent invitations, roles | Billing and plan limits |
| Customer portal with emailed sign-in links | Public JSON:API and signed webhooks |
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

Each module lives in `app/Modules/<Name>`. A module may call another module's `Contracts` or listen to its events, but may not query its tables. An architecture test enforces this.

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
| `ticket_messages` | `ticket_id`, `customer_id` or `membership_id`, `body` |
| `ticket_events` | `ticket_id`, `type`, `actor`, `data`. Append-only history |
| `articles` | `title`, `body`, `status` (draft, published), `content_hash`, `indexed_at` |
| `article_chunks` | `article_id`, `position`, `content`, `embedding vector(1536)`. HNSW index |
| `ai_drafts` | `ticket_id`, `message_id`, `status`, `body`, `provider`, `model`, token counts, `reviewed_by`, `reviewed_at`. Unique per message |
| `ai_draft_sources` | `ai_draft_id`, `article_chunk_id`, `title`, `excerpt`, `similarity`. Text is copied so later article edits do not change the record |

**Ticket status:** `open`, `pending` (waiting for the customer), `resolved`, `closed`. A customer reply reopens a pending or resolved ticket. A closed ticket cannot be reopened.

**Draft status:** `queued`, then `ready`, `no_answer` or `failed`. A ready draft becomes `approved`, `rejected` or `superseded`.

## Design decisions

| Problem | Decision |
|---|---|
| One company seeing another's data | A shared database with a global scope that throws when no company is set. Composite foreign keys on `organization_id` stop cross-company links in the database itself |
| Queued jobs losing the company | Each job carries `organization_id`, and job middleware sets and clears the context |
| Two agents replying at once | Approval locks the ticket row and rechecks the draft. The second agent sees that it has already been handled |
| Customer writes again while a draft is waiting | The old draft becomes `superseded` and cannot be approved |
| The same job running twice | The unique `message_id` on `ai_drafts` prevents a second draft for the same message |
| AI making up an answer | No draft below a similarity threshold, sources shown beside each draft, and human approval always required |
| Instructions hidden in a customer's message | The message is treated as untrusted text. The AI has no tools that can change data, and search is limited to the company before the AI sees anything |
| AI service slow or down | Queued work with timeouts, retries and backoff, plus a backup provider through the AI SDK |
| Invalid status changes | One status enum defines the allowed moves, and every change goes through it |
| Different ways to assign tickets | An `AssignmentStrategy` interface with manual and least-busy versions |

**Queue and cache:** PostgreSQL to begin with, so there is one less service to run. Redis can replace it through configuration if load requires it.

**AI provider:** set in configuration. The default is Gemini because the AI SDK supports it for both text and embeddings, so one key is enough. Changing the embedding model means re-indexing every article.

## Laravel 13 features used

| Feature | Where |
|---|---|
| Laravel AI SDK | Drafting agent, embeddings, provider failover, test fakes |
| Vector search | `whereVectorSimilarTo` on article chunks |
| Expanded PHP attributes | Controller authorization, job retries and backoff |
| `Queue::route` | Separate `ai` and `default` queues, so slow AI calls do not delay alerts |
| JSON:API resources | Public API, after version 1 |

## Build order

Each milestone ends with passing tests and a working app.

| # | Milestone | Done when |
|---|---|---|
| 1 | **Foundation:** Laravel, Docker, PostgreSQL, Pest, PHPStan, Pint, GitHub Actions | One command starts the app, and checks run on every push |
| 2 | **Tenancy:** sign-up, invitations, roles, company context | Tests prove company A cannot read, change or link to company B's data |
| 3 | **Tickets:** portal, agent inbox, replies, assignment, history | A customer and an agent can complete a ticket without AI |
| 4 | **Live updates:** Reverb and private channels | Replies appear without a refresh, and unauthorized users cannot join a channel |
| 5 | **Knowledge:** articles, chunking, embeddings, search | A question returns the right article, and only from that company |
| 6 | **AI drafts:** generation, sources, review | The full flow works, including no-answer, failure and two-agent cases |
| 7 | **Deadlines:** first-response target, scheduler, alerts | An overdue ticket alerts the admins exactly once |
| 8 | **Launch:** demo data, deployment, screenshots, README | A visitor can try the live demo from the README |

Automated tests use the AI SDK's fakes, so they need no API key and cost nothing.

## Hosting

The app needs a web process, an always-on queue worker, a scheduler and a WebSocket server.

| Option | Fit |
|---|---|
| **Oracle Cloud Always Free** (chosen) | An ARM server with 2 CPUs and 12 GB of memory runs all four with Docker, at no cost. We maintain the server ourselves |
| **Laravel Cloud** | Offers all four, plus PostgreSQL. Paid, with a starter plan. This is the fallback |
| **Vercel** | Can run the web part in a container. Workers would need Vercel Daemons, which are in beta, and Reverb would probably need a separate host |

Every Docker image must support ARM. The first deployment happens after milestone 3, and milestone 8 finishes the public demo. Oracle may reclaim servers it considers idle, so the database needs backups stored elsewhere.

## Git workflow

- Work is committed and pushed directly to `master` in small steps.
- Tests, PHPStan and Pint must pass locally before each push. GitHub Actions runs them again.
- `.env` files and API keys are never committed.
