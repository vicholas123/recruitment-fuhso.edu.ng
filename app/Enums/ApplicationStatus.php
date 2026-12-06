<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case Shortlisted = 'shortlisted';
    case CbtInvited = 'cbt_invited';
    case CbtCompleted = 'cbt_completed';
    case Interview = 'interview';
    case Offered = 'offered';
    case Unsuccessful = 'unsuccessful';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Submitted',
            self::UnderReview => 'Under Review',
            self::Shortlisted => 'Shortlisted',
            self::CbtInvited => 'Invited for CBT',
            self::CbtCompleted => 'CBT Completed',
            self::Interview => 'Invited for Interview',
            self::Offered => 'Offered Appointment',
            self::Unsuccessful => 'Not Successful',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Submitted => 'bg-secondary-lt',
            self::UnderReview => 'bg-azure-lt',
            self::Shortlisted => 'bg-purple-lt',
            self::CbtInvited => 'bg-indigo-lt',
            self::CbtCompleted => 'bg-blue-lt',
            self::Interview => 'bg-yellow-lt',
            self::Offered => 'bg-green-lt',
            self::Unsuccessful => 'bg-red-lt',
        };
    }

    /**
     * @return list<self>
     */
    public static function manual(): array
    {
        return [self::UnderReview, self::Shortlisted, self::Interview, self::Offered, self::Unsuccessful];
    }
}
