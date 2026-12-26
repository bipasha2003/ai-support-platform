<?php

use App\Mail\OneTimeCodeMail;
use Illuminate\Support\Facades\Mail;

test('demo addresses are skipped only when a real mail server is used', function (string $host, string $address, int $sent) {
    config(['mail.mailers.smtp.host' => $host]);

    Mail::to($address)->sendNow(new OneTimeCodeMail('Nextup', '123456'));

    expect(app('mailer')->getSymfonyTransport()->messages())->toHaveCount($sent);
})->with([
    'demo address, real server' => ['smtp.gmail.com', 'rahul@example.test', 0],
    'real address, real server' => ['smtp.gmail.com', 'someone@example.com', 1],
    'demo address, Mailpit' => ['mailpit', 'rahul@example.test', 1],
]);
