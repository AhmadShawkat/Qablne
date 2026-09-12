<?php

namespace App\Services;

use App\Enums\GroupMemberStatus;
use App\Enums\GroupMemberType;
use App\Enums\QuestionVisibility;
use App\Models\Contest;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Sheet;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class GroupService extends BaseService
{
    protected string $model = Group::class;

    /**
     * Public groups, the caller's own, and any the caller is an accepted member
     * of (admins see all). Each row carries the accepted-member count and the
     * caller's own membership (eager-loaded, so no N+1).
     */
    public function getAllVisible(User $user, array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = Group::query()
            ->visibleTo($user)
            ->with([
                'creator:id,name',
                'members' => fn ($q) => $q->where('user_id', $user->id),
            ])
            ->withCount([
                'members as members_count' => fn ($q) => $q
                    ->where('status', GroupMemberStatus::Accepted->value),
            ]);

        if (filled($filters['search'] ?? null)) {
            $query->filter(['search' => $filters['search']]);
        }

        if (filled($filters['visibility'] ?? null)) {
            $query->where('visibility', $filters['visibility']);
        }

        if (filled($filters['join_policy'] ?? null)) {
            $query->where('join_policy', $filters['join_policy']);
        }

        return $query->orderByDesc('id')->paginate($perPage);
    }

    public function createForOwner(array $data, User $author): Group
    {
        $data['created_by'] = $author->id;

        return Group::create($data);
    }

    /**
     * A shared-link visit joins a public group immediately and files an
     * owner-reviewed request for a private group.
     */
    public function joinViaLink(Group $group, User $user): GroupMember
    {
        if (! $group->registrationOpen()) {
            throw new HttpException(409, trans('groups.registration_closed'));
        }

        return DB::transaction(function () use ($group, $user): GroupMember {
            // Serialize concurrent join attempts by the same user (double-submit).
            User::query()->lockForUpdate()->findOrFail($user->id);

            $status = $group->visibility === QuestionVisibility::Public
                ? GroupMemberStatus::Accepted
                : GroupMemberStatus::Pending;

            $existing = $group->members()->where('user_id', $user->id)->first();

            if ($existing !== null) {
                if ($existing->status === GroupMemberStatus::Accepted) {
                    throw new HttpException(409, trans('groups.already_member'));
                }

                if ($existing->status === GroupMemberStatus::Pending) {
                    $message = $existing->isInvitation()
                        ? trans('groups.already_invited')
                        : trans('groups.already_pending');

                    throw new HttpException(409, $message);
                }

                $existing->update([
                    'status' => $status,
                    'type' => GroupMemberType::JoinRequest,
                    'invited_by' => null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'rejection_note' => null,
                ]);

                return $existing;
            }

            return $group->members()->create([
                'user_id' => $user->id,
                'status' => $status,
                'type' => GroupMemberType::JoinRequest,
            ]);
        });
    }

    /**
     * Owners invite an existing account by its name handle. Public-group
     * invitations accept immediately; private-group invitations await the
     * recipient.
     */
    public function inviteByName(Group $group, string $name, User $inviter): GroupMember
    {
        $target = User::query()->where('name', $name)->firstOrFail();

        if ($target->id === $group->created_by) {
            throw new HttpException(409, trans('groups.cannot_invite_owner'));
        }

        return DB::transaction(function () use ($group, $target, $inviter): GroupMember {
            User::query()->lockForUpdate()->findOrFail($target->id);

            $existing = $group->members()->where('user_id', $target->id)->first();

            if ($existing?->status === GroupMemberStatus::Accepted) {
                throw new HttpException(409, trans('groups.already_member'));
            }

            if ($existing?->status === GroupMemberStatus::Pending && $existing->isInvitation()) {
                throw new HttpException(409, trans('groups.already_invited'));
            }

            // When a private-group join request already exists, the invitation
            // completes mutual approval immediately.
            $status = $group->visibility === QuestionVisibility::Public
                || ($existing?->status === GroupMemberStatus::Pending && $existing->isJoinRequest())
                    ? GroupMemberStatus::Accepted
                    : GroupMemberStatus::Pending;

            $values = [
                'status' => $status,
                'type' => GroupMemberType::Invitation,
                'invited_by' => $inviter->id,
                'reviewed_by' => $status === GroupMemberStatus::Accepted ? $inviter->id : null,
                'reviewed_at' => $status === GroupMemberStatus::Accepted ? now() : null,
                'rejection_note' => null,
            ];

            if ($existing !== null) {
                $existing->update($values);

                return $existing;
            }

            return $group->members()->create(['user_id' => $target->id] + $values);
        });
    }

    public function listInvitations(User $user, int $perPage = 15): LengthAwarePaginator
    {
        return GroupMember::query()
            ->where('user_id', $user->id)
            ->where('type', GroupMemberType::Invitation)
            ->where('status', GroupMemberStatus::Pending)
            ->with(['group:id,name,visibility', 'inviter:id,name'])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function acceptInvitation(GroupMember $member, User $user): GroupMember
    {
        $this->assertPendingInvitation($member);

        $member->update([
            'status' => GroupMemberStatus::Accepted,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
            'rejection_note' => null,
        ]);

        return $member;
    }

    public function declineInvitation(GroupMember $member, User $user): GroupMember
    {
        $this->assertPendingInvitation($member);

        $member->update([
            'status' => GroupMemberStatus::Rejected,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
            'rejection_note' => null,
        ]);

        return $member;
    }

    public function listMembers(Group $group, array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $group->members()
            ->with('user:id,name')
            ->when(
                filled($filters['status'] ?? null),
                fn ($query) => $query->where('status', $filters['status'])
            )
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function acceptMember(GroupMember $member, User $reviewer): GroupMember
    {
        if (! $member->isPending() || ! $member->isJoinRequest()) {
            throw new HttpException(409, trans('groups.member_not_pending'));
        }

        $member->update([
            'status' => GroupMemberStatus::Accepted,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'rejection_note' => null,
        ]);

        return $member;
    }

    public function rejectMember(GroupMember $member, User $reviewer, ?string $note): GroupMember
    {
        if (! $member->isPending() || ! $member->isJoinRequest()) {
            throw new HttpException(409, trans('groups.member_not_pending'));
        }

        $member->update([
            'status' => GroupMemberStatus::Rejected,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'rejection_note' => $note,
        ]);

        return $member;
    }

    /**
     * Deleting a group would null out the group_id on its contests/sheets,
     * silently turning group-only content into publicly visible standalone
     * content. Block deletion while any content is still attached.
     */
    public function delete(Model $model): bool
    {
        if (Contest::where('group_id', $model->id)->exists()
            || Sheet::where('group_id', $model->id)->exists()) {
            throw new HttpException(409, trans('groups.has_attached_content'));
        }

        return parent::delete($model);
    }

    public function isAcceptedMember(int $groupId, User $user): bool
    {
        return GroupMember::query()
            ->where('group_id', $groupId)
            ->where('user_id', $user->id)
            ->where('status', GroupMemberStatus::Accepted)
            ->exists();
    }

    private function assertPendingInvitation(GroupMember $member): void
    {
        if (! $member->isPending() || ! $member->isInvitation()) {
            throw new HttpException(409, trans('groups.invitation_not_pending'));
        }
    }
}
