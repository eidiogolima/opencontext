<?php

declare(strict_types=1);

use App\Enums\TeamRole;
use App\Models\ApiToken;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

function teamCall(string $token, string $tool, array $arguments = [])
{
    return test()->withToken($token)->postJson('/api/mcp', [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'tools/call',
        'params' => ['name' => $tool, 'arguments' => $arguments],
    ]);
}

test('team tools are listed', function () {
    $user = User::factory()->create();
    [, $token] = ApiToken::issue($user, 'mcp');

    $names = collect(test()->withToken($token)->postJson('/api/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->json('result.tools'))->pluck('name');

    expect($names)->toContain('list_teams', 'create_team', 'invite_team_member', 'accept_team_invitation');
});

test('an owner manages a team through MCP', function () {
    Notification::fake();
    $owner = User::factory()->create();
    $other = User::factory()->create();
    [, $token] = ApiToken::issue($owner, 'mcp');

    teamCall($token, 'create_team', ['name' => 'Squad'])->assertJsonPath('result.isError', false);
    $team = Team::query()->where('name', 'Squad')->firstOrFail();
    expect($team->roleOf($owner))->toBe(TeamRole::Owner)
        ->and($owner->refresh()->current_team_id)->toBe($team->id);

    teamCall($token, 'list_teams')->assertJsonPath('result.isError', false);
    teamCall($token, 'update_team', ['team_id' => $team->id, 'name' => 'Squad 2'])->assertJsonPath('result.isError', false);
    expect($team->refresh()->name)->toBe('Squad 2');

    teamCall($token, 'invite_team_member', ['team_id' => $team->id, 'email' => $other->email, 'role' => 'admin'])->assertJsonPath('result.isError', false);
    $invitation = TeamInvitation::query()->where('team_id', $team->id)->firstOrFail();
    teamCall($token, 'invite_team_member', ['team_id' => $team->id, 'email' => $other->email])->assertJsonPath('result.isError', true);
    teamCall($token, 'get_team', ['team_id' => $team->id])->assertJsonPath('result.isError', false);

    [, $otherToken] = ApiToken::issue($other, 'mcp');
    teamCall($otherToken, 'list_my_team_invitations')->assertJsonPath('result.isError', false);
    teamCall($otherToken, 'accept_team_invitation', ['invitation_id' => $invitation->id])->assertJsonPath('result.isError', false);
    expect($team->roleOf($other))->toBe(TeamRole::Admin);

    teamCall($token, 'update_team_member_role', ['team_id' => $team->id, 'user_id' => $other->id, 'role' => 'member'])->assertJsonPath('result.isError', false);
    expect($team->fresh()->roleOf($other))->toBe(TeamRole::Member);

    teamCall($token, 'remove_team_member', ['team_id' => $team->id, 'user_id' => $other->id])->assertJsonPath('result.isError', false);
    expect($team->fresh()->roleOf($other))->toBeNull();

    teamCall($token, 'delete_team', ['team_id' => $team->id])->assertJsonPath('result.isError', false);
    expect(Team::query()->whereKey($team->id)->exists())->toBeFalse();
});

test('team tools respect roles and membership', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $stranger = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $owner->id]);
    $team->users()->attach($owner, ['role' => 'owner']);
    $team->users()->attach($member, ['role' => 'member']);
    [, $memberToken] = ApiToken::issue($member, 'mcp');
    [, $strangerToken] = ApiToken::issue($stranger, 'mcp');

    teamCall($strangerToken, 'get_team', ['team_id' => $team->id])->assertJsonPath('result.isError', true);
    teamCall($memberToken, 'update_team', ['team_id' => $team->id, 'name' => 'X'])->assertJsonPath('result.isError', true);
    teamCall($memberToken, 'delete_team', ['team_id' => $team->id])->assertJsonPath('result.isError', true);
    teamCall($memberToken, 'invite_team_member', ['team_id' => $team->id, 'email' => 'a@b.co'])->assertJsonPath('result.isError', true);
    teamCall($memberToken, 'update_team_member_role', ['team_id' => $team->id, 'user_id' => $member->id, 'role' => 'admin'])->assertJsonPath('result.isError', true);
    teamCall($memberToken, 'remove_team_member', ['team_id' => $team->id, 'user_id' => $owner->id])->assertJsonPath('result.isError', true);
    teamCall($memberToken, 'remove_team_member', ['team_id' => $team->id, 'user_id' => $member->id])->assertJsonPath('result.isError', false);
    expect(Team::query()->whereKey($team->id)->exists())->toBeTrue();
});
