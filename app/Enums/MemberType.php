<?php

namespace App\Enums;

/**
 * The kind of university member an account belongs to (FR-01).
 */
enum MemberType: string
{
    case Student = 'student';
    case Teacher = 'teacher';
    case Tutor = 'tutor';
}
