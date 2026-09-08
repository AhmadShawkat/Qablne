<?php

namespace App\Services;

use App\Models\Group;
use App\Models\Sheet;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SheetService extends BaseService
{
    protected string $model = Sheet::class;

    /**
     * Public sheets plus the caller's own (admins see all), with the problem
     * count restricted to problems the caller can actually see.
     */
    public function getAllVisible(User $user, array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = Sheet::query()
            ->visibleTo($user)
            ->with('creator:id,name')
            ->withCount([
                'questions as questions_count' => fn (Builder $q) => $q->visibleTo($user),
            ]);

        if (filled($filters['search'] ?? null)) {
            $query->filter(['search' => $filters['search']]);
        }

        if (filled($filters['visibility'] ?? null)) {
            $query->where('visibility', $filters['visibility']);
        }

        return $query->orderByDesc('id')->paginate($perPage);
    }

    public function createForOwner(array $data, User $author): Sheet
    {
        $this->guardGroupAttachment($data, $author);
        $data['created_by'] = $author->id;

        return Sheet::create($data);
    }

    /**
     * Update a sheet, first ensuring the actor may attach it to any group named
     * in the payload (admins may attach anywhere; others only to a group they own).
     */
    public function updateForOwner(Sheet $sheet, array $data, User $actor): Sheet
    {
        $this->guardGroupAttachment($data, $actor);

        return $this->update($sheet, $data);
    }

    /**
     * A non-admin may only attach a sheet to a group they own.
     */
    private function guardGroupAttachment(array $data, User $actor): void
    {
        if (! array_key_exists('group_id', $data) || $data['group_id'] === null || $actor->isAdmin()) {
            return;
        }

        $ownsGroup = Group::query()
            ->whereKey($data['group_id'])
            ->where('created_by', $actor->id)
            ->exists();

        if (! $ownsGroup) {
            throw new HttpException(403, trans('groups.not_group_owner'));
        }
    }

    /**
     * Append a problem (or place it at an explicit position). Duplicates are a
     * 409 (also guarded by the unique pivot constraint).
     */
    public function addProblem(Sheet $sheet, int $questionId, ?int $position = null): Sheet
    {
        if ($sheet->questions()->where('questions.id', $questionId)->exists()) {
            throw new HttpException(409, trans('sheets.problem_already_in_sheet'));
        }

        $position ??= ((int) $sheet->questions()->max('sheet_question.position')) + 1;

        $sheet->questions()->attach($questionId, ['position' => $position]);

        return $sheet;
    }

    public function removeProblem(Sheet $sheet, int $questionId): void
    {
        $sheet->questions()->detach($questionId);
    }

    /**
     * Set new positions for problems already in the sheet. Every item must
     * belong to the sheet, else 409.
     */
    public function reorder(Sheet $sheet, array $items): Sheet
    {
        return DB::transaction(function () use ($sheet, $items): Sheet {
            $attachedIds = $sheet->questions()->pluck('questions.id')->all();

            foreach ($items as $item) {
                if (! in_array((int) $item['question_id'], $attachedIds, true)) {
                    throw new HttpException(409, trans('sheets.problem_not_in_sheet'));
                }
            }

            foreach ($items as $item) {
                $sheet->questions()->updateExistingPivot(
                    (int) $item['question_id'],
                    ['position' => (int) $item['position']]
                );
            }

            return $sheet;
        });
    }

    /**
     * Load a sheet's problems for viewing: ordered by position, filtered to the
     * problems the viewer may see (so private problems inside a public sheet stay
     * hidden from non-owners), each carrying the viewer's solved flag. One query
     * for the problems — no N+1.
     */
    public function loadForView(Sheet $sheet, User $user): Sheet
    {
        $sheet->load([
            'creator:id,name',
            'questions' => fn ($query) => $query
                ->visibleTo($user)
                ->withExists([
                    'solvedBy as is_solved' => fn (Builder $q) => $q->where('user_id', $user->id),
                ]),
        ]);

        return $sheet;
    }
}
