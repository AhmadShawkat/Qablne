<?php

namespace App\Enums;

enum GroupJoinPolicy: string
{
    case Open = 'open';
    case ApprovalRequired = 'approval_required';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::ApprovalRequired => 'Approval required',
        };
    }
}
