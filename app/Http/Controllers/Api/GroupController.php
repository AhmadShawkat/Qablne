<?php

namespace App\Http\Controllers\Api;

use App\Enums\GroupMemberStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\InviteGroupMemberRequest;
use App\Http\Requests\ListGroupInvitationsRequest;
use App\Http\Requests\ListGroupMembersRequest;
use App\Http\Requests\ListGroupsRequest;
use App\Http\Requests\RejectGroupMemberRequest;
use App\Http\Requests\StoreGroupRequest;
use App\Http\Requests\UpdateGroupRequest;
use App\Http\Resources\GroupDetailResource;
use App\Http\Resources\GroupInvitationResource;
use App\Http\Resources\GroupMemberResource;
use App\Http\Resources\GroupSummaryResource;
use App\Models\Group;
use App\Models\GroupMember;
use App\Services\GroupService;
use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class GroupController extends Controller
{
    use HasPagination;

    public function __construct(
        private readonly GroupService $service
    ) {}

    public function index(ListGroupsRequest $request): JsonResponse
    {
        $this->authorize('viewAny', Group::class);

        $groups = $this->service->getAllVisible(
            $request->user(),
            $request->validated(),
            $this->perPage($request)
        );

        $groups->through(
            fn (Group $group) => GroupSummaryResource::make($group)->resolve($request)
        );

        return $this->success(
            $groups,
            trans('messages.list_retrieved', ['model' => trans('models.group')])
        );
    }

    public function show(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        return $this->success(
            GroupDetailResource::make($this->loadForView($group, $request))->resolve($request),
            trans('messages.retrieved', ['model' => trans('models.group')])
        );
    }

    public function store(StoreGroupRequest $request): JsonResponse
    {
        $this->authorize('create', Group::class);

        $group = $this->service->createForOwner($request->validated(), $request->user());

        return $this->created(
            GroupSummaryResource::make($group)->resolve($request),
            trans('messages.created', ['model' => trans('models.group')])
        );
    }

    public function update(UpdateGroupRequest $request, Group $group): JsonResponse
    {
        $this->authorize('update', $group);

        $group = $this->service->update($group, $request->validated());

        return $this->success(
            GroupSummaryResource::make($this->loadForView($group, $request))->resolve($request),
            trans('messages.updated', ['model' => trans('models.group')])
        );
    }

    public function destroy(Group $group): JsonResponse
    {
        $this->authorize('delete', $group);

        $this->service->delete($group);

        return $this->noContent(
            trans('messages.deleted', ['model' => trans('models.group')])
        );
    }

    public function inviteLink(Group $group): JsonResponse
    {
        $this->authorize('manageMembers', $group);

        $url = rtrim((string) config('app.frontend_url'), '/')
            .'/groups/join/'.rawurlencode((string) $group->invite_token);

        return $this->success(['url' => $url], trans('groups.invite_link_retrieved'));
    }

    public function joinViaLink(Request $request, string $token): JsonResponse
    {
        $group = Group::query()->where('invite_token', $token)->firstOrFail();
        $this->authorize('join', $group);

        $member = $this->service->joinViaLink($group, $request->user());
        $member->load('user:id,name');

        return $this->created(
            GroupMemberResource::make($member)->resolve($request),
            $member->status === GroupMemberStatus::Accepted
                ? trans('groups.joined')
                : trans('groups.join_pending')
        );
    }

    public function invite(InviteGroupMemberRequest $request, Group $group): JsonResponse
    {
        $this->authorize('manageMembers', $group);

        $member = $this->service->inviteByName(
            $group,
            $request->validated('name'),
            $request->user()
        );
        $member->load('user:id,name');

        return $this->created(
            GroupMemberResource::make($member)->resolve($request),
            $member->status === GroupMemberStatus::Accepted
                ? trans('groups.member_added')
                : trans('groups.invitation_sent')
        );
    }

    public function invitations(ListGroupInvitationsRequest $request): JsonResponse
    {
        $invitations = $this->service->listInvitations(
            $request->user(),
            $this->perPage($request)
        );

        $invitations->through(
            fn (GroupMember $member) => GroupInvitationResource::make($member)->resolve($request)
        );

        return $this->success($invitations, trans('groups.invitations_retrieved'));
    }

    public function acceptInvitation(Request $request, GroupMember $invitation): JsonResponse
    {
        $this->assertInvitationBelongsToUser($invitation, $request);
        $invitation = $this->service->acceptInvitation($invitation, $request->user());

        return $this->success(
            GroupInvitationResource::make($invitation->load(['group:id,name,visibility', 'inviter:id,name']))
                ->resolve($request),
            trans('groups.invitation_accepted')
        );
    }

    public function declineInvitation(Request $request, GroupMember $invitation): JsonResponse
    {
        $this->assertInvitationBelongsToUser($invitation, $request);
        $invitation = $this->service->declineInvitation($invitation, $request->user());

        return $this->success(
            GroupInvitationResource::make($invitation->load(['group:id,name,visibility', 'inviter:id,name']))
                ->resolve($request),
            trans('groups.invitation_declined')
        );
    }

    public function members(ListGroupMembersRequest $request, Group $group): JsonResponse
    {
        $this->authorize('manageMembers', $group);

        $members = $this->service->listMembers($group, $request->validated(), $this->perPage($request));

        $members->through(
            fn (GroupMember $member) => GroupMemberResource::make($member)->resolve($request)
        );

        return $this->success(
            $members,
            trans('messages.list_retrieved', ['model' => trans('models.group_member')])
        );
    }

    public function acceptMember(Request $request, Group $group, GroupMember $member): JsonResponse
    {
        $this->authorize('manageMembers', $group);
        $this->assertMemberBelongsToGroup($group, $member);

        $member = $this->service->acceptMember($member, $request->user());
        $member->load('user:id,name');

        return $this->success(
            GroupMemberResource::make($member)->resolve($request),
            trans('groups.member_accepted')
        );
    }

    public function rejectMember(RejectGroupMemberRequest $request, Group $group, GroupMember $member): JsonResponse
    {
        $this->authorize('manageMembers', $group);
        $this->assertMemberBelongsToGroup($group, $member);

        $member = $this->service->rejectMember($member, $request->user(), $request->validated('note'));
        $member->load('user:id,name');

        return $this->success(
            GroupMemberResource::make($member)->resolve($request),
            trans('groups.member_rejected')
        );
    }

    /**
     * Eager-load the fields the detail/summary resources need without an N+1:
     * the creator, the accepted-member count, and the caller's own membership.
     */
    private function loadForView(Group $group, Request $request): Group
    {
        return $group
            ->loadCount([
                'members as members_count' => fn ($q) => $q
                    ->where('status', GroupMemberStatus::Accepted->value),
            ])
            ->load([
                'creator:id,name',
                'members' => fn ($q) => $q->where('user_id', $request->user()->id),
            ]);
    }

    private function assertMemberBelongsToGroup(Group $group, GroupMember $member): void
    {
        if ($member->group_id !== $group->id) {
            throw new NotFoundHttpException(trans('groups.member_not_found'));
        }
    }

    private function assertInvitationBelongsToUser(GroupMember $invitation, Request $request): void
    {
        if ($invitation->user_id !== $request->user()->id || ! $invitation->isInvitation()) {
            throw new NotFoundHttpException(trans('groups.invitation_not_found'));
        }
    }
}
