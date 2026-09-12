<?php

namespace App\Enums;

enum GroupMemberType: string
{
    case JoinRequest = 'join_request';
    case Invitation = 'invitation';
}
