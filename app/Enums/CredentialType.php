<?php

namespace App\Enums;

enum CredentialType: string
{
    case Database = 'database';
    case Hosting = 'hosting';
    case SmsGateway = 'sms_gateway';
    case PaymentGateway = 'payment_gateway';
    case Api = 'api';
    case Social = 'social';
    case CourseLogin = 'course_login';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Database => 'Database',
            self::Hosting => 'Hosting / cPanel',
            self::SmsGateway => 'SMS Gateway',
            self::PaymentGateway => 'Payment Gateway',
            self::Api => 'API',
            self::Social => 'Social / Platform',
            self::CourseLogin => 'Course Login',
            self::Other => 'Other',
        };
    }
}
