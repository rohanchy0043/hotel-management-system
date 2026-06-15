<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:3000'],
        ]);
        $recipient = Hotel::query()->value('email');
        if (! $recipient) {
            return back()->withErrors(['contact' => 'The hotel contact address has not been configured yet.'])->withInput();
        }

        Mail::raw("From: {$data['name']} <{$data['email']}>\n\n{$data['message']}", function ($mail) use ($recipient, $data) {
            $mail->to($recipient)->replyTo($data['email'], $data['name'])->subject('StayEase website enquiry');
        });

        return back()->with('contact_sent', 'Thank you. Your message has been sent to our team.');
    }
}
