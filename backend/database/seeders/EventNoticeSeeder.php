<?php

namespace Database\Seeders;

use App\Models\Holiday;
use App\Models\Notice;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use Carbon\Carbon;

class EventNoticeSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::whereHas('roles', fn($q) => $q->where('name', 'super_admin'))->first();

        // ── National & School Holidays ────────────────────────────────
        $holidays = [
            ['name' => 'Republic Day',            'date' => '2025-01-26', 'type' => 'national', 'description' => 'National Holiday'],
            ['name' => 'Holi',                    'date' => '2025-03-14', 'type' => 'national', 'description' => 'Festival of Colors'],
            ['name' => 'Good Friday',             'date' => '2025-04-18', 'type' => 'national', 'description' => 'Christian Holiday'],
            ['name' => 'Independence Day',        'date' => '2024-08-15', 'type' => 'national', 'description' => 'National Holiday'],
            ['name' => 'Gandhi Jayanti',          'date' => '2024-10-02', 'type' => 'national', 'description' => 'National Holiday'],
            ['name' => 'Diwali',                  'date' => '2024-11-01', 'end_date' => '2024-11-05', 'type' => 'national', 'description' => 'Festival of Lights'],
            ['name' => 'Christmas',               'date' => '2024-12-25', 'type' => 'national', 'description' => 'Christian Holiday'],
            ['name' => 'New Year',                'date' => '2025-01-01', 'type' => 'national', 'description' => 'New Year Holiday'],
            ['name' => 'Summer Vacation',         'date' => '2024-05-01', 'end_date' => '2024-05-31', 'type' => 'school', 'description' => 'Summer vacation for students'],
            ['name' => 'Winter Break',            'date' => '2024-12-26', 'end_date' => '2024-12-31', 'type' => 'school', 'description' => 'Winter break holiday'],
            ['name' => 'Annual Sports Day',       'date' => '2024-12-14', 'type' => 'school', 'description' => 'School Annual Sports Day'],
            ['name' => 'Teachers Day',            'date' => '2024-09-05', 'type' => 'school', 'description' => 'Celebration of Teachers Day'],
        ];

        foreach ($holidays as $h) {
            Holiday::create([
                'name'        => $h['name'],
                'date'        => $h['date'],
                'end_date'    => $h['end_date'] ?? null,
                'type'        => $h['type'],
                'description' => $h['description'],
            ]);
        }

        // ── School Events (relative to today so they appear on dashboard) ──
        $now = Carbon::now();
        $events = [
            ['title' => 'Annual Sports Day',           'description' => 'Annual sports day with inter-house competitions: athletics, cricket, football, and indoor games.', 'start' => $now->copy()->addDays(12)->setTime(8,0),  'end' => $now->copy()->addDays(12)->setTime(17,0),  'venue' => 'School Ground',       'color' => '#22c55e', 'type' => 'sports'],
            ['title' => 'Science Exhibition',           'description' => 'Students showcase science projects and experiments. Open to parents.', 'start' => $now->copy()->addDays(20)->setTime(9,0),  'end' => $now->copy()->addDays(20)->setTime(16,0), 'venue' => 'School Hall',         'color' => '#3b82f6', 'type' => 'school_event'],
            ['title' => 'Annual Cultural Program',      'description' => 'Annual cultural program with dance, music, drama, and art exhibitions.', 'start' => $now->copy()->addDays(35)->setTime(17,0), 'end' => $now->copy()->addDays(35)->setTime(21,0), 'venue' => 'School Auditorium',   'color' => '#f59e0b', 'type' => 'cultural'],
            ['title' => 'Parent-Teacher Meeting',       'description' => 'PTM to discuss student progress and academic performance with parents.', 'start' => $now->copy()->addDays(7)->setTime(10,0),  'end' => $now->copy()->addDays(7)->setTime(14,0),  'venue' => 'Respective Classrooms','color' => '#8b5cf6', 'type' => 'school_event'],
            ['title' => 'Inter-School Quiz Competition','description' => 'Participate in the regional inter-school quiz competition.', 'start' => $now->copy()->addDays(18)->setTime(9,0),  'end' => $now->copy()->addDays(18)->setTime(13,0), 'venue' => 'District School',     'color' => '#0ea5e9', 'type' => 'school_event'],
            ['title' => 'Republic Day Celebration',    'description' => 'School Republic Day celebration with flag hoisting and cultural performances.', 'start' => $now->copy()->addDays(45)->setTime(8,0),  'end' => $now->copy()->addDays(45)->setTime(10,0), 'venue' => 'School Ground',       'color' => '#ef4444', 'type' => 'school_event'],
        ];

        foreach ($events as $e) {
            DB::table('events')->insert([
                'title'          => $e['title'],
                'description'    => $e['description'],
                'start_datetime' => $e['start'],
                'end_datetime'   => $e['end'],
                'venue'          => $e['venue'],
                'color'          => $e['color'],
                'type'           => $e['type'],
                'is_public'      => true,
                'created_by'     => $admin?->id,
                'status'         => 'upcoming',
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);
        }

        // ── School Notices (publish_date relative to today, no/far expiry) ──
        $today = Carbon::now();
        $notices = [
            [
                'title'           => 'Important: Upcoming Annual Sports Day Registration Open',
                'content'         => "Dear Students and Parents,\n\nRegistration for the Annual Sports Day is now open. The event will be held in " . $today->copy()->addDays(12)->format('F Y') . ".\n\nAll students are requested to register for at least one event through their class teacher. Registration closes in 7 days.\n\nParents are cordially invited to witness the event.\n\nSports Department",
                'publish_date'    => $today->copy()->subDays(2)->toDateString(),
                'expiry_date'     => $today->copy()->addDays(14)->toDateString(),
                'target_audience' => ['students', 'parents'],
                'is_pinned'       => true,
                'status'          => 'published',
            ],
            [
                'title'           => 'Fee Payment Reminder — ' . $today->format('F Y'),
                'content'         => "Dear Parents,\n\nThis is a gentle reminder that the school fees for " . $today->format('F Y') . " are due by the 10th of this month.\n\nPlease ensure timely payment to avoid late fee charges. Payments can be made via:\n- Cash at the school office\n- Online bank transfer\n- UPI payment\n\nFor any queries, please contact the Accounts Department.\n\nRegards,\nAccounts Department",
                'publish_date'    => $today->copy()->subDays(5)->toDateString(),
                'expiry_date'     => $today->copy()->addDays(10)->toDateString(),
                'target_audience' => ['parents'],
                'is_pinned'       => false,
                'status'          => 'published',
            ],
            [
                'title'           => 'Parent-Teacher Meeting Scheduled',
                'content'         => "The Parent-Teacher Meeting (PTM) is scheduled on " . $today->copy()->addDays(7)->format('l, F j, Y') . ".\n\nTimings:\n- Class 6 & 7: 10:00 AM – 11:30 AM\n- Class 8 & 9: 11:30 AM – 1:00 PM\n- Class 10: 1:00 PM – 2:30 PM\n\nParents are requested to bring the progress report. Attendance of at least one parent is mandatory.\n\nPrincipal",
                'publish_date'    => $today->copy()->subDays(3)->toDateString(),
                'expiry_date'     => $today->copy()->addDays(8)->toDateString(),
                'target_audience' => ['parents'],
                'is_pinned'       => true,
                'status'          => 'published',
            ],
            [
                'title'           => 'New Library Books Available',
                'content'         => "We are pleased to inform that the school library has been updated with over 200 new books across various subjects and fiction genres.\n\nStudents can visit the library during the break period to explore and borrow books.\n\nLibrary timings: 9:00 AM – 4:00 PM (Monday to Saturday)\n\nLibrarian",
                'publish_date'    => $today->copy()->subDays(7)->toDateString(),
                'expiry_date'     => null,
                'target_audience' => ['students'],
                'is_pinned'       => false,
                'status'          => 'published',
            ],
            [
                'title'           => 'Staff Meeting — Academic Review',
                'content'         => "A staff meeting is scheduled on " . $today->copy()->addDays(5)->format('l, F j, Y') . " at 3:30 PM in the Conference Room.\n\nAgenda:\n1. Academic progress review\n2. Upcoming exam preparation\n3. Sports Day logistics\n4. Any other matter\n\nAll teaching and non-teaching staff must attend.\n\nPrincipal",
                'publish_date'    => $today->copy()->subDays(1)->toDateString(),
                'expiry_date'     => $today->copy()->addDays(6)->toDateString(),
                'target_audience' => ['teachers', 'staff'],
                'is_pinned'       => false,
                'status'          => 'published',
            ],
            [
                'title'           => 'Summer Uniform Switch — Effective from Next Month',
                'content'         => "Please note that students should switch to summer uniforms from " . $today->copy()->addMonths(1)->format('F 1, Y') . ".\n\nSummer uniform:\n- Boys: White shirt with grey trousers\n- Girls: White shirt with grey skirt or trousers\n\nStudents not in proper uniform will not be allowed entry.\n\nVice Principal",
                'publish_date'    => $today->copy()->subDays(4)->toDateString(),
                'expiry_date'     => $today->copy()->addDays(45)->toDateString(),
                'target_audience' => ['students', 'parents'],
                'is_pinned'       => false,
                'status'          => 'published',
            ],
            [
                'title'           => 'Online Examination Portal — Student Login Instructions',
                'content'         => "The school has launched an online examination portal for practice tests.\n\nStudents can log in using their school email and roll number as the default password.\n\nPortal features:\n- Practice tests by subject\n- Previous year question papers\n- Performance analytics\n\nFor technical support, contact the IT department.\n\nAcademic Team",
                'publish_date'    => $today->copy()->subDays(10)->toDateString(),
                'expiry_date'     => null,
                'target_audience' => ['students'],
                'is_pinned'       => false,
                'status'          => 'published',
            ],
        ];

        foreach ($notices as $n) {
            Notice::create([
                'title'           => $n['title'],
                'content'         => $n['content'],
                'notice_number'   => 'NOT/' . date('Y') . '/' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT),
                'publish_date'    => $n['publish_date'],
                'expiry_date'     => $n['expiry_date'],
                'target_audience' => $n['target_audience'],
                'target_classes'  => null,
                'is_pinned'       => $n['is_pinned'],
                'created_by'      => $admin?->id,
                'status'          => $n['status'],
            ]);
        }
    }
}
