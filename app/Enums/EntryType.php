<?php

namespace App\Enums;

enum EntryType: string
{
    case Project = 'project';
    case Link = 'link';
    case Course = 'course';
    case Note = 'note';

    public function label(): string
    {
        return match ($this) {
            self::Project => 'Project',
            self::Link => 'Link',
            self::Course => 'Course',
            self::Note => 'Note',
        };
    }
}
