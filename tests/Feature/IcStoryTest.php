<?php

use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    Cache::flush();
    $this->actingAs(User::factory()->create());
    config(['services.ai.url' => 'https://gateway.yupi.ai.id/v1', 'services.ai.key' => 'test-key', 'services.ai.model' => 'test-model']);
});

function aiReply(string $content, string $finish = 'stop'): array
{
    return ['choices' => [['finish_reason' => $finish, 'message' => ['role' => 'assistant', 'content' => $content]]]];
}

function storyInput(array $overrides = []): array
{
    return ['mode' => 'guided', 'name' => 'Mateo Reyes', 'vibe' => 'raw', 'background' => 'Besar di gang sempit.', 'draft' => 'RAHASIA', ...$overrides];
}

it('turns the form into a story through the AI gateway', function (): void {
    Http::fake(['gateway.yupi.ai.id/*' => Http::response(aiReply("<think>berpikir</think>\n```markdown\n## Akar Jalanan\nCerita\n```"))]);

    $this->postJson(route('ic-story.generate'), storyInput())
        ->assertOk()
        ->assertExactJson(['markdown' => "## Akar Jalanan\nCerita"]);

    Http::assertSent(function ($request) {
        $prompt = $request['messages'][1]['content'];

        return $request->url() === 'https://gateway.yupi.ai.id/v1/chat/completions'
            && $request['model'] === 'test-model'
            && $request['stream'] === false
            && $request->hasHeader('Authorization', 'Bearer test-key')
            && str_contains($prompt, 'Mateo Reyes')
            && ! str_contains($prompt, 'RAHASIA');
    });
});

it('says so when the AI cuts a story off', function (): void {
    Http::fake(['*' => Http::response(aiReply('## Akar', 'length'))]);

    $markdown = $this->postJson(route('ic-story.generate'), storyInput())->assertOk()->json('markdown');

    expect($markdown)->toStartWith('## Akar')->toContain('terpotong');
});

it('asks once more when the AI returns nothing', function (): void {
    Http::fake(['*' => Http::sequence()->push(aiReply('', 'length'))->push(aiReply('## Akar'))]);

    $this->postJson(route('ic-story.generate'), storyInput())->assertOk()->assertExactJson(['markdown' => '## Akar']);
    Http::assertSentCount(2);
});

it('rejects incomplete input without spending quota', function (): void {
    Http::fake();

    $this->postJson(route('ic-story.generate'), storyInput(['name' => '', 'background' => '']))
        ->assertJsonValidationErrors(['name', 'background']);
    Http::assertNothingSent();
});

it('reports an AI failure without leaking details', function (): void {
    Http::fake(['*' => Http::response(['error' => 'secret detail'], 500)]);

    $this->postJson(route('ic-story.generate'), storyInput())
        ->assertStatus(502)
        ->assertJsonPath('message', 'AI sedang bermasalah. Coba lagi nanti.');
});

it('limits each visitor to five stories per account', function (): void {
    Http::fake(['*' => Http::response(aiReply('ok'))]);

    foreach (range(1, 5) as $i) {
        $this->postJson(route('ic-story.generate'), storyInput())->assertOk();
    }
    $this->postJson(route('ic-story.generate'), storyInput())->assertTooManyRequests();
    Http::assertSentCount(5);
});

it('shows how many stories the visitor has left', function (): void {
    Http::fake(['*' => Http::response(aiReply('ok'))]);
    $this->withoutVite();

    $this->get(route('ic-story.show'))->assertInertia(fn (Assert $page) => $page->where('quota.remaining', 5));
    $this->postJson(route('ic-story.generate'), storyInput())->assertOk();
    $this->get(route('ic-story.show'))->assertInertia(fn (Assert $page) => $page
        ->where('quota.remaining', 4)
        ->where('quota.max', 5));
});

it('stays disabled without an API key', function (): void {
    config(['services.ai.key' => null]);
    Http::fake();
    $this->withoutVite();

    $this->get(route('ic-story.show'))->assertInertia(fn (Assert $page) => $page
        ->component('IcStory')
        ->where('available', false));
    $this->postJson(route('ic-story.generate'), storyInput())->assertStatus(503);
    Http::assertNothingSent();
});

it('keeps the generator for logged-in users', function (): void {
    Http::fake();
    auth()->logout();

    $this->postJson(route('ic-story.generate'), storyInput())->assertUnauthorized();
    $this->get(route('ic-story.show'))->assertRedirect(route('login'));
    Http::assertNothingSent();
});

it('applies a generated story to the member profile', function (): void {
    $member = Member::factory()->create(['bio' => 'lama']);
    $user = User::factory()->create(['member_id' => $member->id, 'role' => 'member']);

    $this->actingAs($user)->post(route('profile.bio'), ['bio' => "## Akar\nCerita"])
        ->assertRedirect(route('profile.show'));
    expect($member->fresh()->bio)->toBe("## Akar\nCerita");

    $this->actingAs($user)->post(route('profile.bio'), ['bio' => ''])->assertSessionHasErrors('bio');
    expect($member->fresh()->bio)->toBe("## Akar\nCerita");
});

it('tidies a member bio into Markdown', function (): void {
    Http::fake(['*' => Http::response(aiReply("## Akar\nMateo lahir di **El Corona**."))]);

    $this->postJson(route('profile.bio.tidy'), ['bio' => 'mateo lahir di el corona'])
        ->assertOk()
        ->assertExactJson(['markdown' => "## Akar\nMateo lahir di **El Corona**."]);

    Http::assertSent(fn ($request) => $request['messages'][1]['content'] === 'mateo lahir di el corona'
        && str_contains($request['messages'][0]['content'], 'jangan menambah fakta'));
});

it('refuses to replace a bio with a half-finished answer', function (): void {
    Http::fake(['*' => Http::response(aiReply('## Akar', 'length'))]);

    $this->postJson(route('profile.bio.tidy'), ['bio' => 'cerita'])->assertStatus(502);
});

it('only tidies a bio of 1 to 3000 characters', function (): void {
    Http::fake();

    $this->postJson(route('profile.bio.tidy'), ['bio' => ''])->assertUnprocessable();
    $this->postJson(route('profile.bio.tidy'), ['bio' => str_repeat('a', 3001)])->assertUnprocessable();
    Http::assertNothingSent();
});

it('limits bio tidying to 5 a day per account', function (): void {
    Http::fake(['*' => Http::response(aiReply('## Akar'))]);

    foreach (range(1, 5) as $_) {
        $this->postJson(route('profile.bio.tidy'), ['bio' => 'cerita'])->assertOk();
    }
    $this->postJson(route('profile.bio.tidy'), ['bio' => 'cerita'])->assertTooManyRequests();

    $this->actingAs(User::factory()->create())
        ->postJson(route('profile.bio.tidy'), ['bio' => 'cerita'])->assertOk();
});

it('asks the AI for catchy bullet titles, not a generic label', function (): void {
    Http::fake(['*' => Http::response(aiReply('## Akar'))]);

    $this->postJson(route('ic-story.generate'), storyInput())->assertOk();

    Http::assertSent(fn ($request) => str_contains($request['messages'][0]['content'], 'Jangan pernah menulis kata "Label"'));
});
