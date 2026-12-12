<?php

namespace App\Enums;

enum UserRole: string
{
    case Student = 'student';
    case Author = 'author';
    case Reviewer = 'reviewer';
    case Admin = 'admin';
}
