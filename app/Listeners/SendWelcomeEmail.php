<?php

namespace App\Listeners;

use App\Mail\WelcomeMailable;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Mail;

class SendWelcomeEmail
{
    public function handle(Registered $event): void
    {
        Mail::to($event->user->email)->send(new WelcomeMailable($event->user));
    }
}
