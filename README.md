# AI Support Platform

A multi-tenant customer support platform built with Laravel 13. AI drafts replies from each company's own help articles, and a support agent reviews every draft before it is sent.

> **Status:** planning. No application code yet. See the [version 1 plan](docs/PLAN.md).

## How it works

1. A company signs up, invites its support agents and writes help articles.
2. A customer opens a ticket.
3. The platform finds the relevant articles and drafts a reply that lists its sources.
4. An agent edits, approves or rejects the draft.
5. The customer sees the approved reply live, without refreshing the page.

Each company can only reach its own data.

## Planned stack

Laravel 13, PHP 8.4, PostgreSQL with pgvector, Laravel AI SDK, Reverb, Livewire 4, Pest, PHPStan, Docker and GitHub Actions.
