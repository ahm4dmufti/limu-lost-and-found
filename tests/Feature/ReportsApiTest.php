<?php

use App\Enums\ReportStatus;
use App\Models\Category;
use App\Models\Claim;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** A real (tiny) PNG, built without the GD extension. */
function fakePng(string $name, int $kilobytes = 1): UploadedFile
{
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');

    return UploadedFile::fake()->createWithContent($name, $png.str_repeat("\0", max(0, $kilobytes * 1024 - strlen($png))));
}

function lostPayload(array $overrides = []): array
{
    return array_merge([
        'type' => 'lost',
        'category_id' => Category::factory()->create()->id,
        'description' => 'Black leather wallet',
        'location' => 'Library, 2nd floor',
        'event_date' => now()->subDay()->toDateString(),
    ], $overrides);
}

it('creates a lost report as open (FR-03)', function () {
    $member = User::factory()->create();

    $this->actingAs($member, 'sanctum')->postJson('/api/reports', lostPayload())
        ->assertCreated()
        ->assertJsonPath('data.status', 'open')
        ->assertJsonPath('data.type', 'lost');
});

it('creates a found report awaiting drop-off and requires hidden details (FR-04)', function () {
    $member = User::factory()->create();
    $payload = lostPayload(['type' => 'found']);

    $this->actingAs($member, 'sanctum')->postJson('/api/reports', $payload)
        ->assertUnprocessable()->assertJsonValidationErrors('hidden_details');

    $this->actingAs($member, 'sanctum')->postJson('/api/reports', $payload + ['hidden_details' => 'Photo of a dog inside'])
        ->assertCreated()->assertJsonPath('data.status', 'awaiting_dropoff');
});

it('rejects a future event date and bad photos (FR-03)', function () {
    $member = User::factory()->create();

    $this->actingAs($member, 'sanctum')->postJson('/api/reports', lostPayload(['event_date' => now()->addDay()->toDateString()]))
        ->assertJsonValidationErrors('event_date');

    $this->actingAs($member, 'sanctum')->post('/api/reports', lostPayload(['photo' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')]), ['Accept' => 'application/json'])
        ->assertJsonValidationErrors('photo');

    $this->actingAs($member, 'sanctum')->post('/api/reports', lostPayload(['photo' => fakePng('big.png', 6000)]), ['Accept' => 'application/json'])
        ->assertJsonValidationErrors('photo');
});

it('stores an uploaded photo on the public disk', function () {
    Storage::fake('public');
    $member = User::factory()->create();

    $response = $this->actingAs($member, 'sanctum')
        ->post('/api/reports', lostPayload(['photo' => fakePng('wallet.png')]), ['Accept' => 'application/json'])
        ->assertCreated();

    Storage::disk('public')->assertExists(Report::first()->photo_path);
    expect($response->json('data.photo_url'))->not->toBeNull();
});

it('lets only the owner edit, and only before custody (FR-05)', function () {
    $owner = User::factory()->create();
    $report = Report::factory()->for($owner, 'owner')->create();
    $payload = lostPayload(['description' => 'Updated']);
    unset($payload['type']);

    $this->actingAs(User::factory()->create(), 'sanctum')->putJson("/api/reports/{$report->id}", $payload)->assertForbidden();

    $this->actingAs($owner, 'sanctum')->putJson("/api/reports/{$report->id}", $payload)
        ->assertOk()->assertJsonPath('data.description', 'Updated');

    $found = Report::factory()->found()->inCustody()->for($owner, 'owner')->create();
    $this->actingAs($owner, 'sanctum')->putJson("/api/reports/{$found->id}", $payload + ['hidden_details' => 'x'])->assertStatus(409);
});

it('closes an open lost report but never a found one (FR-06)', function () {
    $owner = User::factory()->create();
    $lost = Report::factory()->for($owner, 'owner')->create();
    $found = Report::factory()->found()->for($owner, 'owner')->create();

    $this->actingAs(User::factory()->create(), 'sanctum')->patchJson("/api/reports/{$lost->id}/close")->assertForbidden();
    $this->actingAs($owner, 'sanctum')->patchJson("/api/reports/{$found->id}/close")->assertStatus(409);
    $this->actingAs($owner, 'sanctum')->patchJson("/api/reports/{$lost->id}/close")->assertOk()->assertJsonPath('data.status', 'closed');

    expect($lost->fresh()->status)->toBe(ReportStatus::Closed);
});

it('shows hidden details to officers and the owner only (NFR-02)', function () {
    $finder = User::factory()->create();
    $report = Report::factory()->found()->inCustody()->for($finder, 'owner')->create(['hidden_details' => 'secret sticker']);

    // Any other member never sees it.
    $this->actingAs(User::factory()->create(), 'sanctum')->getJson("/api/reports/{$report->id}")
        ->assertOk()->assertJsonMissingPath('data.hidden_details');

    // The finder (owner) sees their own details.
    $this->actingAs($finder, 'sanctum')->getJson("/api/reports/{$report->id}")
        ->assertOk()->assertJsonPath('data.hidden_details', 'secret sticker');

    $this->actingAs(User::factory()->officer()->create(), 'sanctum')->getJson("/api/reports/{$report->id}")
        ->assertOk()->assertJsonPath('data.hidden_details', 'secret sticker');
});

it('keeps hidden details out of every list that is not the owner\'s or an officer\'s', function () {
    $finder = User::factory()->create();
    $other = User::factory()->create();
    Report::factory()->found()->inCustody()->for($finder, 'owner')->create(['hidden_details' => 'secret sticker']);

    // Browse list: other members never see it.
    $this->actingAs($other, 'sanctum')->getJson('/api/reports')
        ->assertOk()->assertJsonMissingPath('data.0.hidden_details');
    expect($this->actingAs($other, 'sanctum')->getJson('/api/reports')->getContent())->not->toContain('secret sticker');

    // The owner sees it in their own list.
    $this->actingAs($finder, 'sanctum')->getJson('/api/my-reports')
        ->assertOk()->assertJsonPath('data.0.hidden_details', 'secret sticker');
});

it('does not leak hidden details to a claimant through my-claims', function () {
    $claimant = User::factory()->create();
    $claim = Claim::factory()->for($claimant, 'claimant')->create();
    $claim->report->update(['hidden_details' => 'secret sticker']);

    $response = $this->actingAs($claimant, 'sanctum')->getJson('/api/my-claims')->assertOk();

    expect($response->getContent())->not->toContain('secret sticker');
});

it('returns the owner their hidden details when they create or edit a found report', function () {
    $finder = User::factory()->create();
    $payload = lostPayload(['type' => 'found', 'hidden_details' => 'photo of a cat']);

    $id = $this->actingAs($finder, 'sanctum')->postJson('/api/reports', $payload)
        ->assertCreated()->assertJsonPath('data.hidden_details', 'photo of a cat')->json('data.id');

    unset($payload['type']);
    $this->actingAs($finder, 'sanctum')->putJson("/api/reports/{$id}", ['hidden_details' => 'photo of a dog'] + $payload)
        ->assertOk()->assertJsonPath('data.hidden_details', 'photo of a dog');
});

it('lists found items only once they are in custody', function () {
    $visible = Report::factory()->found()->inCustody()->create();
    Report::factory()->found()->create();
    $lost = Report::factory()->create();
    Report::factory()->create(['status' => ReportStatus::Closed]);

    $ids = collect($this->actingAs(User::factory()->create(), 'sanctum')->getJson('/api/reports')->assertOk()->json('data'))->pluck('id');

    expect($ids->all())->toEqualCanonicalizing([$visible->id, $lost->id]);
});

it('hides unlisted found reports from other members but not from their owner', function () {
    $finder = User::factory()->create();
    $report = Report::factory()->found()->for($finder, 'owner')->create();

    $this->actingAs(User::factory()->create(), 'sanctum')->getJson("/api/reports/{$report->id}")->assertForbidden();
    $this->actingAs($finder, 'sanctum')->getJson("/api/reports/{$report->id}")->assertOk();
});

it('lists a member\'s own reports in any status', function () {
    $member = User::factory()->create();
    Report::factory()->for($member, 'owner')->count(2)->create(['status' => ReportStatus::Closed]);
    Report::factory()->create();

    $this->actingAs($member, 'sanctum')->getJson('/api/my-reports')->assertOk()->assertJsonCount(2, 'data');
});

it('lists the categories', function () {
    Category::factory()->count(3)->create();

    $this->actingAs(User::factory()->create(), 'sanctum')->getJson('/api/categories')->assertOk()->assertJsonCount(3, 'data');
});
