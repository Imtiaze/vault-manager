<?php

namespace App\Enums;

enum EntryType: string
{
    case Project = 'project';
    case Subscription = 'subscription';
    case WorkLog = 'work_log';
    case Document = 'document';
    case Asset = 'asset';
    case Utility = 'utility';
    case Link = 'link';
    case Course = 'course';
    case Note = 'note';

    public function label(): string
    {
        return match ($this) {
            self::Project => 'Project',
            self::Subscription => 'Subscription',
            self::WorkLog => 'Work Log',
            self::Document => 'Document / ID',
            self::Asset => 'Asset / Gear',
            self::Utility => 'Utility / Service',
            self::Link => 'Link',
            self::Course => 'Course',
            self::Note => 'Note',
        };
    }
}
