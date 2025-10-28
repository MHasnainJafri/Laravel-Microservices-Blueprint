<?php

namespace App\Infrastructure\Queue\Jobs;

use App\Domain\Auth\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class SendVerificationEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly string $correlationId = null
    ) {}

    public function handle(): void
    {
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $this->user->id, 'hash' => sha1($this->user->email)]
        );

        Mail::send('emails.verify', [
            'user' => $this->user,
            'verificationUrl' => $verificationUrl,
            'correlationId' => $this->correlationId,
        ], function ($message) {
            $message->to($this->user->email)
                   ->subject('Verify Your Email Address');
        });
    }
}
