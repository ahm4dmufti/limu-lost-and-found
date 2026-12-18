<?php

use App\Enums\ClaimStatus;
use App\Enums\ReportStatus;
use App\Models\Claim;
use App\Models\Report;
use App\Models\User;
use App\Services\MatchService;
use App\Services\NotifyService;

function claimPayload(): array
{
    return [
        'description' => 'Brown wallet with a library card inside',
        'lost_location' => 'Cafeteria',
        'lost_date' => now()->subDays(2)->toDateString(),
    ];
}

it('runs the whole lost-and-found scenario', function () {
    $notify = $this->mock(NotifyService::class);
    $notify->shouldReceive('claimSubmitted')->once();
    $notify->shouldReceive('claimApproved')->once();
    $this->mock(MatchService::class)->shouldReceive('notifyOwnersOfPossibleMatches')->once();

    $finder = User::factory()->create();
    $claimant = User::factory()->create();
    $officer = User::factory()->officer()->create();

    $found = Report::factory()->found()->for($finder, 'owner')->create();

    $this->actingAs($officer, 'sanctum')->patchJson("/api/officer/reports/{$found->id}/custody")
        ->assertOk()->assertJsonPath('data.status', 'in_custody');
    expect($found->fresh()->received_by)->toBe($officer->id)->and($found->fresh()->custody_at)->not->toBeNull();

    $claimId = $this->actingAs($claimant, 'sanctum')->postJson("/api/reports/{$found->id}/claims", claimPayload())
        ->assertCreated()->assertJsonPath('data.status', 'pending')->json('data.id');

    $this->actingAs($officer, 'sanctum')->getJson("/api/officer/claims/{$claimId}")
        ->assertOk()->assertJsonPath('data.report.hidden_details', $found->hidden_details);

    $this->actingAs($officer, 'sanctum')->patchJson("/api/officer/claims/{$claimId}/approve")
        ->assertOk()->assertJsonPath('data.status', 'approved');

    $this->actingAs($officer, 'sanctum')->getJson('/api/officer/dashboard')
        ->assertOk()->assertJsonPath('data.counts.ready_for_pickup', 1);

    $this->actingAs($officer, 'sanctum')->patchJson("/api/officer/claims/{$claimId}/return", ['id_checked' => false])
        ->assertUnprocessable();

    $this->actingAs($officer, 'sanctum')->patchJson("/api/officer/claims/{$claimId}/return", ['id_checked' => true])
        ->assertOk();

    expect($found->fresh()->status)->toBe(ReportStatus::Returned)
        ->and(Claim::find($claimId)->returned_at)->not->toBeNull();
});

it('refuses a duplicate claim and a claim on your own report (FR-09)', function () {
    $finder = User::factory()->create();
    $claimant = User::factory()->create();
    $report = Report::factory()->found()->inCustody()->for($finder, 'owner')->create();

    $this->actingAs($finder, 'sanctum')->postJson("/api/reports/{$report->id}/claims", claimPayload())->assertForbidden();

    $this->actingAs($claimant, 'sanctum')->postJson("/api/reports/{$report->id}/claims", claimPayload())->assertCreated();
    $this->actingAs($claimant, 'sanctum')->postJson("/api/reports/{$report->id}/claims", claimPayload())->assertStatus(409);
    expect(Claim::count())->toBe(1);
});

it('only accepts claims on found items in custody (FR-09)', function () {
    $claimant = User::factory()->create();
    $waiting = Report::factory()->found()->create();

    $this->actingAs($claimant, 'sanctum')->postJson("/api/reports/{$waiting->id}/claims", claimPayload())->assertStatus(409);
});

it('rejects the other pending claims when one is approved (FR-11)', function () {
    $officer = User::factory()->officer()->create();
    $report = Report::factory()->found()->inCustody()->create();
    [$winner, $loser1, $loser2] = Claim::factory()->count(3)->for($report)->create();

    $this->actingAs($officer, 'sanctum')->patchJson("/api/officer/claims/{$winner->id}/approve")->assertOk();

    expect($winner->fresh()->status)->toBe(ClaimStatus::Approved)
        ->and($loser1->fresh()->status)->toBe(ClaimStatus::Rejected)
        ->and($loser2->fresh()->status)->toBe(ClaimStatus::Rejected)
        ->and($loser1->fresh()->reviewed_by)->toBe($officer->id);

    $this->actingAs($officer, 'sanctum')->patchJson("/api/officer/claims/{$loser1->id}/approve")->assertStatus(409);
});

it('rejects a claim and does not allow deciding twice', function () {
    $officer = User::factory()->officer()->create();
    $claim = Claim::factory()->create();

    $this->actingAs($officer, 'sanctum')->patchJson("/api/officer/claims/{$claim->id}/reject")
        ->assertOk()->assertJsonPath('data.status', 'rejected');
    $this->actingAs($officer, 'sanctum')->patchJson("/api/officer/claims/{$claim->id}/reject")->assertStatus(409);
});

it('only returns approved claims, and only once (FR-12)', function () {
    $officer = User::factory()->officer()->create();
    $pending = Claim::factory()->create();
    $approved = Claim::factory()->approved()->create();

    $this->actingAs($officer, 'sanctum')->patchJson("/api/officer/claims/{$pending->id}/return", ['id_checked' => true])->assertStatus(409);
    $this->actingAs($officer, 'sanctum')->patchJson("/api/officer/claims/{$approved->id}/return", ['id_checked' => true])->assertOk();
    $this->actingAs($officer, 'sanctum')->patchJson("/api/officer/claims/{$approved->id}/return", ['id_checked' => true])->assertStatus(409);
});

it('cancels a drop-off only while awaiting', function () {
    $officer = User::factory()->officer()->create();
    $report = Report::factory()->found()->create();

    $this->actingAs($officer, 'sanctum')->patchJson("/api/officer/reports/{$report->id}/cancel")
        ->assertOk()->assertJsonPath('data.status', 'cancelled');
    $this->actingAs($officer, 'sanctum')->patchJson("/api/officer/reports/{$report->id}/custody")->assertStatus(409);
});

it('filters officer claims by status and keeps members out', function () {
    $officer = User::factory()->officer()->create();
    Claim::factory()->create();
    Claim::factory()->approved()->create();

    $this->actingAs($officer, 'sanctum')->getJson('/api/officer/claims?status=pending')->assertOk()->assertJsonCount(1, 'data');
    $this->actingAs($officer, 'sanctum')->getJson('/api/officer/claims?status=bogus')->assertUnprocessable();
    $this->actingAs(User::factory()->create(), 'sanctum')->getJson('/api/officer/claims')->assertForbidden();
});

it('lists a member\'s own claims', function () {
    $member = User::factory()->create();
    Claim::factory()->for($member, 'claimant')->create();
    Claim::factory()->create();

    $this->actingAs($member, 'sanctum')->getJson('/api/my-claims')->assertOk()->assertJsonCount(1, 'data');
});
