@extends('layouts.public')

@section('title', 'Complaint Submission')

@section('content')
    <div class="public-card">
        <aside class="public-card__aside" aria-label="Complaint steps">
            <h2 class="public-card__aside-title">Submit a complaint</h2>
            <p class="public-card__aside-text">
                Share your concern with the university. Please provide accurate contact details so we can follow up.
            </p>
            <ul class="public-card__aside-steps">
                <li><span class="public-card__step-dot is-active" aria-hidden="true"></span> Enter your details</li>
                <li><span class="public-card__step-dot" aria-hidden="true"></span> Describe the complaint</li>
                <li><span class="public-card__step-dot" aria-hidden="true"></span> Receive confirmation</li>
            </ul>
        </aside>

        <div class="public-card__body">
            <h2 class="public-card__heading">Complaint Submission</h2>
            <p class="public-card__subtitle">
                Fill in the form below. All fields are required.
            </p>

            @if (session('success'))
                <x-public.alert type="success">{{ session('success') }}</x-public.alert>
            @endif

            @if (session('error'))
                <x-public.alert type="danger">{{ session('error') }}</x-public.alert>
            @endif

            <form method="POST" action="{{ route('complaints.store') }}" id="complaint-form" novalidate>
                @csrf

                <div class="public-form-grid public-form-grid--two">
                    <x-public.input
                        name="name"
                        label="Full Name"
                        maxlength="255"
                        autocomplete="name"
                        placeholder="Enter your full name"
                        required
                    />

                    <x-public.input
                        name="email"
                        type="email"
                        label="Email Address"
                        maxlength="255"
                        autocomplete="email"
                        placeholder="name@example.com"
                        required
                    />
                </div>

                <div class="public-form-grid" style="margin-top: 1rem;">
                    <x-public.input
                        name="cnic"
                        label="CNIC"
                        maxlength="15"
                        inputmode="numeric"
                        autocomplete="off"
                        placeholder="00000-0000000-0"
                        required
                    />

                    <div>
                        <x-public.textarea
                            name="complaint"
                            label="Complaint"
                            rows="8"
                            maxlength="5000"
                            placeholder="Describe your complaint (maximum 5000 characters)"
                            required
                        />
                        <p class="public-char-count" id="complaint-char-count" aria-live="polite">0 / 5000 characters</p>
                    </div>
                </div>

                <div class="public-form-actions">
                    <x-public.button type="submit">Submit Complaint</x-public.button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const complaintForm = document.getElementById('complaint-form');
        const cnicInput = document.getElementById('cnic');
        const complaintInput = document.getElementById('complaint');
        const charCount = document.getElementById('complaint-char-count');
        const cnicPattern = /^\d{5}-\d{7}-\d$/;
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        function formatCnic(value) {
            const digits = String(value || '').replace(/\D+/g, '').slice(0, 13);
            if (digits.length <= 5) {
                return digits;
            }
            if (digits.length <= 12) {
                return digits.slice(0, 5) + '-' + digits.slice(5);
            }
            return digits.slice(0, 5) + '-' + digits.slice(5, 12) + '-' + digits.slice(12);
        }

        function updateCharCount() {
            if (!complaintInput || !charCount) {
                return;
            }
            charCount.textContent = complaintInput.value.length + ' / 5000 characters';
        }

        function fieldMessage(control) {
            const value = String(control.value || '').trim();

            if (!value) {
                return 'This field is required.';
            }
            if (control.name === 'email' && !emailPattern.test(value)) {
                return 'Please enter a valid email address.';
            }
            if (control.name === 'cnic' && !cnicPattern.test(value)) {
                return 'CNIC must be in the format 00000-0000000-0.';
            }
            if (control.name === 'complaint' && value.length > 5000) {
                return 'Complaint must not exceed 5000 characters.';
            }

            return '';
        }

        function setFieldState(control, message) {
            const field = control.closest('.public-field');
            if (!field) {
                return;
            }

            const clientError = field.querySelector('[data-client-error]');
            const serverError = field.querySelector('.public-field-error:not(.public-field-error--client)');
            const isInvalid = message !== '';

            control.classList.toggle('is-invalid', isInvalid);
            if (clientError && !serverError) {
                clientError.textContent = message || 'This field is required.';
                clientError.classList.toggle('is-visible', isInvalid);
            }
        }

        function validateComplaintForm() {
            let valid = true;
            let firstInvalid = null;

            complaintForm.querySelectorAll('[required]').forEach((control) => {
                const message = fieldMessage(control);
                setFieldState(control, message);
                if (message) {
                    valid = false;
                    if (!firstInvalid) {
                        firstInvalid = control;
                    }
                }
            });

            if (!valid && firstInvalid) {
                firstInvalid.focus();
            }

            return valid;
        }

        if (cnicInput) {
            cnicInput.addEventListener('input', () => {
                cnicInput.value = formatCnic(cnicInput.value);
            });
        }

        if (complaintInput) {
            complaintInput.addEventListener('input', updateCharCount);
            updateCharCount();
        }

        if (complaintForm) {
            complaintForm.addEventListener('submit', (event) => {
                if (!validateComplaintForm()) {
                    event.preventDefault();
                }
            });

            complaintForm.addEventListener('input', (event) => {
                const control = event.target;
                if (!control || !control.closest('.public-field') || !control.hasAttribute('required')) {
                    return;
                }
                setFieldState(control, fieldMessage(control));
            });
        }
    </script>
@endpush
