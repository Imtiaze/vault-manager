<?php

namespace App\Enums;

enum ActivityAction: string
{
    case Created = 'created';
    case Updated = 'updated';
    case ViewedCredential = 'viewed_credential';
    case ViewedNid = 'viewed_nid';
    case Copied = 'copied';
    case Deleted = 'deleted';
}
