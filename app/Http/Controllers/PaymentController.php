<?php
namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{
    public function pay(Request $request)
    {
        // Validate payment information
        $validated = $request->validate([
            'sender_number' => [
                'required',
                'regex:/^01[3-9]\d{8}$/',
            ],

            'transaction_id' => [
                'required',
                'string',
                'min:5',
                'max:30',
                'unique:payments,transaction_id',
            ],

            'screenshot' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png',
                'max:2048',
            ],
        ], [
            'sender_number.required' => 'Please enter your bKash number.',
            'sender_number.regex' => 'Please enter a valid Bangladeshi bKash number.',
            'transaction_id.required' => 'Transaction ID is required.',
            'transaction_id.unique' => 'This Transaction ID has already been submitted.',
            'screenshot.image' => 'Screenshot must be an image.',
            'screenshot.max' => 'Screenshot must not exceed 2MB.',
        ]);

        $user = Auth::user();

        // Find the registration payment created during registration
        $payment = Payment::where('user_id', $user->id)
            ->where('purpose', 'registration')
            ->latest()
            ->first();

        // If no payment exists, create one
        if (!$payment) {
            $payment = Payment::create([
                'user_id' => $user->id,
                'purpose' => 'registration',
                'amount' => 1000,
                'status' => 'pending',
            ]);
        }

        // Upload optional screenshot
        $screenshotPath = null;

        if ($request->hasFile('screenshot')) {
            $screenshotPath = $request->file('screenshot')
                ->store('payment_screenshots', 'public');
        }

        // Save payment information
        $payment->update([
            'amount' => 1000,
            'sender_number' => $validated['sender_number'],
            'transaction_id' => $validated['transaction_id'],
            'screenshot_path' => $screenshotPath,
            'status' => 'pending',
        ]);

        return redirect()
            ->route('onboarding')
            ->with('success', 'Payment submitted successfully! Your payment is pending admin verification.');
    }
}