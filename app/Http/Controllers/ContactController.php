<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ContactController extends Controller
{
    /**
     * Show the contact form
     */
    public function show()
    {
        return view('contact.index');
    }

    /**
     * Handle contact form submission
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
        ]);

        // TODO: Send email or store message in database
        // For now, just redirect with success message

        return redirect()->route('contact.show')
            ->with('success', 'Merci pour votre message. Nous vous recontacterons bientôt.');
    }

    /**
     * Redirect to WhatsApp chat
     */
    public function whatsapp()
    {
        $whatsappNumber = config('services.whatsapp.number', '212612345678');
        $message = 'Bonjour, je voudrais plus d\'informations sur votre plateforme de trading.';

        $whatsappUrl = 'https://wa.me/' . $whatsappNumber . '?text=' . urlencode($message);

        return redirect($whatsappUrl);
    }
}
