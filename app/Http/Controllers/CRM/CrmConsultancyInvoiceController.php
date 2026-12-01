<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Models\ConsultancyInvoice;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class CrmConsultancyInvoiceController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /** HTML print view (also rendered into the PDF). */
    public function print(ConsultancyInvoice $invoice)
    {
        abort_unless(Auth::user()?->is_admin, 403, 'Only admins can access invoices.');
        $invoice->load(['student', 'university', 'course', 'creator', 'payment']);
        $this->authorizeStudent($invoice->student);

        return view('crm.invoices.print', ['invoice' => $invoice, 'forPdf' => false]);
    }

    /** Download as PDF using the already-installed dompdf. */
    public function pdf(ConsultancyInvoice $invoice)
    {
        abort_unless(Auth::user()?->is_admin, 403, 'Only admins can access invoices.');
        $invoice->load(['student', 'university', 'course', 'creator', 'payment']);
        $this->authorizeStudent($invoice->student);

        try {
            $html = view('crm.invoices.print', ['invoice' => $invoice, 'forPdf' => true])->render();

            $pdf = app('dompdf.wrapper');
            $pdf->loadHTML($html);

            return $pdf->download('Invoice-' . $invoice->invoice_number . '.pdf');
        } catch (\Throwable $e) {
            return redirect()->route('crm.invoices.print', $invoice)
                ->with('error', 'PDF generation failed: ' . $e->getMessage());
        }
    }

    public function show(ConsultancyInvoice $invoice)
    {
        abort_unless(Auth::user()?->is_admin, 403, 'Only admins can access invoices.');
        return redirect()->route('crm.invoices.print', $invoice);
    }

    /** Same student-access rules used across the CRM. */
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
