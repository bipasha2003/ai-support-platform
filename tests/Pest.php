<?php

use App\Modules\Assist\Agents\ArticleDrafter;
use App\Modules\Assist\Agents\ReplyDrafter;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Prompts\EmbeddingsPrompt;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        // No test may reach a real AI or website. Tests about AI replace these answers.
        Http::preventStrayRequests();
        fakeMeanings();
        ReplyDrafter::fake(fn () => ['reply' => '', 'can_answer' => false]);
        ArticleDrafter::fake(fn () => ['title' => '', 'body' => '', 'is_general' => false]);
    })
    ->in('Feature');

/**
 * Run a callback as if a request for this company were being handled.
 *
 * @template TReturn
 *
 * @param  Closure(): TReturn  $callback
 * @return TReturn
 */
function inCompany(Organization $organization, Closure $callback): mixed
{
    return app(CurrentOrganization::class)->runFor($organization, $callback);
}

/**
 * Stay in this company for the rest of the test, as the route middleware would.
 */
function enterCompany(Organization $organization): void
{
    app(CurrentOrganization::class)->set($organization);
    URL::defaults(['organization' => $organization->slug]);
}

/**
 * Replace the AI's sense of meaning with a simple one: texts are alike when
 * they mention the same subject.
 */
function fakeMeanings(): void
{
    $subjects = ['refund', 'delivery', 'size', 'gift'];

    Embeddings::fake(fn (EmbeddingsPrompt $prompt) => array_map(function (string $text) use ($prompt, $subjects) {
        $vector = array_fill(0, $prompt->dimensions, 0.0);
        $vector[count($subjects)] = 0.1;

        foreach ($subjects as $index => $subject) {
            $vector[$index] = str_contains(strtolower($text), $subject) ? 1.0 : 0.0;
        }

        return $vector;
    }, $prompt->inputs));
}
