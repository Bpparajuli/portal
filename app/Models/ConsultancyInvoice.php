<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConsultancyInvoice extends Model
{
    use HasFactory;

    protected $table = 'consultancy_invoices';

    protected $fillable = [
        'university_payment_id',
        'invoice_number',
        'student_id',
        'application_id',
        'university_id',
        'course_id',
        'intake',
        'university_payment_amount',
        'currency',
        'consultancy_percentage',
        'invoice_amount',
        'invoice_date',
        'status',
        'created_by',
    ];

    protected $casts = [
        'university_payment_amount' => 'decimal:2',
        'consultancy_percentage' => 'decimal:2',
        'invoice_amount' => 'decimal:2',
        'invoice_date' => 'date',
    ];

    public function payment()
    {
        return $this->belongsTo(UniversityPayment::class, 'university_payment_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function application()
    {
        return $this->belongsTo(Application::class);
    }

    public function university()
    {
        return $this->belongsTo(University::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Generate a safe sequential invoice number: INV-YYYY-0001.
     * Must be called inside a DB transaction; retries handle rare races.
     */
    public static function generateInvoiceNumber(): string
    {
        $prefix = 'INV-' . date('Y') . '-';

        $last = static::where('invoice_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('invoice_number');

        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Human-friendly label with snapshot fallbacks.
     */
    public function getUniversityLabelAttribute(): string
    {
        return $this->university?->name ?: '—';
    }
}
