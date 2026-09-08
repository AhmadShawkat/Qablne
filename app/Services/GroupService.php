<?php

namespace App\Services;

use App\Enums\GroupMemberStatus;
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
     * Request to join a group. Enforces the registration window, then either
     * auto-accepts (open policy) or files a pending request (approval required).
     * A previously rejected user may request again; their row is reset to a
     * fresh state instead of inserting a duplicate.
     */
    public function join(Group $group, User $user): GroupMember
    {
        if (! $group->registrationOpen()) {
            throw new HttpException(409, trans('groups.registration_closed'));
        }

        return DB::transaction(function () use ($group, $user): GroupMember {
            // Serialize concurrent join attempts by the same user (double-submit).
            User::query()->lockForUpdate()->findOrFail($user->id);

            $status = $group->isOpen()
                ? GroupMemberStatus::Accepted
                : GroupMemberStatus::Pending;

            $existing = $group->members()->where('user_id', $user->id)->first();

            if ($existing !== null) {
                if ($existing->status === GroupMemberStatus::Accepted) {
                    throw new HttpException(409, trans('groups.already_member'));
                }

                if ($existing->status === GroupMemberStatus::Pending) {
                    throw new HttpException(409, trans('groups.already_pending'));
                }

                // Rejected → allow a fresh request on the same row.
                $existing->update([
                    'status' => $status,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'rejection_note' => null,
                ]);

                return $existing;
            }

            return $group->members()->create([
                'user_id' => $user->id,
                'status' => $status,
            ]);
        });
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
        if (! $member->isPending()) {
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
        if (! $member->isPending()) {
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
}
