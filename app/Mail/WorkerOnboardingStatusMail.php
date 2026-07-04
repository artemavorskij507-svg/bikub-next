<?php

namespace App\Mail;

use App\Models\WorkerApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class WorkerOnboardingStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public WorkerApplication $application,
        public string $kind,
        public string $messageText,
    ) {}

    public function build(): self
    {
        return $this->subject('BiKuBe worker onboarding update')
            ->view('emails.worker-onboarding.status')
            ->with([
                'application' => $this->application,
                'kind' => $this->kind,
                'messageText' => $this->messageText,
            ]);
    }
}
