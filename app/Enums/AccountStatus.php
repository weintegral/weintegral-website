<?php

namespace App\Enums;

/**
 * A User's place in the Account lifecycle (see GLOSSARY.md).
 *
 * A User with no status is an unverified Signup.
 */
enum AccountStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Deactivated = 'deactivated';
}
