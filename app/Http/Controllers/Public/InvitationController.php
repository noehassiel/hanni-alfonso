<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Invitation;

class InvitationController extends Controller
{
    public function landing()
    {
        return view('public.landing');
    }

    public function show(string $token)
    {
        $invitation = Invitation::where('magic_link_token', $token)
            ->with('guests')
            ->firstOrFail();

        // If the invitation has no email yet and this session hasn't verified OTP, gate them.
        if (! $invitation->email && ! session()->get('otp_verified_'.$invitation->id)) {
            return redirect()->route('invitation.verify', $token);
        }

        $invitation->markAsAccessed();

        return view('public.invitation', compact('invitation'));
    }

    public function verify(string $token)
    {
        $invitation = Invitation::where('magic_link_token', $token)->firstOrFail();

        // Already has email or session verified — go straight to invitation.
        if ($invitation->email || session()->get('otp_verified_'.$invitation->id)) {
            return redirect()->route('invitation.show', $token);
        }

        return view('public.otp-verify', compact('invitation'));
    }

    public function calendarDownload(string $token)
    {
        Invitation::where('magic_link_token', $token)->firstOrFail();

        $date = config('wedding.date');
        $day = str_replace('-', '', $date);
        $start = $day.'T'.str_replace(':', '', config('wedding.start_time')).'00';
        $end = $day.'T'.str_replace(':', '', config('wedding.end_time')).'00';
        $venue = config('wedding.venue').', '.config('wedding.venue_address');
        $maps = config('wedding.maps_url');

        $ics = implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Diego & Elizabeth//Wedding//ES',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            "UID:wedding-diego-elizabeth-{$day}@diego-elizabeth",
            "DTSTART;TZID=America/Mexico_City:{$start}",
            "DTEND;TZID=America/Mexico_City:{$end}",
            'SUMMARY:Boda '.config('wedding.names'),
            'LOCATION:'.str_replace(',', '\\,', $venue),
            'DESCRIPTION:¡Los esperamos en nuestra boda!\\nMapa: '.$maps,
            'END:VEVENT',
            'END:VCALENDAR',
            '',
        ]);

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="boda-diego-elizabeth.ics"',
        ]);
    }
}
