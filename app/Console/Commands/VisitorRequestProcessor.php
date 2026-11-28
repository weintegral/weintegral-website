<?php

namespace App\Console\Commands;

use App\Mail\VisitorRequestAcceptanceEmail;
use App\Mail\VisitorRequestProcessedEmail;
use App\Models\VisitorRequest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Console\Command\Command as CommandAlias;

class VisitorRequestProcessor extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'visitor:request-processor';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process visitor requests and update the visitor status in the database';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        try {
            // Get all the VisitorRequest records with status 'active' and 'progress'
            $visitorRequests = VisitorRequest::whereIn('status', ['active', 'progress'])->get();
            if ($visitorRequests === null) {
                return CommandAlias::SUCCESS;
            }

            $visitorRequests->each(function ($visitorRequest) {
                try {
                    // Notify the team first: if the visitor email then fails, the retry
                    // re-sends an internal note rather than a duplicate to the visitor.
                    $recipients = config('mail.visitor_requests');
                    Mail::to($recipients['to'])
                        ->cc($recipients['cc'])
                        ->bcc($recipients['bcc'])
                        ->send(new VisitorRequestProcessedEmail(
                            (string)$visitorRequest->name,
                            (string)$visitorRequest->email,
                            (string)$visitorRequest->subject,
                            (string)$visitorRequest->message
                        ));

                    // Confirm receipt to the visitor
                    Mail::to($visitorRequest->email, (string)$visitorRequest->name)
                        ->send(new VisitorRequestAcceptanceEmail(
                            (string)$visitorRequest->name,
                            (string)$visitorRequest->subject,
                            (string)$visitorRequest->message
                        ));

                    // Update the status of the visitor request to 'resolved'
                    $visitorRequest->update(['status' => 'resolved']);
                } catch (\Throwable $e) {
                    Log::error('Error processing visitor request: ' . $e->getMessage());
                    $visitorRequest->update(['status' => 'progress']);
                }
            });
        } catch (\Throwable $e) {
            Log::error('Error processing visitor request from Database: ' . $e->getMessage());
            return CommandAlias::FAILURE;
        }

        return CommandAlias::SUCCESS;
    }
}
