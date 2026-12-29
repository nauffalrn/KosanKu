<?php

namespace App\Http\Controllers;

use App\Actions\Tickets\ReportComplaint;
use App\Exceptions\TicketException;
use App\Http\Requests\ReportComplaintRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Halaman keluhan publik, dibuka dari QR yang ditempel di area kos.
 */
class ComplaintController
{
    public function create(): View
    {
        return view('site.complaint', ['maxPhotos' => ReportComplaintRequest::MAX_PHOTOS]);
    }

    public function store(ReportComplaintRequest $request, ReportComplaint $reportComplaint): RedirectResponse
    {
        try {
            $ticket = $reportComplaint->handle(
                $request->validated('room'),
                $request->validated('phone'),
                $request->validated('title'),
                $request->validated('description'),
                $request->file('photos', []),
            );
        } catch (TicketException $exception) {
            return redirect()->route('complaints.create')->withInput($request->except('photos'))->withErrors(['phone' => $exception->getMessage()]);
        }

        return redirect()->route('complaints.create')->with('sent', $ticket->room->number);
    }
}
