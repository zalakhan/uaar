<x-mail::message>
# New complaint submitted

A complaint has been submitted through the university website.

**Name:** {{ $complaint->name }}

**Email:** {{ $complaint->email }}

**CNIC:** {{ $complaint->cnic }}

**Complaint:**

{{ $complaint->complaint }}

You can reply directly to this email to contact the complainant.

Thanks,<br>
{{ config('mail.complaint.from.name') }}
</x-mail::message>
