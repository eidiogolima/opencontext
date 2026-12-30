<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Concerns;

use App\Actions\Billing\CanTeamAddMemberAction;
use App\Actions\Teams\AcceptTeamInvitationAction;
use App\Actions\Teams\CancelTeamInvitationAction;
use App\Actions\Teams\CreateTeamAction;
use App\Actions\Teams\DeleteTeamAction;
use App\Actions\Teams\InviteTeamMemberAction;
use App\Actions\Teams\RemoveTeamMemberAction;
use App\Actions\Teams\SwitchCurrentTeamAction;
use App\Actions\Teams\UpdateTeamAction;
use App\Actions\Teams\UpdateTeamMemberRoleAction;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Team tools of the MCP server. They reuse the web app actions and apply the
 * same policies, so a token can do exactly what its user can do in the app.
 */
trait McpTeamTools
{
    /**
     * @return array<int, array<string, mixed>>
     */
    private function teamTools(): array
    {
        $read = ['readOnlyHint' => true, 'openWorldHint' => false];
        $write = ['readOnlyHint' => false, 'destructiveHint' => false, 'idempotentHint' => false, 'openWorldHint' => false];
        $update = ['readOnlyHint' => false, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false];
        $delete = ['readOnlyHint' => false, 'destructiveHint' => true, 'idempotentHint' => true, 'openWorldHint' => false];
        $int = fn (string $d): array => ['type' => 'integer', 'description' => $d];
        $str = fn (string $d): array => ['type' => 'string', 'description' => $d];
        $role = ['type' => 'string', 'enum' => TeamRole::assignableValues(), 'description' => 'Member role: admin or member.'];
        $obj = fn (array $props, array $required = []): array => ['type' => 'object', 'properties' => $props, 'required' => $required];

        return [
            ['name' => 'list_teams', 'description' => 'List the teams of the user with their role and member count. Marks the current team.', 'inputSchema' => $obj([]), 'annotations' => $read],
            ['name' => 'get_team', 'description' => 'Show a team with its members and roles, and (for owners and admins) its pending invitations.', 'inputSchema' => $obj(['team_id' => $int('Team id.')], ['team_id']), 'annotations' => $read],
            ['name' => 'create_team', 'description' => 'Create a team. The user becomes its owner and it becomes the current team.', 'inputSchema' => $obj(['name' => $str('Team name, up to 255 characters.')], ['name']), 'annotations' => $write],
            ['name' => 'update_team', 'description' => 'Rename a team (owners and admins).', 'inputSchema' => $obj(['team_id' => $int('Team id.'), 'name' => $str('New team name.')], ['team_id', 'name']), 'annotations' => $update],
            ['name' => 'delete_team', 'description' => 'Permanently delete a team and cancel its subscriptions (owner only). Cannot be undone.', 'inputSchema' => $obj(['team_id' => $int('Team id.')], ['team_id']), 'annotations' => $delete],
            ['name' => 'switch_team', 'description' => 'Make a team the current team of the user.', 'inputSchema' => $obj(['team_id' => $int('Team id.')], ['team_id']), 'annotations' => $update],
            ['name' => 'invite_team_member', 'description' => 'Invite a person to a team by e-mail (owners and admins). Sends an invitation e-mail valid for 7 days.', 'inputSchema' => $obj(['team_id' => $int('Team id.'), 'email' => $str('E-mail of the person.'), 'role' => $role], ['team_id', 'email']), 'annotations' => $write],
            ['name' => 'cancel_team_invitation', 'description' => 'Cancel a pending invitation of a team (owners and admins).', 'inputSchema' => $obj(['team_id' => $int('Team id.'), 'invitation_id' => $int('Invitation id.')], ['team_id', 'invitation_id']), 'annotations' => $delete],
            ['name' => 'update_team_member_role', 'description' => 'Change the role of a member between admin and member (owner only).', 'inputSchema' => $obj(['team_id' => $int('Team id.'), 'user_id' => $int('Member user id.'), 'role' => $role], ['team_id', 'user_id', 'role']), 'annotations' => $update],
            ['name' => 'remove_team_member', 'description' => 'Remove a member from a team. Use your own user id to leave the team. Owners cannot be removed.', 'inputSchema' => $obj(['team_id' => $int('Team id.'), 'user_id' => $int('Member user id.')], ['team_id', 'user_id']), 'annotations' => $delete],
            ['name' => 'list_my_team_invitations', 'description' => 'List the pending team invitations sent to the e-mail of the user.', 'inputSchema' => $obj([]), 'annotations' => $read],
            ['name' => 'accept_team_invitation', 'description' => 'Accept a team invitation sent to the e-mail of the user. The team becomes the current team.', 'inputSchema' => $obj(['invitation_id' => $int('Invitation id from list_my_team_invitations.')], ['invitation_id']), 'annotations' => $write],
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>|null Null when the tool is not a team tool
     */
    private function callTeamTool(User $user, string $name, array $args): ?array
    {
        return match ($name) {
            'list_teams' => $this->listTeamsTool($user),
            'get_team' => $this->getTeamTool($user, $args),
            'create_team' => $this->createTeamTool($user, $args),
            'update_team' => $this->updateTeamTool($user, $args),
            'delete_team' => $this->deleteTeamTool($user, $args),
            'switch_team' => $this->switchTeamTool($user, $args),
            'invite_team_member' => $this->inviteTeamMemberTool($user, $args),
            'cancel_team_invitation' => $this->cancelTeamInvitationTool($user, $args),
            'update_team_member_role' => $this->updateTeamMemberRoleTool($user, $args),
            'remove_team_member' => $this->removeTeamMemberTool($user, $args),
            'list_my_team_invitations' => $this->listMyTeamInvitationsTool($user),
            'accept_team_invitation' => $this->acceptTeamInvitationTool($user, $args),
            default => null,
        };
    }

    private function memberTeam(User $user, mixed $id): ?Team
    {
        return $user->teams()->where('teams.id', (int) $id)->first();
    }

    /**
     * @param  array<string, mixed>  $args
     */
    private function teamArgs(User $user, array $args, ?string $ability): Team|array
    {
        $team = $this->memberTeam($user, $args['team_id'] ?? 0);

        if ($team === null) {
            return $this->toolError('Team not found.');
        }

        if ($ability !== null && ! $user->can($ability, $team)) {
            return $this->toolError('You are not allowed to do this in this team.');
        }

        return $team;
    }

    /**
     * @return array<string, mixed>
     */
    private function listTeamsTool(User $user): array
    {
        $teams = $user->teams()->withCount('users')->orderBy('teams.name')->orderBy('teams.id')->limit(100)->get();

        if ($teams->isEmpty()) {
            return $this->toolText('The user has no teams.');
        }

        return $this->toolText($teams->map(fn (Team $team): string => "{$team->id}: {$team->name} (role: {$team->pivot->role->value}, {$team->users_count} members)".($team->id === $user->current_team_id ? ' [current]' : ''))->implode("\n"));
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function getTeamTool(User $user, array $args): array
    {
        $team = $this->teamArgs($user, $args, 'view');

        if (is_array($team)) {
            return $team;
        }

        $lines = ["{$team->id}: {$team->name}".($team->id === $user->current_team_id ? ' [current]' : ''), '', 'Members:'];

        foreach ($team->users()->orderBy('users.name')->orderBy('users.id')->limit(200)->get() as $member) {
            $lines[] = "- user {$member->id}: {$member->name} <{$member->email}> ({$member->pivot->role->value})";
        }

        if ($user->can('manageMembers', $team)) {
            $invitations = $team->invitations()->latest()->limit(100)->get();
            $lines[] = '';
            $lines[] = 'Pending invitations:';

            if ($invitations->isEmpty()) {
                $lines[] = '- none';
            }

            foreach ($invitations as $invitation) {
                $lines[] = "- invitation {$invitation->id}: {$invitation->email} ({$invitation->role->value}), ".($invitation->isExpired() ? 'expired' : 'expires '.$invitation->expires_at->toDateString());
            }
        }

        return $this->toolText(implode("\n", $lines));
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function createTeamTool(User $user, array $args): array
    {
        $name = $this->cleanName($args['name'] ?? '');

        if ($name === null) {
            return $this->toolError('The name argument is required.');
        }

        $team = app(CreateTeamAction::class)->handle($user, $name);

        return $this->toolText("Team created: {$team->id}: {$team->name}. It is now the current team.");
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function updateTeamTool(User $user, array $args): array
    {
        $team = $this->teamArgs($user, $args, 'update');

        if (is_array($team)) {
            return $team;
        }

        $name = $this->cleanName($args['name'] ?? '');

        if ($name === null) {
            return $this->toolError('The name argument is required.');
        }

        app(UpdateTeamAction::class)->handle($team, $name);

        return $this->toolText("Team renamed to {$name}.");
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function deleteTeamTool(User $user, array $args): array
    {
        $team = $this->teamArgs($user, $args, 'delete');

        if (is_array($team)) {
            return $team;
        }

        $name = $team->name;
        app(DeleteTeamAction::class)->handle($team);

        return $this->toolText("Team {$name} deleted.");
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function switchTeamTool(User $user, array $args): array
    {
        $team = $this->teamArgs($user, $args, 'view');

        if (is_array($team)) {
            return $team;
        }

        app(SwitchCurrentTeamAction::class)->handle($user, $team);

        return $this->toolText("The current team is now {$team->name}.");
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function inviteTeamMemberTool(User $user, array $args): array
    {
        $team = $this->teamArgs($user, $args, 'manageMembers');

        if (is_array($team)) {
            return $team;
        }

        $email = Str::lower(trim((string) ($args['email'] ?? '')));
        $role = TeamRole::tryFrom((string) ($args['role'] ?? TeamRole::Member->value));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 255) {
            return $this->toolError('A valid email argument is required.');
        }

        if ($role === null || ! in_array($role, TeamRole::assignable(), true)) {
            return $this->toolError('The role must be admin or member.');
        }

        if ($team->users()->where('users.email', $email)->exists()) {
            return $this->toolError('This person is already a member of the team.');
        }

        if ($team->invitations()->where('email', $email)->exists()) {
            return $this->toolError('This email already has a pending invitation.');
        }

        if (! app(CanTeamAddMemberAction::class)->handle($team)) {
            return $this->toolError('The team reached its member limit.');
        }

        $invitation = app(InviteTeamMemberAction::class)->handle($team, $user, $email, $role);

        return $this->toolText("Invitation {$invitation->id} sent to {$email} as {$role->value}.");
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function cancelTeamInvitationTool(User $user, array $args): array
    {
        $team = $this->teamArgs($user, $args, 'manageMembers');

        if (is_array($team)) {
            return $team;
        }

        $invitation = $team->invitations()->find((int) ($args['invitation_id'] ?? 0));

        if ($invitation === null) {
            return $this->toolError('Invitation not found.');
        }

        app(CancelTeamInvitationAction::class)->handle($invitation);

        return $this->toolText('Invitation cancelled.');
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function updateTeamMemberRoleTool(User $user, array $args): array
    {
        $team = $this->teamArgs($user, $args, null);

        if (is_array($team)) {
            return $team;
        }

        $member = $team->users()->where('users.id', (int) ($args['user_id'] ?? 0))->first();
        $role = TeamRole::tryFrom((string) ($args['role'] ?? ''));

        if ($member === null) {
            return $this->toolError('Member not found in this team.');
        }

        if ($role === null || ! in_array($role, TeamRole::assignable(), true)) {
            return $this->toolError('The role must be admin or member.');
        }

        if (! $user->can('updateMemberRole', [$team, $member])) {
            return $this->toolError('Only the owner can change the role of a non-owner member.');
        }

        app(UpdateTeamMemberRoleAction::class)->handle($team, $member, $role);

        return $this->toolText("{$member->name} is now {$role->value}.");
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function removeTeamMemberTool(User $user, array $args): array
    {
        $team = $this->teamArgs($user, $args, null);

        if (is_array($team)) {
            return $team;
        }

        $member = $team->users()->where('users.id', (int) ($args['user_id'] ?? 0))->first();

        if ($member === null) {
            return $this->toolError('Member not found in this team.');
        }

        if (! $user->can('removeMember', [$team, $member])) {
            return $this->toolError('You are not allowed to remove this member.');
        }

        app(RemoveTeamMemberAction::class)->handle($team, $member);

        return $this->toolText($user->is($member) ? "You left {$team->name}." : "{$member->name} was removed from {$team->name}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function listMyTeamInvitationsTool(User $user): array
    {
        $invitations = TeamInvitation::query()
            ->with('team')
            ->where('email', Str::lower($user->email))
            ->where('expires_at', '>', now())
            ->latest()
            ->limit(100)
            ->get();

        if ($invitations->isEmpty()) {
            return $this->toolText('No pending invitations.');
        }

        return $this->toolText($invitations->map(fn (TeamInvitation $i): string => "{$i->id}: {$i->team->name} as {$i->role->value}, expires {$i->expires_at->toDateString()}")->implode("\n"));
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function acceptTeamInvitationTool(User $user, array $args): array
    {
        $invitation = TeamInvitation::query()->with('team')->find((int) ($args['invitation_id'] ?? 0));

        if ($invitation === null || ! $user->can('accept', $invitation)) {
            return $this->toolError('Invitation not found, expired or sent to another email.');
        }

        $team = app(AcceptTeamInvitationAction::class)->handle($invitation, $user);

        return $this->toolText("You joined {$team->name}. It is now the current team.");
    }
}
