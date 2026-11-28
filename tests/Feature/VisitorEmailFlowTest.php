<?php

namespace Tests\Feature;

use App\Mail\VisitorRequestAcceptanceEmail;
use App\Mail\VisitorRequestProcessedEmail;
use App\Models\VisitorRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ResendTransport;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Contact form → stored request → scheduled processor emails the team and the visitor.
 */
class VisitorEmailFlowTest extends TestCase
{
    use RefreshDatabase;

    private function makeRequest(): VisitorRequest
    {
        return VisitorRequest::create([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'subject' => 'AI agent or workflow',
            'message' => 'We retype 200 invoices a month.',
        ]);
    }

    public function test_contact_form_stores_an_active_request(): void
    {
        $this->postJson('/api/visitor-request', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'subject' => 'AI agent or workflow',
            'message' => 'We retype 200 invoices a month.',
        ])->assertCreated();

        $this->assertDatabaseHas('visitor_requests', ['email' => 'jane@example.com', 'status' => 'active']);
    }

    public function test_processor_emails_team_and_visitor_then_resolves(): void
    {
        Mail::fake();
        config()->set('mail.visitor_requests', ['to' => ['team@example.com'], 'cc' => ['cc@example.com'], 'bcc' => ['bcc@example.com']]);
        $request = $this->makeRequest();

        $this->artisan('visitor:request-processor')->assertSuccessful();

        Mail::assertSent(VisitorRequestProcessedEmail::class, function ($mail) {
            return $mail->hasTo('team@example.com')
                && $mail->hasCc('cc@example.com')
                && $mail->hasBcc('bcc@example.com')
                && $mail->hasReplyTo('jane@example.com');
        });
        Mail::assertSent(VisitorRequestAcceptanceEmail::class, fn ($mail) => $mail->hasTo('jane@example.com'));
        $this->assertSame('resolved', $request->fresh()->status);
    }

    public function test_failed_send_leaves_request_for_retry(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('provider down'));
        $request = $this->makeRequest();

        $this->artisan('visitor:request-processor')->assertSuccessful();

        $this->assertSame('progress', $request->fresh()->status);
    }

    public function test_emails_render_with_visitor_details(): void
    {
        $team = (new VisitorRequestProcessedEmail('Jane Doe', 'jane@example.com', 'App development', 'Need a portal.'))->render();
        $this->assertStringContainsString('Jane Doe', $team);
        $this->assertStringContainsString('mailto:jane@example.com', $team);
        $this->assertStringContainsString('Need a portal.', $team);

        $visitor = (new VisitorRequestAcceptanceEmail('Jane Doe', 'App development', 'Need a portal.'))->render();
        $this->assertStringContainsString('Thanks, Jane.', $visitor);
        $this->assertStringContainsString('Need a portal.', $visitor);
    }

    public function test_resend_mailer_is_configured(): void
    {
        config()->set('services.resend.key', 're_test_dummy');

        $transport = Mail::mailer('resend')->getSymfonyTransport();

        $this->assertInstanceOf(ResendTransport::class, $transport);
    }
}
