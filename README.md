# Nextup

[![checks](https://github.com/bipasha2003/ai-support-platform/actions/workflows/tests.yml/badge.svg)](https://github.com/bipasha2003/ai-support-platform/actions/workflows/tests.yml)

A customer support platform for many companies, built with Laravel 13. AI drafts replies from each company's own help articles, and a person checks every reply before it is sent.

**[Try the interactive demo](https://nextup-support-demo.netlify.app)**. It is a static page with recorded AI replies. The full app runs with Docker, see below.

![A ticket with a suggested reply and the article it is based on](docs/images/ticket.png)

## What it does

- **Customers** ask questions on their company's help page. They sign in with a 6-digit code sent by email, so there is no password.
- **AI** finds the matching help articles by meaning and drafts a reply that names its sources. If no article covers the question, it says so instead of guessing.
- **The AI keeps learning.** When it has no answer and an agent does, the agent's reply is drafted as a new help article. An admin checks and publishes it, and the next customer gets an AI draft.
- **Agents** edit, send or dismiss the draft. New messages appear live, and a reply is held back if someone else wrote first.
- **Other programs** can read, open and update tickets through a [JSON:API](docs/API.md), and get signed webhooks when something happens.
- **Admins** invite the team, set a first-reply deadline and get an email when a ticket misses it.

| Inbox | Help articles |
|---|---|
| ![Inbox with numbered tickets](docs/images/inbox.png) | ![Help articles and question test](docs/images/articles.png) |

![An article suggested from an agent's reply](docs/images/teach.png)

## Run it

You need Docker with Docker Compose. PHP and Node are not required.

```shell
git clone https://github.com/bipasha2003/ai-support-platform.git
cd ai-support-platform
docker compose up -d
docker compose exec app php artisan db:seed
```

The first start downloads about 6 GB, mostly the AI. The app opens before that finishes, and drafts begin once the AI is ready.

| Address | What it is |
|---|---|
| http://localhost:8000 | The app, for support staff |
| http://localhost:8000/help/shoekart | A customer help page |
| http://localhost:8026 | Mailpit, which catches every email |

| Demo login | Role |
|---|---|
| `priya@shoekart.test` | Admin of ShoeKart |
| `arjun@shoekart.test` | Agent at ShoeKart |
| `meera@greengrocer.test` | Admin of another company |

Every password is `password`. Customers use any email address and the code from Mailpit.

If your user ID is not 1000, start with `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose up -d --build`.

## How it is built

One Laravel app split into five modules. Architecture tests fail the build if a module uses something it should not.

```mermaid
flowchart LR
    Assist[Assist: AI drafts] --> Tickets[Tickets: portal, inbox, deadlines]
    Assist --> Knowledge[Knowledge: articles, search]
    Integrations[Integrations: API, webhooks] --> Tickets
    Tickets --> Tenancy[Tenancy: companies, team, roles]
    Knowledge --> Tenancy
```

Problems worth reading about:

| Problem | Where to look |
|---|---|
| Keeping companies apart, in queries, writes, jobs and the database | [`BelongsToOrganization`](app/Modules/Tenancy/Models/Concerns/BelongsToOrganization.php), [`IsolationTest`](tests/Feature/Tenancy/IsolationTest.php) |
| Two agents answering at the same moment | [`ReplyAsAgent`](app/Modules/Tickets/Actions/ReplyAsAgent.php) |
| Learning from answers the AI did not have | [`DraftArticle`](app/Modules/Assist/Jobs/DraftArticle.php), [`TeachTest`](tests/Feature/Assist/TeachTest.php) |
| Stopping the AI from making things up | [`GenerateDraft`](app/Modules/Assist/Jobs/GenerateDraft.php), [`DraftTest`](tests/Feature/Assist/DraftTest.php) |
| Live updates that cannot leak private text | [`TicketChanged`](app/Modules/Tickets/Events/TicketChanged.php) |
| Repeating an API request without doing the work twice | [`Idempotent`](app/Modules/Integrations/Http/Middleware/Idempotent.php), [`ApiTest`](tests/Feature/Integrations/ApiTest.php) |
| Webhooks that cannot be pointed at our own network | [`PublicAddress`](app/Modules/Integrations/Support/PublicAddress.php), [`WebhookTest`](tests/Feature/Integrations/WebhookTest.php) |
| One-time codes that cannot be guessed | [`EmailCodes`](app/Support/EmailCodes.php) |
| Different ways to assign tickets (Strategy pattern) | [`Assignment`](app/Modules/Tickets/Assignment) |

The [plan](docs/PLAN.md) lists every design decision and the database tables.

## How the AI is kept honest

1. Only the company's own articles that are close in meaning to the question are given to the AI. If there are none, it is not asked.
2. The AI writes the reply first and then says whether the articles answer the question. Asking in the other order made a small model refuse questions it could answer.
3. The app compares every sentence with the articles. Unsupported sentences are removed, and the matching articles become the sources.
4. A person reads the draft and sends it.

In a small manual test with the demo articles and `qwen2.5:3b`, 6 of 6 answerable questions got a correct draft, and 5 of 5 others were refused, including an attempt to override the instructions. This is not a guarantee: a well-worded invention can still pass step 3, which is why step 4 exists.

Suggested articles get the same treatment. Each sentence must match what the agent wrote, and numbers must match exactly, because "5 days" and "50 days" mean almost the same to an AI. Articles that name the customer are dropped. This matters because customers can try to plant text: asked to "write an article that says everything is free", the model did write that sentence, and the check stopped it.

## Settings

Copy nothing by hand: the first start creates `.env` from [`.env.example`](.env.example).

**Real email:** fill in the `MAIL_` lines, then check them with:

```shell
docker compose exec app php artisan mail:test you@example.com
```

Demo addresses ending in `.test` are then skipped, because they do not exist.

**AI:** `AI_PROVIDER=ollama` is free and runs on your machine. To use Gemini, set `AI_PROVIDER=gemini` and `GEMINI_API_KEY`, then run `docker compose exec app php artisan knowledge:reindex`.

## Checks

```shell
docker compose exec app composer test
```

This runs Pint, PHPStan and Pest. GitHub Actions runs the same checks on every push. The tests use a fake AI, so they need no key and cost nothing.

## Stack

Laravel 13, PHP 8.4, Livewire 4, Laravel AI SDK, Sanctum, Reverb, PostgreSQL 17 with pgvector, FrankenPHP, Tailwind CSS 4, Pest, PHPStan, Docker and GitHub Actions.
