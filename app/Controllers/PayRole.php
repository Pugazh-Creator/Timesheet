<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\CompanyHolidayModel;
use App\Models\CompensationModel;
use App\Models\EmployeeModel;
use App\Models\LeaveRquestModel;
use CodeIgniter\Database\Query;
use CodeIgniter\HTTP\ResponseInterface;
use PhpOffice\PhpWord\TemplateProcessor;
use Dompdf\Dompdf;
use DateTime;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use React\Dns\Query\RetryExecutor;

class PayRole extends BaseController
{

    public function __construct()
    {
        helper(['url', 'form']);
    }


    public function index()
    {
        return view('payrole/payrole');
    }

    // month and year for Select tag
    public function loadmonthandyear()
    {
        $data['months'] = [
            'January',
            'February',
            'March',
            'April',
            'May',
            'June',
            'July',
            'August',
            'September',
            'October',
            'November',
            'December'
        ];
        // Generate year options (last 5 years + next 2 years)
        $currentYear = (int) date('Y');
        $data['years'] = range($currentYear - 5, $currentYear + 2);


        $month = (int) date('m');
        $data['selectedmonth'] = $month - 1 == 0 ? 12 : $month - 1;
        $data['selectedyear'] = $month - 1 == 0 ? $currentYear - 1 : $currentYear;

        return $this->response->setJSON($data);
    }

    public function getattendance($selectedMonth, $selectedYear)
    {

        $db = db_connect();
        $compensationModel = new CompensationModel;
        $comapnyHolidayModel = new CompanyHolidayModel;
        $leaveRequest = new LeaveRquestModel();
        $employeemodel = new EmployeeModel;

        // $dat =  $this->request->getPost();


        // $selectedMonth = $this->request->getPost('month');
        // $selectedYear = $this->request->getPost('year');
        
        $dates = $this->getStartAndEndDate($selectedMonth, $selectedYear);
        $startDate = $dates['startDate'];
        $endDate = $dates['endDate'];


        $employees = $employeemodel->where('emp_status', '1')->orderBy('dept', 'ASC')->findAll();

        $attendanceData = [];
        $dates = [];

        $today = date('Y-m-d');

        // New start date = next day after current end date
        $newStartDate = (clone new DateTime($endDate))->modify('+1 day');

        // New end date = same day as old end date, but +1 month
        $newEndDate = (clone new DateTime($endDate))->modify('+1 month');

        // Format if needed
        $newStartDateFormatted = $newStartDate->format('Y-m-d');
        $newEndDateFormatted = $newEndDate->format('Y-m-d');

        $start = new DateTime($startDate);
        $end = new DateTime($endDate);

        // Include end date by adding 1 day
        $end->modify('+1 day');

        $interval = $start->diff($end);
        $totalDays = $interval->days;

        foreach ($employees as $emp) {
            $empId = $emp['emp_id'];

            // if ($empId != 'GZ44') {
            //     continue;
            // }

            $builder = $db->query(
                "SELECT new_pay FROM tbl_increment WHERE increment_employee = ? ORDER BY increment_date DESC LIMIT 1",
                [$empId] // Pass your dynamic employee ID here
            );

            $salary = $builder->getRow(); // or getRowArray() if you prefer array format

            if ($salary) {
                $newPay = $salary->new_pay;
            } else {
                $newPay = 0; // or default value
            }

            $query = $db->table('attendance')
                ->select('attendance.user_id, date, total_hours,work_status, attendance_users.name, attendance_users.emp_id, 
            employees.dept, employees.leave_grade')
                ->join('attendance_users', 'attendance_users.user_id = attendance.user_id')
                ->join('employees', 'employees.emp_id = attendance_users.emp_id')
                // ->join('leave_request', 'leave_request.emp_id = attendance_users.emp_id')
                ->orderBy('employees.dept', 'ASC')
                ->where('employees.emp_id', $empId)
                ->where('date >=', $startDate)
                ->where('date <=', $endDate)
                ->orderBy('date', 'ASC')
                ->get();

            foreach ($query->getResultArray() as $row) {

                $userId = $row['user_id'];
                $date = $row['date'];
                $totalHours = $row['total_hours'];
                $name = $row['name'];
                $workStatus = $row['work_status'];
                $empId = $row['emp_id'];
                $leaveGrade = $row['leave_grade'];

                if (!isset($attendanceData[$userId])) {
                    $attendanceData[$userId] = [
                        'emp_id' => $empId,
                        'name' => $name,
                        // 'records' => [],
                        'totalWorkMinutes' => 0,  // Will store total OE minutes
                        'presentDays' => 0,
                        'absentDays' => 0,
                        'compensation' => 0,
                        'otherSaterday' => 0,
                        'not_applied' => 0,
                        'rejected_leave' => 0,
                        'approved_leave' => 0,
                        'od' => 0,
                        'wfh' => 0,
                        'sortfall' => 0,
                        'actual_present' => 0,
                        'perday_sal' => 0,
                        'permission_hours' => 0,
                        'currecnt_salary' => 0,
                        'lop_days' => 0,
                        'netpay' => 0,
                        'additional' => 0,
                        'additional_data' => [],
                        'deduction_data' => [],
                        'deduction' => 0,
                        'account_no' => 0,
                        'ifsc' => 0,
                    ];
                }

                $account_details = $db->query("SELECT * FROM bank_details WHERE bank_emp_id = ? LIMIT 1", [$empId])->getResultArray();

                if (!empty($account_details)) {
                    $attendanceData[$userId]['account_no'] = $account_details[0]['bank_account_no'];
                    $attendanceData[$userId]['ifsc'] = $account_details[0]['bank_ifsc'];
                }

                // get employee payments 



                $attendanceData[$userId]['currecnt_salary'] = $newPay;
                $attendanceData[$userId]['perday_sal'] = ($newPay > 0) ? ($newPay / $totalDays) : 0;



                // $attendanceData[$userId]['records'][$date] = $totalHours;
                $dates[$date] = true;
                // Check if the user is present (i.e., has recorded working hours and not "Absent")
                if (!empty($totalHours) && strtolower($workStatus) !== 'absent' && strtolower($workStatus) !== 'apl' && strtolower($workStatus) !== 'na' && strtolower($workStatus) !== 'rl') {

                    $compen = $compensationModel->where('start_date <=', $date)
                        ->where('end_date >= ', $date)
                        ->where('emp_id', $empId)->findAll();
                    if (!empty($compen)) {
                        $attendanceData[$userId]['compensation']++;
                    }
                    //&& strtolower($totalHours) !== 'error'
                    $attendanceData[$userId]['presentDays']++; // Increment present day count

                    $holidays = $comapnyHolidayModel->getOtherSaturdays();

                    $holidayDates = array_column($holidays, 'holiday_date');

                    if (in_array($date, $holidayDates) && $leaveGrade == '2') {
                        $attendanceData[$userId]['otherSaterday']++;
                    }

                    // Ensure $totalHours is in "HH:MM" format
                    if (strpos($totalHours, ':') !== false) {
                        list($hours, $minutes) = explode(':', $totalHours);
                        $hours = is_numeric($hours) ? (int) $hours : 0;
                        $minutes = is_numeric($minutes) ? (int) $minutes : 0;
                    } else {
                        $hours = 0;
                        $minutes = 0;
                    }

                    $total_lop = $db->table('tbl_lop')
                        ->selectSum('lop_total', 'total_lop')
                        ->where('lop_user', $empId)
                        ->where('lop_date >=', $startDate)
                        ->where('lop_date <=', $endDate)
                        ->get()
                        ->getRowArray();

                    $attendanceData[$userId]['lop_days'] = $total_lop['total_lop'] != null ? $total_lop['total_lop']  : 0;


                    // Convert to total minutes
                    $workingMinutes = ($hours * 60) + $minutes;

                    // Accumulate total work minutes
                    $attendanceData[$userId]['totalWorkMinutes'] += $workingMinutes;
                }
                // elseif (!empty($workStatus) && strtolower(trim($workStatus)) === 'absent') {
                //     if ($row['leave_grade'] == 3) {
                //         $holidayExists = $comapnyHolidayModel->where('holiday_date', $date)->first();
                //     } else {
                //         $holidayExists = $comapnyHolidayModel->where('holiday_date', $date)
                //             ->whereIn('holiday_type', ['festival', 'first_saturday'])
                //             ->first();
                //     }

                //     $isSunday = (date('w', strtotime($date)) == 0);
                //     if (!$holidayExists && !$isSunday) {
                //         $leavesRequest = $leaveRequest->getThisOELeaves($empId, $startDate, $endDate);
                //         $leaveBoolean = false;
                //         $date = date('Y-m-d', strtotime($date));
                //         if (!empty($leavesRequest)) {
                //             // Check if the date exists in rejected leaves
                //             if (in_array($date, $leavesRequest['rejected'])) {
                //                 // $attendanceData[$userId]['rejected_leave']++;
                //                 $workStatus = 'RL';
                //                 $leaveBoolean = true;
                //                 // echo "rejected : $date </br>";
                //             }
                //             // Check if the date exists in approved leaves
                //             elseif (in_array($date, $leavesRequest['approved'])) {
                //                 // $attendanceData[$userId]['approved_leave']++;
                //                 $workStatus = 'APL';
                //                 // echo "Approved : $date </br>";
                //                 $leaveBoolean = true;
                //             } else {
                //                 // $attendanceData[$userId]['not_applied']++;
                //                 $workStatus = 'NA';
                //                 $leaveBoolean = true;
                //             }
                //         }

                //         if (!$leaveBoolean) {
                //             // $attendanceData[$userId]['not_applied']++;
                //             $workStatus = 'NA';
                //         }
                //         $attendanceData[$userId]['absentDays']++;
                //     }
                // }


                if (strtolower($workStatus) === 'od') {
                    $attendanceData[$userId]['od']++;
                    $attendanceData[$userId]['absentDays']++;
                    $workStatus = 'OD';
                } else if (strtolower($workStatus)  === 'wfh') {
                    $attendanceData[$userId]['wfh']++;
                    $attendanceData[$userId]['absentDays']++;
                    $workStatus = 'WFH';
                } else if (strtolower($workStatus)  === 'na') {
                    $attendanceData[$userId]['not_applied']++;
                    $attendanceData[$userId]['absentDays']++;
                } else if (strtolower($workStatus)  === 'apl') {
                    $attendanceData[$userId]['approved_leave']++;
                    $attendanceData[$userId]['absentDays']++;
                } else if (strtolower($workStatus)  === 'rl') {
                    $attendanceData[$userId]['rejected_leave']++;
                    $attendanceData[$userId]['absentDays']++;
                }

                // $attendanceData[$userId]['records'][$date] = ['total' => $totalHours, 'status' =>  $workStatus];

                // $attendanceData[$userId]['compensation'] = $compensationModel->getEmployeeCompensation($empId, $startDate, $endDate);
                // Sum up compensations
                // foreach ($compensations as $compensation) {
                //     $attendanceData[$userId]['compensation'] += $compensation['num_of_days'];
                // }

            }
            //  getting additioanl and deduction amount
            $additional =  $db->query(
                "
                    SELECT pay_type, SUM(pay_total_amount) AS additional 
                    FROM payments 
                    WHERE pay_date BETWEEN ? AND ? 
                    AND pay_status = ? 
                    AND pay_empid = ? 
                    AND transaction_type = ? 
                    AND payment_type = ? 
                    GROUP BY pay_type",
                [$newStartDateFormatted, $newEndDateFormatted, 'Open', $empId, 'Credit', 'salary']
            )->getResultArray();

            $total_additional = 0;
            $additional_data = [];

            foreach ($additional as $add) {
                $additional_data[] = [
                    'type' => $add['pay_type'],
                    'payed' => $add['additional'],
                ];
                $total_additional += $add['additional'];
            }

            $attendanceData[$userId]['additional'] = $total_additional;
            $attendanceData[$userId]['additional_data'] = $additional_data;

            // ------------------ DEDUCTION -----------------------

            $sql = "
                    SELECT pay_type, SUM(deduction_amount) AS deduction
                    FROM (
                        SELECT pay_type, MIN(deduction_amount) AS deduction_amount
                        FROM payments
                        WHERE deducted_date BETWEEN ? AND ?
                        AND pay_empid = ?
                        AND transaction_type = ?
                        AND payment_type = ?
                        GROUP BY pay_type
                    ) AS unique_deductions
                    GROUP BY pay_type";

            $deduction = $db->query($sql, [$newStartDateFormatted, $newEndDateFormatted, $empId, 'Debit', 'salary'])->getResultArray();

            $total_deduction = 0;
            $deduction_data = [];

            foreach ($deduction as $d) {
                $deduction_data[] = [
                    'type' => $d['pay_type'],
                    'payed' => $d['deduction'],
                ];

                $total_deduction += $d['deduction'];
            }

            // echo $total_additional . "    ";

            $attendanceData[$userId]['deduction'] = $total_deduction;
            $attendanceData[$userId]['deduction_data'] = $deduction_data;


            // net pay 
            $netPay = ((($totalDays + $attendanceData[$userId]['compensation']) - $attendanceData[$userId]['lop_days']) * $attendanceData[$userId]['perday_sal']) + $attendanceData[$userId]['additional'] - $attendanceData[$userId]['deduction'];

            $attendanceData[$userId]['netpay'] = $netPay;

            // Convert total work minutes to HH:MM format
            $totalMinutes = (int) $attendanceData[$userId]['totalWorkMinutes'];
            $totalHours = floor($totalMinutes / 60);  // Get hours
            $totalRemainingMinutes = $totalMinutes % 60; // Get remaining minutes

            $attendanceData[$userId]['totalOEHours'] = sprintf('%02d:%02d', $totalHours, $totalRemainingMinutes);

            $days = $attendanceData[$userId]['presentDays'];
            $hoursPerDay = 8;

            $totalHours = $days * $hoursPerDay; // 64
            // $totalMinutes = $totalHours * 60;   // Optional if you need minutes too

            $permissionminutes = (int) $this->getemppermission($empId, $startDate, $endDate);
            $attendanceData[$userId]['permission_hours'] = sprintf('%02d:%02d', floor($permissionminutes / 60), $permissionminutes % 60);


            $totalMinutes = ($totalHours * 60) - $permissionminutes;

            $totalhour = floor($totalMinutes / 60);
            $totalMinutes = $totalMinutes % 60;


            // Convert to HH:MM format
            $hhmm = sprintf('%02d:%02d', $totalhour, $totalMinutes);

            $attendanceData[$userId]['actual_present'] = $hhmm;

            // Convert HH:MM to minutes
            list($h1, $m1) = explode(':', $attendanceData[$userId]['totalOEHours']);
            list($h2, $m2) = explode(':', $hhmm);

            $minutes1 = ($h1 * 60) + $m1;
            $minutes2 = ($h2 * 60) + $m2;

            // Calculate absolute difference

            if ($minutes1 >= $minutes2) {
                $sortfall = '00:00';
            } else {
                $diffMinutes = abs($minutes1 - $minutes2);

                // Convert back to HH:MM format
                $hours = floor($diffMinutes / 60);
                $minutes = $diffMinutes % 60;

                $sortfall = sprintf('%02d:%02d', $hours, $minutes);
            }

            $attendanceData[$userId]['sortfall'] = $sortfall;
        }
        $datas =  ['data' => $attendanceData, 'dates' => array_keys($dates), 'monthdays' => $totalDays];

        return $this->response->setJSON($datas);
    }



    public function getemppermission($empid, $startDate, $endDate)
    {
        $db = db_connect();

        $permission_hrs = $db->query("SELECT * FROM permission_hrs WHERE permission_user_id =? AND permission_date BETWEEN ? AND ?", [$empid, $startDate, $endDate])->getResultArray();

        $total_permission = 0;
        foreach ($permission_hrs as $r) {
            $hours = $r['permission_time'];

            list($h, $m) = explode(':', $hours);

            $total_permission += ($h * 60) + $m;
        }

        return $total_permission;
    }


    /**
     * 
     * ----------------------------- get this OE Dates ------------------------ 
     *  
     */
    public function getStartAndEndDate($selectedMonth, $selectedYear)
    {
        // Check if the user manually selected a month
        $isManualSelection = !is_null($selectedMonth) && !is_null($selectedYear);

        $date = (int) date('m');
        $dates = $date - 1 === 0 ? 12 : $date - 1;

        $selectedMonth = $selectedMonth ?? $dates;
        $selectedYear = $selectedYear ?? date('Y');

        if (!$isManualSelection) {
            // Only apply OE logic when user has NOT manually selected a month
            if ($selectedMonth == 1 && date('d') <= 24) {
                // If it's January (1st to 24th), the range is from Dec 25th to Jan 24th
                $currentYear = $selectedYear - 1;
                $currentMonth = 12;
            } elseif (date('d') <= 24) {
                // If current date is within 1st-24th, use the previous month
                $currentYear = $selectedYear;
                $currentMonth = $selectedMonth - 1;
            } else {
                // If it's 25th or later, use the current month
                $currentYear = date('Y');
                $currentMonth =  date('m');
            }
        } else {
            // If user selected a specific month, use it as-is
            if ($selectedMonth == 1) {
                // If it's January (1st to 24th), the range is from Dec 25th to Jan 24th
                $currentYear = $selectedYear - 1;
                $currentMonth = 12;
            } else {
                $currentYear = $selectedYear;
                $currentMonth = $selectedMonth - 1;
            }
        }

        $nextMonth = ($currentMonth == 12) ? 1 : $currentMonth + 1;
        $nextYear = ($currentMonth == 12) ? $currentYear + 1 : $currentYear;

        $data = [
            'startDate' => "$currentYear-$currentMonth-25",
            'endDate' => "$nextYear-$nextMonth-24"
        ];

        return $data;
        // return $this->response->setJSON($data);
    }

    public function storeOtherSaturdays()
    {
        $year = date('Y');
        $db = new CompanyHolidayModel; // CodeIgniter style DB connection

        for ($month = 1; $month <= 12; $month++) {
            $saturdays = [];

            // Get all days in the month
            $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
            for ($day = 1; $day <= $daysInMonth; $day++) {
                $date = "$year-$month-$day";
                if (date('N', strtotime($date)) == 6) { // 6 = Saturday
                    $saturdays[] = $date;
                }
            }

            // Store 3rd and 5th if exists, else 3rd and 4th
            if (count($saturdays) >= 5) {
                $toStore = [$saturdays[2], $saturdays[4]];
            } else {
                $toStore = [$saturdays[2], $saturdays[3] ?? null];
            }

            foreach ($toStore as $saturday) {
                if ($saturday) {

                    $monthName = date('F', strtotime($saturday));
                    $dayName   = date('l', strtotime($saturday));
                    $data = [
                        'holiday_date' => $saturday,
                        'holiday_name' => 'Other Saturday',
                        'month' => $monthName,
                        'day' => $dayName,
                        'holiday_type' => 'other_saturday',
                    ];
                    $db->insert($data);
                }
            }
        }

        echo "Other Saturdays stored successfully!";
    }

    //loading type of pays in select tag
    public function loadtypeofpays()
    {

        $data = [
            'Arrear' => 'Arrear',
            'OT' => 'OT',
            'Loan' => 'Loan',
            'Incentive' => 'Incentive',
            'Variable' => 'Variable Pay',
            'Additional' => 'Additional Pay',
            'Advance' => 'Salary Advance',
            'Non_Performance' => 'Non Performance',
        ];

        return $this->response->setJSON($data);
    }


    // getting payemts details
    public function get_additional_pay_details()
    {
        $db = db_connect();

        $emp_id = $this->request->getPost('emp_id');
        $type = $this->request->getPost('type');

        if ($emp_id == '' || $type == '') {
            return $this->response->setJSON(['status' => 'error', 'msg' => 'You sending empty values']);
        }


        $exist_amount = $db->query(
            "SELECT SUM(pay_total_amount) AS amount FROM payments WHERE pay_status = ? AND pay_type = ? AND pay_empid = ?",
            ['Open', $type, $emp_id]
        )->getResultArray();

        return $this->response->setJSON(['status' => 'success', 'data' => $exist_amount[0]['amount']]);
    }




    //store payments details 
    public function savepayments()
    {
        $db = db_connect();
        $today = date('Y-m-d');

        // log_message('debug', print_r($_POST, true));

        $getbody = $this->request->getPost();

        $empId = $getbody['empid'];
        $amount = $getbody['amount'];
        $type = $getbody['type'];
        $date = $getbody['date'] ?? $today;
        $payment_type = $getbody['payment'];
        $transaction_type = $getbody['trans'];
        $note = $getbody['note'];

        $datas = [
            'empid' => $empId,
            'amount' => $amount,
            'type' => $type,
            'date' => $date,
            'payment_type' => $payment_type,
            'transaction_type' => $transaction_type,
            'note' => $note,
        ];




        // return $this->response->setJSON(['data' => $datas]);


        if ($transaction_type == 'Credit') {
            $data = [
                'pay_empid' => $empId,
                'pay_type' => $type,
                'pay_total_amount' => $amount,
                'balence_amount' => $amount,
                'pay_date' => $date,
                'payment_type' => $payment_type,
                'transaction_type' => $transaction_type,
                'pay_notes' => $note,
                'pay_status' => 'Open',
            ];

            if ($db->table('payments')->insert($data)) {
                return $this->response->setJSON(['status' => 'success']);
            }

            return $this->response->setJSON(['status' => 'error']);
        } else {
            $amounts = (float)$amount;
            $deducted = false; // Track if anything was deducted

            while ($amounts > 0) {
                $exist_amount = $db->query("SELECT * FROM payments WHERE pay_empid = ? AND pay_type = ? AND pay_status = ? ORDER BY pay_date ASC LIMIT 1", [$empId, $type, 'Open'])->getResultArray();

                if (empty($exist_amount)) {
                    break; // Prevent infinite loop
                }

                $record = $exist_amount[0];
                $balence = (float)$record['balence_amount'];
                $id = $record['pay_id'];

                $deduct = min($amounts, $balence);
                $newbalence = $balence - $deduct;
                $newstatus = $newbalence == 0 ? 'Closed' : 'Open';

                $db->table('payments')
                    ->set(['balence_amount' => $newbalence, 'pay_status' => $newstatus])
                    ->where('pay_id', $id)
                    ->update();

                $data = [
                    'pay_empid' => $record['pay_empid'],
                    'pay_type' => $record['pay_type'],
                    'pay_total_amount' => $record['pay_total_amount'],
                    'deduction_amount' => $deduct,
                    'balence_amount' => $newbalence,
                    'pay_date' => $record['pay_date'],
                    'payment_type' => $payment_type,
                    'transaction_type' => $transaction_type,
                    'pay_notes' => $note,
                    'deducted_date' => $date,
                ];
                $db->table('payments')->insert($data);

                $amounts -= $deduct;
                $deducted = true;
            }

            // Respond based on whether any deduction was done
            if ($deducted) {
                return $this->response->setJSON(['status' => 'success']);
            } else {
                return $this->response->setJSON(['status' => 'no_open_balance']);
            }
        }
    }

    //--------------- Write NEFT ---------------

    public function generateNeftDocument()
    {
        $data = $this->request->getPost('data');

        // $data = [
        //     ['emp_id' => 'GZ001', 'name' => 'Magendiran', 'netpay' => 42000, 'account' => 1010101010, 'ifsc' => 'IDBI0024F'],
        //     ['emp_id' => 'GZ002', 'name' => 'Priya', 'netpay' => 38500, 'account' => 1010101010, 'ifsc' => 'IDBI0024F'],
        //     ['emp_id' => 'GZ003', 'name' => 'Arun', 'netpay' => 45000, 'account' => 1010101010, 'ifsc' => 'IDBI0024F'],
        // ];


        $today = date('Y-m-d');
        $day = date('d');
        $targetDate = ((int)$day <= 24) ? date('Y-m-d', strtotime('-1 month')) : $today;
        $month = date('F-Y', strtotime($targetDate));

        $templatePath = WRITEPATH . 'templates/IDBI Neft Letter MonthYear.docx';
        $duplicatePath = WRITEPATH . "exports/IDBI Neft Letter MonthYear $month.docx";

        $templateProcessor = new TemplateProcessor($templatePath);

        // Set single values
        $templateProcessor->setValue('month', $month);
        $templateProcessor->setValue('date', $today);

        // Clone table rows for each employee
        $total = 0;
        $templateProcessor->cloneRow('s_no', count($data));
        foreach ($data as $index => $row) {
            $i = $index + 1;
            $templateProcessor->setValue("s_no#{$i}", $i);
            $templateProcessor->setValue("name#{$i}", $row['name']);
            $templateProcessor->setValue("ac#{$i}", $row['account']);
            $templateProcessor->setValue("ifsc#{$i}", $row['ifsc']);
            $templateProcessor->setValue("netpay#{$i}", $row['netpay']);
            $total += $row['netpay'];
        }

        $templateProcessor->setValue('total', $total);

        // Save to new path
        $templateProcessor->saveAs($duplicatePath);

        // Return for download
        return $this->response->download($duplicatePath, null);
    }

    public function generateNeftExcel()
    {
        $data = $this->request->getPost('data');


        // $data = [
        //     ['emp_id' => 'GZ001', 'name' => 'Magendiran', 'netpay' => 42000, 'account' => 1010101010, 'ifsc' => 'IDBI0024F'],
        //     ['emp_id' => 'GZ002', 'name' => 'Priya', 'netpay' => 38500, 'account' => 1010101010, 'ifsc' => 'IDBI0024F'],
        //     ['emp_id' => 'GZ003', 'name' => 'Arun', 'netpay' => 45000, 'account' => 1010101010, 'ifsc' => 'IDBI0024F'],
        // ];


        $today = date('Y-m-d');
        $day = date('d');
        $targetDate = ((int)$day <= 24) ? date('Y-m-d', strtotime('-1 month')) : $today;
        $month = date('F-Y', strtotime($targetDate));

        $templatePath = WRITEPATH . 'templates/Bulk Neft IDBI Salary for MonthYear.xlsx';
        $exportPath = WRITEPATH . "exports/Bulk Neft IDBI Salary for MonthYear $month.xlsx";

        // Load the Excel template
        $spreadsheet = IOFactory::load($templatePath);
        $sheet = $spreadsheet->getActiveSheet();

        // Replace F2 -> ${date}
        $f2Val = $sheet->getCell('F2')->getValue();
        $sheet->setCellValue('F2', str_replace('${date}', $today, $f2Val));

        // Replace D10 -> ${month}
        $d10Val = $sheet->getCell('D10')->getValue();
        $sheet->setCellValue('D10', str_replace('${month}', $month, $d10Val));

        // Start inserting employee data from row 12
        $total = 0;
        $totalrow = 0;
        $startRow = 13;
        foreach ($data as $index => $row) {
            $rowNum = $startRow + $index;
            $sheet->setCellValue("B$rowNum", $index + 1);
            $sheet->setCellValue("C$rowNum", $row['name']);
            $sheet->setCellValue("D$rowNum", $row['account']);
            $sheet->setCellValue("E$rowNum", $row['ifsc']);
            $sheet->setCellValue("F$rowNum", $row['netpay']);

            $total +=  $row['netpay'];
            $totalrow = $rowNum + 1;
        }
        if ($totalrow != 0) {
            $sheet->setCellValue("F$totalrow", "Total: $total");
        }


        // Save the updated Excel file
        $writer = new Xlsx($spreadsheet);
        $writer->save($exportPath);

        // Trigger file download
        return $this->response->download($exportPath, null);
    }
}
