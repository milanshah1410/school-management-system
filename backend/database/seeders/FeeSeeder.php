<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\FeeCategory;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FeeSeeder extends Seeder
{
    public function run(): void
    {
        $year    = AcademicYear::where('is_current', true)->first();
        $admin   = User::whereHas('roles', fn($q) => $q->where('name', 'super_admin'))->first();
        $classes = SchoolClass::orderBy('numeric_name')->get();

        // ── Fee Categories ────────────────────────────────────────────
        $tuition   = FeeCategory::create(['name' => 'Tuition Fee',       'description' => 'Monthly tuition fees',             'status' => 'active']);
        $transport = FeeCategory::create(['name' => 'Transport Fee',     'description' => 'School bus/van service fee',       'status' => 'active']);
        $library   = FeeCategory::create(['name' => 'Library Fee',       'description' => 'Annual library usage fee',         'status' => 'active']);
        $activity  = FeeCategory::create(['name' => 'Activity Fee',      'description' => 'Sports and extracurricular fee',   'status' => 'active']);
        $exam      = FeeCategory::create(['name' => 'Examination Fee',   'description' => 'Annual examination fee',           'status' => 'active']);
        $misc      = FeeCategory::create(['name' => 'Miscellaneous Fee', 'description' => 'Other miscellaneous charges',      'status' => 'active']);

        // ── Fee Structures per class (tuition increases with class) ───
        $tuitionAmounts = [6 => 3500, 7 => 3700, 8 => 4000, 9 => 4500, 10 => 5000];

        foreach ($classes as $cls) {
            $classNum = $cls->numeric_name;

            FeeStructure::create([
                'academic_year_id' => $year->id,
                'class_id'         => $cls->id,
                'fee_category_id'  => $tuition->id,
                'name'             => 'Tuition Fee - Class ' . $classNum,
                'amount'           => $tuitionAmounts[$classNum],
                'frequency'        => 'monthly',
                'due_day'          => 10,
                'status'           => 'active',
            ]);

            FeeStructure::create([
                'academic_year_id' => $year->id,
                'class_id'         => $cls->id,
                'fee_category_id'  => $transport->id,
                'name'             => 'Transport Fee - Class ' . $classNum,
                'amount'           => 1500,
                'frequency'        => 'monthly',
                'due_day'          => 10,
                'status'           => 'active',
            ]);

            FeeStructure::create([
                'academic_year_id' => $year->id,
                'class_id'         => $cls->id,
                'fee_category_id'  => $library->id,
                'name'             => 'Library Fee - Class ' . $classNum,
                'amount'           => 2000,
                'frequency'        => 'yearly',
                'due_day'          => null,
                'status'           => 'active',
            ]);

            FeeStructure::create([
                'academic_year_id' => $year->id,
                'class_id'         => $cls->id,
                'fee_category_id'  => $exam->id,
                'name'             => 'Examination Fee - Class ' . $classNum,
                'amount'           => 1000,
                'frequency'        => 'yearly',
                'due_day'          => null,
                'status'           => 'active',
            ]);

            FeeStructure::create([
                'academic_year_id' => $year->id,
                'class_id'         => $cls->id,
                'fee_category_id'  => $activity->id,
                'name'             => 'Activity Fee - Class ' . $classNum,
                'amount'           => 2500,
                'frequency'        => 'yearly',
                'due_day'          => null,
                'status'           => 'active',
            ]);
        }

        // ── Assign annual fees to every student ───────────────────────
        // Yearly fee = Tuition*12 + Transport*12 + Library + Exam + Activity
        $students = Student::with(['schoolClass'])->get();

        foreach ($students as $student) {
            $cls = $student->schoolClass;
            if (! $cls) continue;
            $classNum = $cls->numeric_name ?? 6;

            $tuitionAmount   = $tuitionAmounts[$classNum] ?? 3500;
            $annualTuition   = $tuitionAmount * 12;
            $annualTransport = 1500 * 12;
            $annualLibrary   = 2000;
            $annualExam      = 1000;
            $annualActivity  = 2500;
            $totalFee        = $annualTuition + $annualTransport + $annualLibrary + $annualExam + $annualActivity;

            // Find fee structure for tuition
            $feeStructure = FeeStructure::where('class_id', $cls->id)
                ->where('academic_year_id', $year->id)
                ->where('fee_category_id', $tuition->id)
                ->first();

            if (! $feeStructure) continue;

            // Randomise: paid, partial, or pending
            $paymentStatus = ['paid', 'paid', 'paid', 'partial', 'partial', 'pending'][ rand(0, 5)];

            $paidAmount = 0;
            if ($paymentStatus === 'paid') {
                $paidAmount = $totalFee;
            } elseif ($paymentStatus === 'partial') {
                // Paid 1-11 months of tuition + transport
                $monthsPaid  = rand(3, 11);
                $paidAmount  = ($tuitionAmount + 1500) * $monthsPaid + $annualLibrary + $annualExam + $annualActivity;
                $paidAmount  = min($paidAmount, $totalFee);
            }

            $balanceAmount = $totalFee - $paidAmount;

            $studentFee = StudentFee::create([
                'student_id'       => $student->id,
                'fee_structure_id' => $feeStructure->id,
                'academic_year_id' => $year->id,
                'original_amount'  => $totalFee,
                'discount_amount'  => 0,
                'net_amount'       => $totalFee,
                'paid_amount'      => $paidAmount,
                'balance_amount'   => $balanceAmount,
                'status'           => $paymentStatus === 'paid' ? 'paid' : ($paidAmount > 0 ? 'partial' : 'pending'),
            ]);

            // Record payment if something was paid
            if ($paidAmount > 0) {
                $methods = ['cash', 'online', 'bank_transfer', 'upi'];

                FeePayment::create([
                    'student_id'      => $student->id,
                    'student_fee_id'  => $studentFee->id,
                    'receipt_number'  => 'RCP' . date('Ymd') . strtoupper(Str::random(6)),
                    'amount'          => $paidAmount,
                    'payment_date'    => '2024-04-15',
                    'payment_method'  => $methods[rand(0, 3)],
                    'transaction_id'  => 'TXN' . strtoupper(Str::random(10)),
                    'payment_gateway' => 'manual',
                    'status'          => 'success',
                    'remarks'         => 'Fee payment for 2024-25',
                    'collected_by'    => $admin?->id,
                ]);

                // Partial payers: additional installment
                if ($paymentStatus === 'partial' && rand(0, 1)) {
                    $extra = min($totalFee - $paidAmount, ($tuitionAmount + 1500) * rand(1, 3));
                    if ($extra > 0) {
                        FeePayment::create([
                            'student_id'      => $student->id,
                            'student_fee_id'  => $studentFee->id,
                            'receipt_number'  => 'RCP' . date('Ymd') . strtoupper(Str::random(6)),
                            'amount'          => $extra,
                            'payment_date'    => '2024-08-10',
                            'payment_method'  => $methods[rand(0, 3)],
                            'transaction_id'  => 'TXN' . strtoupper(Str::random(10)),
                            'payment_gateway' => 'manual',
                            'status'          => 'success',
                            'collected_by'    => $admin?->id,
                        ]);

                        $studentFee->paid_amount    += $extra;
                        $studentFee->balance_amount -= $extra;
                        if ($studentFee->balance_amount <= 0) {
                            $studentFee->status = 'paid';
                        }
                        $studentFee->save();
                    }
                }
            }
        }
    }
}
