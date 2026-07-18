<?php

declare(strict_types=1);

namespace Tests\Feature\Account;

use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\Support\SupportReplyToCustomerNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fixture-safe notification + unread-badge test.
 *
 * ROOT CAUSE of earlier fixture failure: the `notifications.id` column is a
 * UUID (NOT NULL, no default). Inserting via Eloquent `create()` without an
 * explicit UUID violated the NOT NULL constraint.
 *
 * The bell badge / toast are fed by DATABASE-channel notifications. The
 * authoritative project class for "support replied" is
 * SupportReplyToCustomerNotification (via() => ['database']). We use it here
 * exactly as the project does (a real SupportTicket + SupportMessage), which
 * lets Laravel generate the UUID. No manual IDs.
 */
final class NotificationBadgeTest extends TestCase
{
    use RefreshDatabase;

    private function makeFixture(): User
    {
        return User::factory()->create([
            'is_test_fixture' => true,
            'preferred_locale' => 'nb',
        ]);
    }

    private function replyNotification(User $customer): SupportReplyToCustomerNotification
    {
        $ticket = SupportTicket::create([
            'ticket_number' => 'SUP-TEST-'.uniqid(),
            'status' => 'open',
            'category' => 'general',
            'subject' => 'Test',
            'customer_id' => $customer->id,
        ]);
        $message = SupportMessage::create([
            'support_ticket_id' => $ticket->id,
            'author_id' => $customer->id,
            'author_type' => 'support',
            'message_type' => 'reply',
            'body' => 'Hello from support',
        ]);
        return new SupportReplyToCustomerNotification($ticket, $message);
    }

    public function test_notification_receives_valid_uuid(): void
    {
        $u = $this->makeFixture();
        $u->notify($this->replyNotification($u));

        $row = $u->notifications()->first();
        $this->assertNotNull($row);
        $this->assertMatchesRegularExpression('/^[0-9a-fA-F-]{36}$/', (string) $row->id);
    }

    public function test_unread_count_increments_and_badge_reflects_it(): void
    {
        $u = $this->makeFixture();
        $this->assertSame(0, $u->unreadNotifications()->count());

        $u->notify($this->replyNotification($u));
        $u->notify($this->replyNotification($u));

        $this->assertSame(2, $u->unreadNotifications()->count());
    }

    public function test_duplicate_notification_not_created_unintentionally(): void
    {
        $u = $this->makeFixture();
        // Two distinct replies => two distinct rows, NOT a single collapsed row.
        $first = $this->replyNotification($u);
        $u->notify($first);
        $second = $this->replyNotification($u);
        $u->notify($second);

        // Each notify persists exactly one new row; nothing folds them.
        $this->assertSame(2, $u->notifications()->count());
    }

    public function test_marking_read_reduces_badge(): void
    {
        $u = $this->makeFixture();
        $u->notify($this->replyNotification($u));
        $this->assertSame(1, $u->unreadNotifications()->count());

        $u->notifications()->first()->markAsRead();

        $this->assertSame(0, $u->unreadNotifications()->count());
    }
}
