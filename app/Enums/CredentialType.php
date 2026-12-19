<?php

namespace App\Enums;

enum CredentialType: string
{
    case Database = 'database';
    case CourseLogin = 'course_login';
    case Hosting = 'hosting';
    case Api = 'api';
    case Social = 'social';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Database => 'Database',
            self::CourseLogin => 'Course Login',
            self::Hosting => 'Hosting',
            self::Api => 'API',
            self::Social => 'Social / Platform',
            self::Other => 'Other',
        };
    }
}
