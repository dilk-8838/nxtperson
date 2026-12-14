<?php

namespace App\Http\Controllers;

use App\Models\CorporateEnquiry;
use App\Services\OutboxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class CorporateEnquiryController extends Controller
{
    /**
     * Handle public career application submission enquiry.
     */
    public function storeCareerEnquiry(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'vertical' => ['nullable', 'string', 'max:60'],
            'message' => ['nullable', 'string', 'max:3000'],
            'resume' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ]);

        $resumePath = null;
        if ($request->hasFile('resume')) {
            $resumePath = $request->file('resume')->store('private/career_resumes');
        }

        $enquiry = CorporateEnquiry::create([
            'enquiry_number' => 'ENQ-CAR-'.date('Ymd').'-'.Str::upper(Str::random(5)),
            'type' => CorporateEnquiry::TYPE_CAREER,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'vertical' => $validated['vertical'] ?? 'general',
            'subject' => 'Career Application',
            'message' => $validated['message'] ?? null,
            'resume_path' => $resumePath,
            'status' => CorporateEnquiry::STATUS_NEW,
        ]);

        $this->enqueueEnquiryNotification($enquiry);

        return redirect()->route('careers.index')
            ->with('success', "Thank you, {$enquiry->name}. Your career application (#{$enquiry->enquiry_number}) has been received.");
    }

    /**
     * Handle public contact enquiry submission.
     */
    public function storeContactEnquiry(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $enquiry = CorporateEnquiry::create([
            'enquiry_number' => 'ENQ-CNT-'.date('Ymd').'-'.Str::upper(Str::random(5)),
            'type' => CorporateEnquiry::TYPE_CONTACT,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'status' => CorporateEnquiry::STATUS_NEW,
        ]);

        $this->enqueueEnquiryNotification($enquiry);

        return redirect()->route('contact.index')
            ->with('success', "Thank you, {$enquiry->name}. Your enquiry (#{$enquiry->enquiry_number}) has been recorded and our team will respond shortly.");
    }

    /**
     * Handle business partnership interest enquiry.
     */
    public function storeBusinessRegistration(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'organization_name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'vertical' => ['nullable', 'string', 'max:60'],
            'message' => ['nullable', 'string', 'max:3000'],
        ]);

        $enquiry = CorporateEnquiry::create([
            'enquiry_number' => 'ENQ-BIZ-'.date('Ymd').'-'.Str::upper(Str::random(5)),
            'type' => CorporateEnquiry::TYPE_BUSINESS_PARTNERSHIP,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'organization_name' => $validated['organization_name'],
            'vertical' => $validated['vertical'] ?? 'agriculture',
            'subject' => 'Business Partnership Interest: '.$validated['organization_name'],
            'message' => $validated['message'] ?? null,
            'status' => CorporateEnquiry::STATUS_NEW,
        ]);

        $this->enqueueEnquiryNotification($enquiry);

        return redirect()->route('partner-network.register')
            ->with('success', "Partnership enquiry (#{$enquiry->enquiry_number}) for {$enquiry->organization_name} has been submitted successfully.");
    }

    protected function enqueueEnquiryNotification(CorporateEnquiry $enquiry): void
    {
        try {
            app(OutboxService::class)->enqueue(
                'CorporateEnquirySubmitted',
                'corporate_enquiry',
                $enquiry->id,
                ['enquiry_id' => $enquiry->id, 'type' => $enquiry->type],
                "corporate_enquiry:{$enquiry->id}"
            );
        } catch (Throwable) {
            // Enquiry persistence must never be rolled back if notification queueing fails.
        }
    }
}
