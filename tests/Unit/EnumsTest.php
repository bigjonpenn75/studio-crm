<?php

namespace Tests\Unit;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use PHPUnit\Framework\TestCase;

class EnumsTest extends TestCase
{
    public function test_only_office_roles_can_use_the_crm(): void
    {
        $this->assertTrue(UserRole::Admin->canUseCrm());
        $this->assertTrue(UserRole::FrontDesk->canUseCrm());
        $this->assertFalse(UserRole::Artist->canUseCrm());
    }

    public function test_cancelled_and_expired_bookings_never_occupy_the_diary(): void
    {
        $this->assertNotContains(BookingStatus::Cancelled, BookingStatus::occupying());
        $this->assertNotContains(BookingStatus::Expired, BookingStatus::occupying());
        $this->assertSame('No-show', BookingStatus::NoShow->label());
    }
}
