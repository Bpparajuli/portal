<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Application;
use App\Models\ConsultancyInvoice;
use App\Models\Student;
use App\Models\UniversityPayment;
use App\Models\User;
use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CrmUniversityPaymentController extends Controller
{
    public function __construct(
        private readonly FileUploadService $fileUploadService,
    ) {
        $this->middleware('auth');
        $this->middleware(\App\Http\Middleware\IsAdmin::class)->only(['destroy']);
    }

    // =========================================================================
    // LISTING (admin / admin-staff)
    // =========================================================================
    public function index(Request $request)
    {
        abort_unless(Auth::user()->is_admin || Auth::user()->is_admin_staff, 403);

        $query = UniversityPayment::with(['student', 'university', 'course', 'creator', 'invoice']);

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->student_id);
        }
        if ($request->filled('university_id')) {
            $query->where('university_id', $request->university_id);
        }
        if ($request->filled('course_id')) {
            $query->where('course_id', $request->course_id);
        }
        if ($request->filled('intake')) {
            $query->where('intake', $request->intake);
        }
        if ($request->filled('currency')) {
            $query->where('currency', $request->currency);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('payment_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('payment_date', '<=', $request->date_to);
        }
        if ($request->filled('amount_min')) {
            $query->where('amount', '>=', $request->amount_min);
        }
        if ($request->filled('amount_max')) {
            $query->where('amount', '<=', $request->amount_max);
        }
        if ($request->filled('invoice_status') && Auth::user()->is_admin) {
            if ($request->invoice_status === 'with_invoice') {
                $query->whereHas('invoice');
            } elseif ($request->invoice_status === 'without_invoice') {
                $query->whereDoesntHave('invoice');
            }
        }
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('student', function ($s) use ($search) {
                        $s->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $payments = $query->orderByDesc('payment_date')->orderByDesc('id')->paginate(20)->withQueryString();

        $students = Student::orderBy('first_name')->get(['id', 'first_name', 'last_name']);
        $universities = \App\Models\University::orderBy('name')->get(['id', 'name']);
        $courses = \App\Models\Course::orderBy('title')->get(['id', 'title', 'university_id']);
        $intakes = UniversityPayment::whereNotNull('intake')->distinct()->orderBy('intake')->pluck('intake');
        $currencies = UniversityPayment::distinct()->orderBy('currency')->pluck('currency');

        return view('crm.university-payments.index', compact(
            'payments', 'students', 'universities', 'courses', 'intakes', 'currencies'
        ));
    }

    // =========================================================================
    // APPLICATIONS for a student (populate academic info)
    // =========================================================================
    public function applications(Student $student)
    {
        $this->authorizeStudent($student);

        $applications = $student->applications()
            ->with(['university', 'course'])
            ->orderByDesc('id')
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'application_number' => $a->application_number,
                'university_id' => $a->university_id,
                'university' => $a->university?->name,
                'course_id' => $a->course_id,
                'course' => $a->course?->title,
                'intake' => $a->intake ?: $a->course?->intakes,
            ]);

        return response()->json($applications);
    }

    // =========================================================================
    // STORE
    // =========================================================================
    public function store(Request $request, Student $student)
    {
        $this->authorizeStudent($student);

        $request->validate([
            'application_id' => 'required|exists:applications,id',
            'amount' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'payment_date' => 'required|date',
            'reference_number' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'receipt_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        [$application, $academic, $error] = $this->resolveAcademic($request->application_id, $student);
        if ($error) {
            return response()->json(['success' => false, 'message' => $error], 422);
        }

        try {
            $receiptPath = null;
            if ($request->hasFile('receipt_file')) {
                $agent = $student->agent ?? Auth::user();
                $receiptPath = $this->fileUploadService->uploadUniversityPaymentReceipt(
                    $request->file('receipt_file'), $agent, $student
                );
            }

            $payment = UniversityPayment::create([
                'student_id' => $student->id,
                'application_id' => $application->id,
                'university_id' => $academic['university_id'],
                'course_id' => $academic['course_id'],
                'intake' => $academic['intake'],
                'amount' => round((float) $request->amount, 2),
                'currency' => strtoupper($request->currency),
                'payment_date' => $request->payment_date,
                'reference_number' => $request->reference_number,
                'description' => $request->description,
                'receipt_file' => $receiptPath,
                'created_by' => Auth::id(),
            ]);

            Activity::create([
                'user_id' => Auth::id(),
                'type' => 'university_payment_added',
                'description' => 'University payment added: ' . $payment->currency . ' ' . number_format((float) $payment->amount, 2) . ' for ' . $student->full_name,
                'notifiable_id' => $student->id,
                'link' => route('crm.students.show', $student),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'University payment recorded.',
                'data' => $this->formatPayment($payment->fresh()),
            ]);
        } catch (\Throwable $e) {
            Log::error('University payment store failed: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to save payment: ' . $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // SHOW (JSON for edit modal)
    // =========================================================================
    public function show(Student $student, UniversityPayment $payment)
    {
        $this->authorizeStudent($student);
        abort_unless((int) $payment->student_id === (int) $student->id, 404);

        return response()->json($this->formatPayment($payment));
    }

    // =========================================================================
    // DETAIL PAGE
    // =========================================================================
    public function detail(UniversityPayment $payment)
    {
        $payment->load(['student', 'university', 'course', 'creator', 'invoice']);
        $this->authorizeStudent($payment->student);

        $invoice = $payment->invoice;

        return view('crm.university-payments.show', compact('payment', 'invoice'));
    }

    // =========================================================================
    // UPDATE
    // =========================================================================
    public function update(Request $request, Student $student, UniversityPayment $payment)
    {
        $this->authorizeStudent($student);
        abort_unless((int) $payment->student_id === (int) $student->id, 404);

        $request->validate([
            'application_id' => 'required|exists:applications,id',
            'amount' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'payment_date' => 'required|date',
            'reference_number' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'receipt_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        [$application, $academic, $error] = $this->resolveAcademic($request->application_id, $student);
        if ($error) {
            return response()->json(['success' => false, 'message' => $error], 422);
        }

        try {
            $data = [
                'application_id' => $application->id,
                'university_id' => $academic['university_id'],
                'course_id' => $academic['course_id'],
                'intake' => $academic['intake'],
                'amount' => round((float) $request->amount, 2),
                'currency' => strtoupper($request->currency),
                'payment_date' => $request->payment_date,
                'reference_number' => $request->reference_number,
                'description' => $request->description,
            ];

            if ($request->boolean('remove_receipt') && $payment->receipt_file) {
                Storage::disk('public')->delete($payment->receipt_file);
                $data['receipt_file'] = null;
            }

            if ($request->hasFile('receipt_file')) {
                $agent = $student->agent ?? Auth::user();
                $data['receipt_file'] = $this->fileUploadService->uploadUniversityPaymentReceipt(
                    $request->file('receipt_file'), $agent, $student, $payment->receipt_file
                );
            }

            $payment->update($data);

            return response()->json([
                'success' => true,
                'message' => 'University payment updated.',
                'data' => $this->formatPayment($payment->fresh()),
            ]);
        } catch (\Throwable $e) {
            Log::error('University payment update failed: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to update payment: ' . $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // DESTROY (admin only via middleware)
    // =========================================================================
    public function destroy(Student $student, UniversityPayment $payment)
    {
        abort_unless((int) $payment->student_id === (int) $student->id, 404);

        try {
            if ($payment->receipt_file) {
                Storage::disk('public')->delete($payment->receipt_file);
            }

            // The invoice (if any) keeps its snapshot; FK is nullOnDelete.
            $payment->delete();

            return response()->json(['success' => true, 'message' => 'University payment deleted.']);
        } catch (\Throwable $e) {
            Log::error('University payment delete failed: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to delete payment.'], 500);
        }
    }

    // =========================================================================
    // DOWNLOAD RECEIPT
    // =========================================================================
    public function downloadReceipt(Student $student, UniversityPayment $payment)
    {
        $this->authorizeStudent($student);
        abort_unless((int) $payment->student_id === (int) $student->id, 404);

        if (! $payment->receipt_file || ! Storage::disk('public')->exists($payment->receipt_file)) {
            abort(404);
        }

        return Storage::disk('public')->download($payment->receipt_file);
    }

    // =========================================================================
    // GENERATE CONSULTANCY INVOICE (admin / admin-staff)
    // =========================================================================
    public function generateInvoice(Request $request, Student $student, UniversityPayment $payment)
    {
        $user = Auth::user();
        abort_unless($user->is_admin, 403, 'Only admins can generate invoices.');
        $this->authorizeStudent($student);
        abort_unless((int) $payment->student_id === (int) $student->id, 404);

        if ($payment->invoice) {
            return response()->json(['success' => false, 'message' => 'An invoice already exists for this payment.'], 422);
        }

        $request->validate([
            'consultancy_percentage' => 'nullable|numeric|min:0|max:100',
            'invoice_amount' => 'nullable|numeric|min:0',
            'invoice_date' => 'nullable|date',
        ]);

        $base = round((float) $payment->amount, 2);
        $percentage = $request->filled('consultancy_percentage') ? round((float) $request->consultancy_percentage, 2) : null;

        if ($request->filled('invoice_amount') && (float) $request->invoice_amount > 0) {
            $invoiceAmount = round((float) $request->invoice_amount, 2);
        } elseif ($percentage !== null) {
            $invoiceAmount = round($base * $percentage / 100, 2);
        } else {
            return response()->json(['success' => false, 'message' => 'Enter a percentage or an invoice amount.'], 422);
        }

        if ($invoiceAmount <= 0) {
            return response()->json(['success' => false, 'message' => 'Invoice amount must be greater than 0.'], 422);
        }

        $payload = [
            'university_payment_id' => $payment->id,
            'student_id' => $student->id,
            'application_id' => $payment->application_id,
            'university_id' => $payment->university_id,
            'course_id' => $payment->course_id,
            'intake' => $payment->intake,
            'university_payment_amount' => $base,
            'currency' => $payment->currency,
            'consultancy_percentage' => $percentage,
            'invoice_amount' => $invoiceAmount,
            'invoice_date' => $request->input('invoice_date') ?: now()->toDateString(),
            'status' => 'issued',
            'created_by' => $user->id,
        ];

        try {
            $invoice = $this->createInvoiceWithUniqueNumber($payload);
        } catch (\Throwable $e) {
            Log::error('Invoice generation failed: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to generate invoice: ' . $e->getMessage()], 500);
        }

        Activity::create([
            'user_id' => $user->id,
            'type' => 'consultancy_invoice_generated',
            'description' => 'Consultancy invoice ' . $invoice->invoice_number . ' generated for ' . $student->full_name,
            'notifiable_id' => $student->id,
            'link' => route('crm.students.show', $student),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Invoice ' . $invoice->invoice_number . ' generated.',
            'data' => [
                'id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'invoice_amount' => (float) $invoice->invoice_amount,
                'currency' => $invoice->currency,
                'print_url' => route('crm.invoices.print', $invoice),
                'pdf_url' => route('crm.invoices.pdf', $invoice),
            ],
        ]);
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    /** Create the invoice with a unique number (retry on race). */
    private function createInvoiceWithUniqueNumber(array $payload): ConsultancyInvoice
    {
        $attempts = 0;

        while (true) {
            $attempts++;

            try {
                return DB::transaction(function () use ($payload) {
                    $payload['invoice_number'] = ConsultancyInvoice::generateInvoiceNumber();
                    return ConsultancyInvoice::create($payload);
                });
            } catch (\Illuminate\Database\QueryException $e) {
                // Duplicate invoice_number (race) — retry a few times.
                if ($attempts >= 5) {
                    throw $e;
                }
                usleep(50000);
            }
        }
    }

    /**
     * Resolve academic info from an application (no manual entry).
     * Returns [application, academic, error].
     */
    private function resolveAcademic($applicationId, Student $student): array
    {
        $application = Application::with(['university', 'course'])
            ->where('student_id', $student->id)
            ->find($applicationId);

        if (! $application) {
            return [null, null, 'The selected application does not belong to this student.'];
        }

        if (! $application->university_id || ! $application->university) {
            return [null, null, 'The selected application has no university. Please complete the application first.'];
        }

        if (! $application->course_id || ! $application->course) {
            return [null, null, 'The selected application has no course. Please complete the application first.'];
        }

        $intake = $application->intake ?: $application->course->intakes;
        if (! $intake) {
            return [null, null, 'The selected application has no Intake set. Please update the application or course first.'];
        }

        return [$application, [
            'university_id' => $application->university_id,
            'course_id' => $application->course_id,
            'intake' => $intake,
        ], null];
    }

    private function formatPayment(UniversityPayment $payment): array
    {
        $payment->loadMissing(['invoice', 'student', 'application', 'university', 'course']);
        $isAdmin = Auth::user()?->is_admin;

        return [
            'id' => $payment->id,
            'student_id' => $payment->student_id,
            'student_name' => $payment->student?->full_name,
            'application_id' => $payment->application_id,
            'application_number' => $payment->application?->application_number,
            'university_id' => $payment->university_id,
            'university' => $payment->university?->name,
            'course_id' => $payment->course_id,
            'course' => $payment->course?->title,
            'intake' => $payment->intake,
            'amount' => (float) $payment->amount,
            'currency' => $payment->currency,
            'payment_date' => optional($payment->payment_date)->format('Y-m-d'),
            'reference_number' => $payment->reference_number,
            'description' => $payment->description,
            'receipt_file' => $payment->receipt_file,
            'invoice' => ($isAdmin && $payment->invoice) ? [
                'id' => $payment->invoice->id,
                'invoice_number' => $payment->invoice->invoice_number,
                'invoice_amount' => (float) $payment->invoice->invoice_amount,
                'currency' => $payment->invoice->currency,
                'print_url' => route('crm.invoices.print', $payment->invoice),
                'pdf_url' => route('crm.invoices.pdf', $payment->invoice),
            ] : null,
        ];
    }

    /** Same student-access rules as CrmStudentController. */
    private function authorizeStudent(?Student $student): void
    {
        $user = Auth::user();

        if (! $user || ! $student) {
            abort(403, 'Unauthorized access');
        }

        if ($user->is_admin) {
            return;
        }
        if ($user->is_admin_staff) {
            return;
        }
        if ($user->is_agent) {
            $staffIds = User::where('parent_id', $user->id)->where('role', 'staff')->pluck('id');
            abort_unless($student->agent_id === $user->id || $staffIds->contains($student->agent_id), 403, 'Unauthorized access');
            return;
        }
        if ($user->is_agent_staff) {
            abort_unless(in_array($student->agent_id, [$user->id, $user->parent_id]), 403, 'Unauthorized access');
            return;
        }
        if ($user->is_staff) {
            abort_unless($student->agent_id === $user->id, 403, 'Unauthorized access');
            return;
        }

        abort(403, 'Unauthorized access');
    }
}
