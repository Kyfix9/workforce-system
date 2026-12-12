<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\ScheduleAssignment;
use App\Models\Site;
use App\Models\User;
use App\Notifications\WorkflowNotification;
use App\Support\DateRange;
use App\Support\WorkWeek;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Synthetic demo data. Dates are relative to "today" (or DEMO_DATE in .env).
 * Password for every account: "password".
 */
class DatabaseSeeder extends Seeder
{
    /** Filler assignments run until this date (covers a mid-January presentation). */
    private const FILLER_UNTIL = '2027-02-05';

    private const TECHNICIANS = [
        'Ahmad Faiz', 'Balakrishnan', 'Chong Wei Liang', 'Danial Hakim', 'Eric Lim',
        'Farid Iskandar', 'Gopal Krishnan', 'Hafiz Zulkifli', 'Imran Shah', 'Jamal Hashim',
        'Kumar Raj', 'Lutfi Azman', 'Mohd Syafiq', 'Nazri Rahman', 'Omar Khalid',
        'Prakash Nair', 'Qayyum Ismail', 'Razak Yusof', 'Syed Amirul', 'Tan Kok Wai',
    ];

    private const SITES = [
        // One government agency or public body for every state and federal territory
        ['Jabatan Pendaftaran Negara Kuala Lumpur', 'Jalan Tun Razak, 50400 Kuala Lumpur'],
        ['Jabatan Imigresen Negeri Selangor', 'Seksyen 4, 40000 Shah Alam, Selangor'],
        ['Jabatan Kastam Diraja Pulau Pinang', 'Pengkalan Weld, 10300 George Town, Pulau Pinang'],
        ['Lembaga Pelabuhan Johor', 'Pasir Gudang, 81700 Johor'],
        ['Jabatan Imigresen Kelantan', 'Jalan Hospital, 15000 Kota Bharu, Kelantan'],
        ['Pejabat FELCRA Terengganu', 'Jalan Sultan Ismail, 20200 Kuala Terengganu, Terengganu'],
        ['MADA Kedah', 'Ampang Jajar, 05990 Alor Setar, Kedah'],
        ['Jabatan Imigresen Sabah', 'Jalan Haji Saman, 88000 Kota Kinabalu, Sabah'],
        ['Perbadanan Labuan', 'Jalan Dewan, 87000 Wilayah Persekutuan Labuan'],
        ['Jabatan Kerja Raya Perak', 'Jalan Panglima Bukit Gantang Wahab, 30000 Ipoh, Perak'],
        ['Lembaga Kemajuan Wilayah Pahang', 'Jalan Teluk Sisek, 25000 Kuantan, Pahang'],
        ['Pejabat FELDA Negeri Sembilan', 'Jalan Dato Bandar Tunggal, 70000 Seremban, Negeri Sembilan'],
        ['Jabatan Pengangkutan Jalan Melaka', 'Ayer Keroh, 75450 Melaka'],
        ['Jabatan Pertanian Perlis', 'Jalan Kangar-Alor Setar, 01000 Kangar, Perlis'],
        ['Jabatan Kerja Raya Sarawak', 'Jalan Simpang Tiga, 93582 Kuching, Sarawak'],
        ['Perbadanan Putrajaya', 'Presint 3, 62675 Putrajaya'],
        // Six more locations
        ['Pusat Sains Negara', 'Bukit Kiara, 60000 Kuala Lumpur'],
        ['UiTM Shah Alam', 'Jalan Ilmu, 40450 Shah Alam, Selangor'],
        ['Lembaga Pelabuhan Klang', 'Jalan Pelabuhan, 42000 Pelabuhan Klang, Selangor'],
        ['Hospital Pulau Pinang', 'Jalan Residensi, 10990 George Town, Pulau Pinang'],
        ['Majlis Bandaraya Johor Bahru', 'Jalan Dato Onn, 80000 Johor Bahru, Johor'],
        ['Lapangan Terbang Kuching', 'Jalan Lapangan Terbang, 93250 Kuching, Sarawak'],
    ];

    private const CONTACTS = ['Encik Rosli', 'Puan Salmah', 'Encik Lee', 'Puan Kavitha', 'Encik Zainal', 'Cik Nurul'];

    private Carbon $today;
    private Carbon $monday;
    private User $manager;
    /** @var Employee[] */
    private array $techs = [];
    /** @var Site[] */
    private array $sites = [];

    public function run(): void
    {
        $this->today = config('app.demo_date') ? Carbon::parse(config('app.demo_date'))->startOfDay() : today();
        $this->monday = $this->today->copy()->startOfWeek(Carbon::MONDAY);
        mt_srand(568); // fixed seed: the same "random" data every time

        $this->people();
        $this->createSites();
        $this->scenarios();
        $this->randomLeave();
        $this->fillerAssignments();
        $this->notifications();
    }

    private function people(): void
    {
        $admin = $this->user('Aisyah Admin', 'admin@example.com', User::ROLE_ADMINISTRATOR);
        $admin->employee()->create(['employee_code' => 'EMP001', 'department' => 'Administration', 'phone' => '03-8000 1001', 'is_technician' => false, 'employment_status' => 'active']);

        $this->manager = $this->user('Mahmud Manager', 'manager@example.com', User::ROLE_MANAGER);
        $this->manager->employee()->create(['employee_code' => 'EMP002', 'department' => 'Operations', 'phone' => '03-8000 1002', 'is_technician' => false, 'employment_status' => 'active']);

        foreach (self::TECHNICIANS as $i => $name) {
            $n = $i + 1;
            $user = $this->user($name, "tech{$n}@example.com", User::ROLE_EMPLOYEE);
            $this->techs[$n] = $user->employee()->create([
                'employee_code' => sprintf('EMP%03d', $n + 2),
                'department' => 'Field Service',
                'phone' => sprintf('01%d-%03d %04d', 2 + $n % 8, 100 + $n * 7, 1000 + $n * 37),
                'is_technician' => true,
                'employment_status' => 'active',
            ]);
        }
    }

    private function user(string $name, string $email, string $role): User
    {
        $user = User::create(['name' => $name, 'email' => $email, 'password' => 'password', 'role' => $role]);
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    private function createSites(): void
    {
        foreach (self::SITES as $i => [$name, $address]) {
            $this->sites[$i + 1] = Site::create([
                'site_name' => $name,
                'address' => $address,
                'contact_name' => self::CONTACTS[$i % count(self::CONTACTS)],
                'contact_phone' => sprintf('0%d-%03d %04d', 3 + $i % 6, 200 + $i * 11, 4000 + $i * 13),
                // Kelantan, Terengganu and Kedah work Sunday to Thursday; every other site Monday to Friday.
                'work_week' => WorkWeek::suggestFromAddress($address),
            ]);
        }
    }

    /** Hand-written situations for the demo script (docs/DEMO.md). */
    private function scenarios(): void
    {
        $m = $this->monday;
        $d = fn (int $days) => $m->copy()->addDays($days);

        // 1. Ahmad Faiz (tech1): pending leave next week overlaps a scheduled job.
        //    Approving it marks the job "Needs review".
        $this->assign(1, 1, $d(0), $d(11), 'Network cabling, level 3.');
        $this->leave(1, 'annual', $d(8), $d(9), 'pending', 'Family wedding in Ipoh.');

        // 2. Balakrishnan (tech2): approved leave already overlaps an assignment => needs review.
        $this->assign(2, 2, $d(0), $d(4), 'Server room upgrade.', needsReview: true);
        $this->leave(2, 'emergency', $d(3), $d(4), 'approved', 'Father admitted to hospital.', 'Get well soon to your father.');

        // 3. Chong Wei Liang (tech3): a rescheduled job (superseded history row) and three sites this month.
        $this->assign(3, 3, $d(-7), $d(-3), 'Original plan.', status: 'superseded');
        $this->assign(3, 4, $d(-7), $d(-3), 'Moved to the port at the client\'s request.');
        $this->assign(3, 3, $d(0), $d(4), 'Customs scanner maintenance.');
        $this->assign(3, 20, $d(7), $d(11), 'Ward Wi-Fi survey.');

        // 4. Mixed leave decisions.
        $this->leave(4, 'annual', $d(14), $d(18), 'approved', 'School holiday trip.', 'Approved. Enjoy.');
        $this->leave(5, 'annual', $d(7), $d(8), 'rejected', 'Personal matters.', 'Project deadline that week. Please choose other dates.');
        $this->leave(6, 'emergency', $d(1), $d(1), 'pending', 'Car broke down.');
        $this->leave(7, 'annual', $d(-10), $d(-8), 'approved', 'Hari Raya visit.', null);

        // 5. Technicians working at 2–3 sites in a month.
        //    Hafiz (tech8) works at three Sunday-to-Thursday sites: Kelantan, Terengganu, Kedah.
        $this->assign(8, 5, $d(-1), $d(3), 'CCTV installation.');
        $this->assign(8, 6, $d(6), $d(10), 'Access-card readers.');
        $this->assign(8, 7, $d(13), $d(17), 'Field sensors check.');
        $this->assign(9, 8, $d(0), $d(2), 'Counter PCs replacement.');
        $this->assign(9, 9, $d(3), $d(4), 'Follow-up visit.');
        $this->assign(9, 22, $d(7), $d(11), 'Airport kiosk support.');
    }

    /** Some extra leave for a fuller board. Approved leave is created before the filler so the filler can avoid it. */
    private function randomLeave(): void
    {
        $until = Carbon::parse(self::FILLER_UNTIL);
        $weeks = max(1, (int) floor($this->monday->diffInDays($until) / 7));

        foreach ([10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20] as $n) {
            for ($k = 0; $k < 2; $k++) {
                $start = $this->monday->copy()->addWeeks(mt_rand(-2, $weeks))->addDays(mt_rand(0, 3));
                $end = $start->copy()->addDays(mt_rand(0, 2));
                if ($end->isWeekend()) {
                    $end = $end->copy()->previousWeekday();
                }
                if ($end->lt($start) || $this->hasLeave($this->techs[$n], $start, $end)) {
                    continue;
                }
                $roll = mt_rand(1, 10);
                $status = $roll <= 6 ? 'approved' : ($roll <= 8 ? 'pending' : 'rejected');
                if ($start->lt($this->today) && $status === 'pending') {
                    $status = 'approved';
                }
                $this->leave($n, mt_rand(1, 4) === 1 ? 'emergency' : 'annual', $start, $end, $status,
                    ['Family matters.', 'Medical appointment.', 'Hometown visit.', 'Personal errands.'][mt_rand(0, 3)],
                    $status === 'rejected' ? 'Too many people away that week.' : null);
            }
        }
    }

    /**
     * Random assignments (fixed seed) from about 10 weeks back until FILLER_UNTIL, following each site's
     * working week (Monday to Friday, or Sunday to Thursday).
     * Some weeks free, some split between two sites. A technician is never at two sites on the
     * same day: days with a scheduled job or approved leave are skipped.
     */
    private function fillerAssignments(): void
    {
        $until = Carbon::parse(self::FILLER_UNTIL);
        if ($until->lt($this->monday->copy()->addWeek())) {
            // DEMO_DATE is after the planned range: still give the board four weeks ahead.
            $until = $this->monday->copy()->addWeeks(4)->addDays(4);
        }
        $siteIds = array_keys($this->sites);

        foreach ($this->techs as $n => $tech) {
            for ($week = $this->monday->copy()->subWeeks(10); $week->lte($until); $week->addWeek()) {
                $roll = mt_rand(1, 100);
                if ($roll <= 20) {
                    continue; // a free week
                }

                $cut = mt_rand(1, 3);
                $blocks = $roll <= 45
                    ? [[0, $cut - 1], [$cut, 4]]   // split between two sites
                    : [[0, 4]];                    // the whole week at one site

                $lastSite = null;
                foreach ($blocks as [$from, $to]) {
                    do {
                        $site = $siteIds[mt_rand(0, count($siteIds) - 1)];
                    } while ($site === $lastSite);
                    $lastSite = $site;

                    // A Sunday-to-Thursday site starts its week one day earlier (Mon–Fri becomes Sun–Thu).
                    $shift = $this->sites[$site]->isSunToThu() ? -1 : 0;
                    $start = $week->copy()->addDays($from + $shift);
                    $end = $week->copy()->addDays($to + $shift);
                    if ($start->gt($until)) {
                        break;
                    }
                    if ($end->gt($until)) {
                        $end = $until->copy();
                    }

                    foreach ($this->freeRuns($tech, $this->sites[$site], $start, $end) as [$s, $e]) {
                        $this->assign($n, $site, $s, $e, null);
                    }
                }
            }
        }
    }

    /**
     * Parts of [start, end] where the technician has no scheduled job and no approved leave (the site's working days only).
     *
     * @return array<int, array{0: Carbon, 1: Carbon}>
     */
    private function freeRuns(Employee $tech, Site $site, Carbon $start, Carbon $end): array
    {
        $busy = ScheduleAssignment::where('technician_employee_id', $tech->id)->active()->overlapping($start, $end)->get(['start_date', 'end_date'])
            ->concat(LeaveRequest::where('employee_id', $tech->id)->where('status', 'approved')->overlapping($start, $end)->get(['start_date', 'end_date']));

        $runs = [];
        $runStart = null;
        $prev = null;
        foreach (DateRange::days($start, $end) as $day) {
            $free = $site->isWorkingDay($day) && ! $busy->contains(fn ($b) => DateRange::overlaps($day, $day, $b->start_date, $b->end_date));
            if ($free) {
                $runStart ??= $day;
                $prev = $day;
            } elseif ($runStart) {
                $runs[] = [$runStart, $prev];
                $runStart = null;
            }
        }
        if ($runStart) {
            $runs[] = [$runStart, $prev];
        }

        return $runs;
    }

    private function hasLeave(Employee $tech, Carbon $start, Carbon $end): bool
    {
        return LeaveRequest::where('employee_id', $tech->id)->whereIn('status', ['approved', 'pending'])->overlapping($start, $end)->exists();
    }

    private function assign(int $tech, int $site, Carbon $start, Carbon $end, ?string $notes, bool $needsReview = false, string $status = 'scheduled'): ScheduleAssignment
    {
        return ScheduleAssignment::create([
            'technician_employee_id' => $this->techs[$tech]->id,
            'site_id' => $this->sites[$site]->id,
            'assigned_by_user_id' => $this->manager->id,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'status' => $status,
            'needs_review' => $needsReview,
            'notes' => $notes,
        ]);
    }

    private function leave(int $tech, string $type, Carbon $start, Carbon $end, string $status, ?string $reason, ?string $remarks = null): LeaveRequest
    {
        $decided = $status !== 'pending';

        return LeaveRequest::create([
            'employee_id' => $this->techs[$tech]->id,
            'leave_type' => $type,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'reason' => $reason,
            'status' => $status,
            'reviewed_by' => $decided ? $this->manager->id : null,
            'reviewed_at' => $decided ? now()->subDays(mt_rand(1, 5)) : null,
            'remarks' => $remarks,
        ]);
    }

    /** A few unread notifications so the bell is not empty in the demo. */
    private function notifications(): void
    {
        foreach (LeaveRequest::with('employee.user')->where('status', 'pending')->get() as $leave) {
            $this->manager->notify(new WorkflowNotification('leave_submitted', 'New leave request',
                sprintf('%s requested %s from %s to %s.', $leave->employee->name, strtolower($leave->typeLabel()),
                    $leave->start_date->format('d M Y'), $leave->end_date->format('d M Y')), '/manager/leave'));
        }

        $this->manager->notify(new WorkflowNotification('needs_review', 'Assignments need review',
            '1 assignment(s) for Balakrishnan overlap approved leave.', '/manager/needs-review'));

        $this->techs[1]->user->notify(new WorkflowNotification('assigned', 'New assignment',
            'You are assigned at '.$this->sites[1]->site_name.'.', '/my/schedule'));
    }
}
