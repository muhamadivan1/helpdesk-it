<?php

use App\Enums\TicketStatus;

it('mengizinkan alur normal tiket', function () {
    expect(TicketStatus::Open->canTransitionTo(TicketStatus::InProgress))->toBeTrue()
        ->and(TicketStatus::InProgress->canTransitionTo(TicketStatus::WaitingUser))->toBeTrue()
        ->and(TicketStatus::WaitingUser->canTransitionTo(TicketStatus::InProgress))->toBeTrue()
        ->and(TicketStatus::InProgress->canTransitionTo(TicketStatus::Resolved))->toBeTrue()
        ->and(TicketStatus::Resolved->canTransitionTo(TicketStatus::Closed))->toBeTrue()
        ->and(TicketStatus::Resolved->canTransitionTo(TicketStatus::InProgress))->toBeTrue();
});

it('menolak lompatan status yang tidak valid', function () {
    expect(TicketStatus::Open->canTransitionTo(TicketStatus::Closed))->toBeFalse()
        ->and(TicketStatus::InProgress->canTransitionTo(TicketStatus::Cancelled))->toBeFalse()
        ->and(TicketStatus::Closed->allowedTransitions())->toBe([])
        ->and(TicketStatus::Cancelled->allowedTransitions())->toBe([]);
});

it('menandai status yang masih aktif', function () {
    expect(TicketStatus::activeValues())->toBe(['open', 'in_progress', 'waiting_user'])
        ->and(TicketStatus::Resolved->isActive())->toBeFalse();
});
