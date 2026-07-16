<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['bio', 'photo_path','linkedin_url','github_url', 'user_id'])]
class Profile extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }


    public function getLinkedInUrl(): ?string
    {
        return $this->linkedin_url;
    }

    public function getGitHubUrl(): ?string
    {
        return $this->github_url;
    }

    public function isComplete(): bool
    {
        return !empty($this->bio) &&
            !empty($this->photo_path);
    }

    public function getCompletionPercentage(): int
    {
        $fields = [
            !empty($this->bio),
            !empty($this->photo_path),
            !empty($this->linkedin_url),
            !empty($this->github_url),
        ];
        $completed = array_filter($fields);
        return (count($completed) / count($fields)) * 100;
    }
}
