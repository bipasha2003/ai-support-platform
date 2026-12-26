<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

#[Signature('mail:test {address : Where to send the test email}')]
#[Description('Send a test email right away, to check the MAIL_ settings in .env')]
class SendTestMailCommand extends Command
{
    public function handle(): int
    {
        try {
            Mail::raw(
                __('Email from :app works.', ['app' => config('app.name')]),
                fn ($message) => $message->to($this->argument('address'))->subject(__('Test email from :app', ['app' => config('app.name')])),
            );
        } catch (TransportExceptionInterface $exception) {
            $this->components->error('The mail server refused: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info('Sent through '.config('mail.mailers.smtp.host').'.');

        return self::SUCCESS;
    }
}
