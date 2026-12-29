<?php

namespace App\Http\Controllers;

use App\Mail\ComplaintSubmittedMail;
use App\Models\Complaint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    /**
     * Show the public complaint submission form.
     */
    public function index(): View
    {
        return view('complaints.create');
    }

    /**
     * Validate, save the complaint, then notify the webmaster.
     */
    public function store(Request $request): RedirectResponse
    {
        // Trim extra spaces before validation.
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'email' => trim((string) $request->input('email')),
            'cnic' => trim((string) $request->input('cnic')),
            'complaint' => trim((string) $request->input('complaint')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'cnic' => ['required', 'string', 'regex:/^\d{5}-\d{7}-\d$/'],
            'complaint' => ['required', 'string', 'max:5000'],
        ], [
            'name.required' => 'Full name is required.',
            'email.required' => 'Email address is required.',
            'email.email' => 'Please enter a valid email address.',
            'cnic.required' => 'CNIC is required.',
            'cnic.regex' => 'CNIC must be in the format 00000-0000000-0.',
            'complaint.required' => 'Complaint is required.',
            'complaint.max' => 'Complaint must not exceed 5000 characters.',
        ]);

        try {
            // Save first so a later email failure cannot lose the complaint.
            $complaint = Complaint::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'cnic' => $validated['cnic'],
                'complaint' => $validated['complaint'],
                'status' => Complaint::STATUS_PENDING,
            ]);
        } catch (\Throwable $exception) {
            Log::error('Complaint could not be saved.', [
                'message' => $exception->getMessage(),
            ]);

            return back()
                ->withInput()
                ->with('error', 'Your complaint could not be submitted. Please try again.');
        }

        $this->notifyWebmaster($complaint);

        return redirect()
            ->route('complaints.index')
            ->with('success', 'Your complaint has been submitted successfully.');
    }

    /**
     * Email the webmaster. Failures are logged and do not undo the saved complaint.
     */
    private function notifyWebmaster(Complaint $complaint): void
    {
        try {
            Mail::to(config('mail.complaint.to'))
                ->send(new ComplaintSubmittedMail($complaint));
        } catch (\Throwable $exception) {
            Log::warning('Complaint notification email failed.', [
                'complaint_id' => $complaint->id,
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
