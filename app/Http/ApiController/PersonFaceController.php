<?php

namespace App\Http\ApiController;

use App\Http\Controllers\Controller;
use App\Http\Model\camera;
use App\Http\Model\person;
use App\Http\Model\person_face;
use App\Http\Model\user;
use App\Http\Model\user_login_info;
use Carbon\Carbon;
use Exception;
use GuzzleHttp\Psr7\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PersonFaceController extends Controller
{
    public function __construct()
    {
    }

     /**
     * @OA\Post(
     *     path="/api/PersonFaceSave",
     *     summary="Insert a new Person Face",
     *     tags={"Person Face"},
     *     security={{"bearerAuth":{}}},
*      description="PersonFaceSave",
     *      @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *            required={"created_by_id"},
     *            @OA\Property(property="created_by_id", type="string", format="string", example="b5cec1c6-8783-4e60-b88b-d49d8ae658a7"),
     *         ),
     *      ),
     *     @OA\Response(
     *         response=200,
     *         description="Created successfully"
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad request"
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error"
     *     )
     * )
     */

    public function PersonFaceSave()
    {
        try{
            $disk = Storage::disk('sftp');
            $directories = $disk->allFiles('Picture/Face Recognition');
            $files = collect($directories)->sortBy(function ($file) {
                preg_match(
                    '/(\d{4}_\d{2}_\d{2}_\d{6})/',
                    basename($file),
                    $matches
                );

                return $matches[1] ?? '';
            })->values();
            foreach ($files as $key => $value) {
                $filename = str_replace('Picture/Face Recognition/', '', $value);
                preg_match('/^([A-Za-z0-9]+)\(/', $filename, $matches);
                $value1 = $matches[1] ?? null;

                if($value1 == null || $value1 == ''){
                    // $folder = 'NotRecogniationedFace';
                    // $oldPath = 'student/Picture/Face Recognition/' . $filename;
                    // $newPath = $folder . '/' . $filename;
                    // $disk->copy($oldPath, $newPath);
                    // $disk->delete($oldPath);

                    if (preg_match('/^(CH\d+)_/', $filename, $match)) {
                        $channel = $match[1]; // CH04
                    } else {
                        $channel = null;
                    }
                    $schedule = new person_face();
                    preg_match('/\d{4}_\d{2}_\d{2}/', $filename, $match);
                    $date = str_replace('_', '-', $match[0]);
                    $schedule['date'] = $date;
                    $schedule['image'] = $filename;
                    $folder = 'Person/' . $date;
                    if (!$disk->exists($folder)) {
                        $disk->makeDirectory($folder);
                    }
                    $folder = 'Person/' . $date;
                    $oldPath = 'Picture/Face Recognition/' . $filename;
                    $newPath = $folder . '/' . $filename;
                    $disk->copy($oldPath, $newPath);
                    $disk->delete($oldPath);

                    $camera = camera::where('model_name', $channel)->first();
                        if ($camera) {
                            if (preg_match('/_(\d{6})\.jpg$/', $filename, $match)) {
                                $time = $match[1];
                                $timeString = \Carbon\Carbon::createFromFormat('His', $time)->format('H:i:s');

                                if ($camera['type'] == 'in') {
                                    $schedule['time_in'] = $timeString;
                                    $schedule['type'] = 'IN';
                                    $schedule['camera_id'] = $camera['id'];
                                } elseif ($camera['type'] == 'out') {
                                    $schedule['time_out'] = $timeString;
                                    $schedule['type'] = 'OUT';
                                    $schedule['camera_id'] = $camera['id'];
                                }
                                $schedule['created_by_id'] = '1';
                                $result = person_face::create($schedule->toArray());
                                // try {
                                //     self::StrangerSendAttendanceNotification($camera,$filename);

                                // } catch (Exception $notificationException) {

                                //     Log::error(
                                //         'Attendance notification failed',
                                //         [
                                //             'person_id' => 'Stranger',
                                //             'camera_id' => $camera
                                //                 ? $camera['id']
                                //                 : null,
                                //             'filename' => $filename,
                                //             'error' => $notificationException->getMessage(),
                                //         ]
                                //     );
                                // }
                            }
                        } else {
                            continue;
                        }

                }
                else{
                    $code = Str::before($filename, '(');
                    $student = person::where('register_number', $code)->first();
                    if (!$student) {
                        $folder = 'Person/' . 'others';
                        if (!$disk->exists($folder)) {
                            $disk->makeDirectory($folder);
                        }
                        $folder = 'Person/' . 'others';
                        $oldPath = 'Picture/Face Recognition/' . $filename;
                        $newPath = $folder . '/' . $filename;
                        // $disk->move($oldPath, $newPath);
                        $disk->copy($oldPath, $newPath);
                        $disk->delete($oldPath);
                        continue;
                    }
                    else{

                        $channel = null;
                        if (preg_match('/\((.*?)_/', $filename, $match)) {
                            $channel = $match[1];   // CH1
                        } else {
                            $channel = null;
                        }
                        $schedule = new person_face();
                        $schedule['person_id'] = $student['id'];
                        $schedule['person_no'] = $code;
                        preg_match('/\d{4}_\d{2}_\d{2}/', $filename, $matches);
                        $date = $matches[0] ?? null;
                        $formatted = str_replace('_', '-', $date);
                         preg_match('/_(\d{6})\)/', $filename, $timeMatch);
                        $timeString = isset($timeMatch[1])
                        ? Carbon::createFromFormat('His', $timeMatch[1])->format('H:i:s')
                        : null;
                        $schedule['date'] = $formatted;

                        $schedule['image'] = $filename;

                        $folder = 'Person/' . $formatted;
                        if (!$disk->exists($folder)) {
                            $disk->makeDirectory($folder);
                        }

                        $folderss = 'Person/' . $formatted . '/duplicate';
                        if (!$disk->exists($folderss)) {
                            $disk->makeDirectory($folderss);
                        }
                        // $folder = 'Person/' . $formatted;
                        // $oldPath = 'student/Picture/Face Recognition/' . $filename;
                        // $newPath = $folder . '/' . $filename;
                        // // $disk->move($oldPath, $newPath);
                        // $disk->copy($oldPath, $newPath);
                        // $disk->delete($oldPath);
                            $schedule['created_by_id'] = 1;
                        $camera = camera::where('model_name', $channel)->first();
                            if ($camera) {
                                if ($camera['type'] == 'in') {
                                    $schedule['time_in'] = $timeString;
                                    $schedule['type'] = 'IN';
                                    $schedule['camera_id'] = $camera['id'];
                                } elseif ($camera['type'] == 'out') {
                                    $schedule['time_out'] = $timeString;
                                    $schedule['type'] = 'OUT';
                                    $schedule['camera_id'] = $camera['id'];
                                }
                                $person_face = person_face::where('person_no', $code)->where('date', $formatted)->where('camera_id', $camera['id'])->orderBy('unique_id', 'desc')->first();
                                if($person_face){
                                    if($person_face['time_out'] == null){
                                        $addtime = Carbon::parse($person_face['time_in'])->addMinutes(1)->format('H:i:s');
                                        if($timeString > $addtime){
                                            $result = person_face::create($schedule->toArray());
                                            $folder = 'Person/' . $formatted;
                                            $oldPath = 'Picture/Face Recognition/' . $filename;
                                            $newPath = $folder . '/' . $filename;
                                            // $disk->move($oldPath, $newPath);
                                            $disk->copy($oldPath, $newPath);
                                            $disk->delete($oldPath);

                                        }
                                        else{
                                            $folders = 'Person/' . $formatted . '/duplicate';
                                            $safeTimeString = str_replace(':', '-', $timeString);
                                            $safeAddTime = str_replace(':', '-', $addtime);
                                            $filr = $safeTimeString . '-' . $safeAddTime . '_' . $filename;
                                            $oldPath = 'Picture/Face Recognition/' . $filename;
                                            $newPath = $folders . '/' . $filr;
                                            $disk->makeDirectory($folders);
                                            $disk->copy($oldPath, $newPath);
                                            $disk->delete($oldPath);
                                            continue;
                                        }
                                    }
                                    else{
                                        $addtime = Carbon::parse($person_face['time_out'])->addMinutes(1)->format('H:i:s');
                                        if($timeString > $addtime){
                                            $result = person_face::create($schedule->toArray());
                                            $folder = 'Person/' . $formatted;
                                            $oldPath = 'Picture/Face Recognition/' . $filename;
                                            $newPath = $folder . '/' . $filename;
                                            // $disk->move($oldPath, $newPath);
                                            $disk->copy($oldPath, $newPath);
                                            $disk->delete($oldPath);

                                        }
                                        else{
                                            $folders = 'Person/' . $formatted . '/duplicate';
                                            $safeTimeString = str_replace(':', '-', $timeString);
                                            $safeAddTime = str_replace(':', '-', $addtime);
                                            $filr = $safeTimeString . '-' . $safeAddTime . '_' . $filename;
                                            $oldPath = 'Picture/Face Recognition/' . $filename;
                                            $newPath = $folders . '/' . $filr;
                                            $disk->makeDirectory($folders);
                                            $disk->copy($oldPath, $newPath);
                                            $disk->delete($oldPath);
                                            continue;
                                        }
                                    }
                                }
                                else{
                                    $result = person_face::create($schedule->toArray());

                                    $folder = 'Person/' . $formatted;
                                    $oldPath = 'Picture/Face Recognition/' . $filename;
                                    $newPath = $folder . '/' . $filename;
                                    // $disk->move($oldPath, $newPath);
                                    $disk->copy($oldPath, $newPath);
                                    $disk->delete($oldPath);
                                }
                            }
                            // try {

                            //     self::sendAttendanceNotification($student,$camera,$schedule,$filename);

                            // } catch (Exception $notificationException) {

                            //     Log::error(
                            //         'Attendance notification failed',
                            //         [
                            //             'person_id' => $student['id'],
                            //             'person_no' => $code,
                            //             'camera_id' => $camera
                            //                 ? $camera['id']
                            //                 : null,
                            //             'filename' => $filename,
                            //             'error' => $notificationException->getMessage(),
                            //         ]
                            //     );
                            // }

                    }
                }
            }
            return response(["Type" => "S", "Message" => "Created successfully"]);

        } catch (Exception $e) {
            return response(["Type" => "E", "Message" => $e->getMessage()]);
        }
    }

    public function sendAttendanceNotification($student,$camera,$schedule,$filename)
    {
        try {
        if (!$camera) {

            Log::warning(
                'Notification skipped: Camera not found',
                [
                    'person_id' => $student['id'] ?? null,
                    'filename' => $filename,
                ]
            );

            return;
        }

        $notificationRole = DB::table('user_role')
            ->where('name', 'Notification')
            ->first();


        if (!$notificationRole) {

            Log::warning(
                'Notification skipped: Notification role not found'
            );

            return;
        }


        $notificationRoleId = $notificationRole->id;


        $users = user::select(
                'user.id',
                'user.notification'
            )
            ->where(
                'user.user_role_id',
                $notificationRoleId
            )
            ->get();


        $userIds = [];

        foreach ($users as $user) {

            if (empty($user->notification)) {
                continue;
            }

            $notifications = json_decode(
                $user->notification,
                true
            );

            if (!is_array($notifications)) {
                continue;
            }

            foreach ($notifications as $notification) {

                if (
                    isset($notification['id']) &&
                    isset($notification['is_active']) &&
                    $notification['is_active'] === true
                ) {
                    $userIds[] = $user->id;

                    break;
                }
            }
        }

        $userIds = array_values(
            array_unique($userIds)
        );

        if (empty($userIds)) {

            Log::info(
                'Notification skipped: No active users found',
                [
                    'camera_id' => $camera['id'],
                    'person_id' => $student['id'] ?? null,
                ]
            );

            return;
        }

        $subscriptions = user_login_info::whereIn(
                'user_id',
                $userIds
            )
            ->whereNotNull(
                'onesignal_subscription_id'
            )
            ->where(
                'onesignal_subscription_id',
                '!=',
                ''
            )
            ->distinct()
            ->pluck(
                'onesignal_subscription_id'
            )
            ->toArray();


        if (empty($subscriptions)) {

            Log::info(
                'Notification skipped: No OneSignal subscriptions',
                [
                    'user_ids' => $userIds,
                ]
            );

            return;
        }


       // =========================================================
        // 12. Determine Entry / Exit from Camera Type
        // =========================================================
        //
        // camera.type contains:
        //     in  -> Entry
        //     out -> Exit
        //

        $cameraType = strtolower(
            trim($camera['type'] ?? '')
        );

        if ($cameraType === 'in') {

            $attendanceType = 'Entry Notification';

            $action = 'entered';

            $attendanceStatus = 'in';

        } elseif ($cameraType === 'out') {

            $attendanceType = 'Exit Notification';

            $action = 'exited';

            $attendanceStatus = 'out';

        } else {

            Log::info(
                'Notification skipped: Invalid camera type',
                [
                    'camera_id' => $camera['id'],
                    'model_name' => $camera['model_name'] ?? null,
                    'type' => $camera['type'] ?? null,
                ]
            );

            return;
        }


        $departmentName = DB::table('department')
            ->where(
                'id',
                $student['department_id']
            )
            ->value('name');

        $departmentName =
            $departmentName ?? 'N/A';


        // =========================================================
        // 14. Get Designation Name
        // =========================================================

        $designationName = DB::table('designation')
            ->where(
                'id',
                $student['designation_id']
            )
            ->value('name');

        $designationName =
            $designationName ?? 'N/A';


        // =========================================================
        // 15. Camera Name
        // =========================================================

        $cameraName =
            $camera['model_name'] ?? 'N/A';


        // =========================================================
        // 16. Create Notification Message
        // =========================================================

        $message =
            $student['name']
            . ' - '
            . $departmentName
            . ' - '
            . $designationName
            . ' '
            . $action
            . ' '
            . $cameraName;


        $url =
            rtrim(
                env('PWA_URL'),
                '/'
            )
            . '/person/'
            . $student['id'];


        $imageUrl = $filename;


        $response = Http::withHeaders([

            'Authorization' =>
                'Key ' .
                env('ONESIGNAL_REST_API_KEY'),

            'Content-Type' =>
                'application/json',

        ])->post(
            'https://api.onesignal.com/notifications',
            [

                'app_id' =>
                    env('ONESIGNAL_APP_ID'),

                'include_subscription_ids' =>
                    $subscriptions,

                'headings' => [

                    'en' =>
                        $attendanceType,

                ],

                'contents' => [

                    'en' =>
                        $message,

                ],

                'url' =>
                    $url,
                'data' => [

                    'type' =>
                        'person_detection',

                    'person_id' =>
                        $student['id'],

                    'person_name' =>
                        $student['name'],

                    'department_id' =>
                        $student['department_id'],

                    'camera_id' =>
                        $camera['id'],

                    'camera_unique_id' =>
                        $camera['unique_id'] ?? null,

                    'image' =>
                        $imageUrl,

                    'attendance_type' =>
                        $attendanceStatus,

                ],
            ]
        );



        if ($response->failed()) {

            Log::error(
                'OneSignal notification failed',
                [
                    'person_id' =>
                        $student['id'],

                    'person_name' =>
                        $student['name'],

                    'camera_id' =>
                        $camera['id'],


                    'user_ids' =>
                        $userIds,

                    'subscriptions' =>
                        $subscriptions,

                    'response' =>
                        $response->json(),
                ]
            );

            return;
        }

        Log::info(
            'Attendance notification sent successfully',
            [
                'person_id' =>
                    $student['id'],

                'person_name' =>
                    $student['name'],

                'camera_id' =>
                    $camera['id'],

                'camera_name' =>
                    $cameraName,

                'user_ids' =>
                    $userIds,

                'subscription_count' =>
                    count($subscriptions),

                'attendance_type' =>
                    $attendanceStatus,
            ]
        );


        return $response->json();

    } catch (Exception $e) {

        Log::error(
            'Attendance notification exception',
            [
                'person_id' =>
                    $student['id'] ?? null,

                'filename' =>
                    $filename,

                'error' =>
                    $e->getMessage(),
            ]
        );

        return null;
    }
    }


    public function StrangerSendAttendanceNotification($camera,$filename)
    {
        try {
        if (!$camera) {

            Log::warning(
                'Notification skipped: Camera not found',
                [
                    'person_id' => $student['id'] ?? null,
                    'filename' => $filename,
                ]
            );

            return;
        }

        $notificationRole = DB::table('user_role')
            ->where('name', 'Notification')
            ->first();


        if (!$notificationRole) {

            Log::warning(
                'Notification skipped: Notification role not found'
            );

            return;
        }


        $notificationRoleId = $notificationRole->id;


        $users = user::select(
                'user.id',
                'user.notification'
            )
            ->where(
                'user.user_role_id',
                $notificationRoleId
            )
            ->get();


        $userIds = [];

        foreach ($users as $user) {

            if (empty($user->notification)) {
                continue;
            }

            $notifications = json_decode(
                $user->notification,
                true
            );

            if (!is_array($notifications)) {
                continue;
            }

            foreach ($notifications as $notification) {

                if (
                    isset($notification['id']) &&
                    isset($notification['is_active']) &&
                    $notification['is_active'] === true
                ) {
                    $userIds[] = $user->id;

                    break;
                }
            }
        }

        $userIds = array_values(
            array_unique($userIds)
        );

        if (empty($userIds)) {

            Log::info(
                'Notification skipped: No active users found',
                [
                    'camera_id' => $camera['id'],
                    'person_id' => $student['id'] ?? null,
                ]
            );

            return;
        }

        $subscriptions = user_login_info::whereIn(
                'user_id',
                $userIds
            )
            ->whereNotNull(
                'onesignal_subscription_id'
            )
            ->where(
                'onesignal_subscription_id',
                '!=',
                ''
            )
            ->distinct()
            ->pluck(
                'onesignal_subscription_id'
            )
            ->toArray();


        if (empty($subscriptions)) {

            Log::info(
                'Notification skipped: No OneSignal subscriptions',
                [
                    'user_ids' => $userIds,
                ]
            );

            return;
        }

        $cameraType = strtolower(
            trim($camera['type'] ?? '')
        );

        if ($cameraType === 'in') {

            $attendanceType = 'Entry Notification';

            $action = 'entered';

            $attendanceStatus = 'in';

        } elseif ($cameraType === 'out') {

            $attendanceType = 'Exit Notification';

            $action = 'exited';

            $attendanceStatus = 'out';

        } else {

            Log::info(
                'Notification skipped: Invalid camera type',
                [
                    'camera_id' => $camera['id'],
                    'model_name' => $camera['model_name'] ?? null,
                    'type' => $camera['type'] ?? null,
                ]
            );

            return;
        }

        $cameraName =
            $camera['model_name'] ?? 'N/A';

        $message =
            $action
            . ' '
            . $cameraName;

        $url =
            rtrim(
                env('PWA_URL'),
                '/'
            )
            . '/person/stranger';


        $imageUrl = $filename;


        $response = Http::withHeaders([

            'Authorization' =>
                'Key ' .
                env('ONESIGNAL_REST_API_KEY'),

            'Content-Type' =>
                'application/json',

        ])->post(
            'https://api.onesignal.com/notifications',
            [

                'app_id' =>
                    env('ONESIGNAL_APP_ID'),

                'include_subscription_ids' =>
                    $subscriptions,

                'headings' => [

                    'en' =>
                        $attendanceType,

                ],

                'contents' => [

                    'en' =>
                        $message,

                ],

                'url' =>
                    $url,
                'data' => [

                    'type' =>
                        'person_detection',

                    'camera_id' =>
                        $camera['id'],

                    'camera_unique_id' =>
                        $camera['unique_id'] ?? null,

                    'image' =>
                        $imageUrl,

                    'attendance_type' =>
                        $attendanceStatus,

                ],
            ]
        );


        if ($response->failed()) {

            Log::error(
                'OneSignal notification failed',
                [

                    'camera_id' =>
                        $camera['id'],


                    'user_ids' =>
                        $userIds,

                    'subscriptions' =>
                        $subscriptions,

                    'response' =>
                        $response->json(),
                ]
            );

            return;
        }

        Log::info(
            'Attendance notification sent successfully',
            [
                'camera_id' =>
                    $camera['id'],

                'camera_name' =>
                    $cameraName,

                'user_ids' =>
                    $userIds,

                'subscription_count' =>
                    count($subscriptions),

                'attendance_type' =>
                    $attendanceStatus,
            ]
        );


        return $response->json();

    } catch (Exception $e) {

        Log::error(
            'Attendance notification exception',
            [
                'person_id' =>
                    $student['id'] ?? null,

                'filename' =>
                    $filename,

                'error' =>
                    $e->getMessage(),
            ]
        );

        return null;
    }
    }

    /** * @OA\Get( * path="/api/AttendanceList/{start_date}/{end_date}/{student_id}", * summary="Get dashboard by date", * tags={"Person Face"}, * security={{"bearerAuth":{}}}, * * @OA\Parameter( * name="start_date", * in="path", * required=true, * description="Start Date", * @OA\Schema( * type="string", * format="date", * example="2026-10-07" * ) * ), * * @OA\Parameter( * name="end_date", * in="path", * required=true, * description="End Date", * @OA\Schema( * type="string", * format="date", * example="2026-10-08" * ) * ), * * @OA\Parameter( * name="student_id", * in="path", * required=true, * description="Student ID. Use 'null' or 'all' to get all students.", * @OA\Schema( * type="string", * example="null" * ) * ), * * @OA\Response( * response=200, * description="Dashboard data" * ), * * @OA\Response( * response=404, * description="Data not found" * ), * * @OA\Response( * response=500, * description="Internal server error" * ) * ) */
    public function AttendanceList($start_date , $end_date , $student_id = null)
    {
        try {
            if($student_id == null || $student_id == '' || $student_id == 'null' || $student_id == 'all'){
                $qry = "
                    WITH worked_ins AS (
                        SELECT
                            si.id AS in_id,
                            si.person_id,
                            s.name AS student_name,
                            s.register_number,
                            d.name AS department_name,
                            d2.name AS designation_name,
                            s.image,
                            si.person_no,
                            si.date,
                            si.time_in,
                            si.image AS time_in_image,
                            c.camera_category_id,
                            cc.name AS category_name,
                            ROW_NUMBER() OVER (
                                PARTITION BY si.person_id, DATE(si.date), c.camera_category_id
                                ORDER BY si.time_in, si.id
                            ) AS rn
                        FROM person_face si
                        INNER JOIN person s ON s.id = si.person_id
                        LEFT JOIN department d ON d.id = s.department_id
                        LEFT JOIN designation d2 ON d2.id = s.designation_id
                        INNER JOIN camera c ON c.id = si.camera_id
                        INNER JOIN camera_category cc
                            ON cc.id = c.camera_category_id
                            AND cc.is_worked_hours = 1
                        WHERE si.type = 'IN'
                        AND DATE(si.date) BETWEEN '$start_date' AND '$end_date'
                    ),

                    worked_outs AS (
                        SELECT
                            si.id AS out_id,
                            si.person_id,
                            si.date,
                            si.time_out,
                            si.image AS time_out_image,
                            c.camera_category_id,
                            ROW_NUMBER() OVER (
                                PARTITION BY si.person_id, DATE(si.date), c.camera_category_id
                                ORDER BY si.time_out, si.id
                            ) AS rn
                        FROM person_face si
                        INNER JOIN camera c ON c.id = si.camera_id
                        INNER JOIN camera_category cc
                            ON cc.id = c.camera_category_id
                            AND cc.is_worked_hours = 1
                        WHERE si.type = 'OUT'
                        AND DATE(si.date) BETWEEN '$start_date' AND '$end_date'
                    ),

                    non_work_ins AS (
                        SELECT
                            si.id,
                            si.person_id,
                            DATE(si.date) AS attendance_date,
                            si.time_in,
                            c.camera_category_id,
                            cc.name AS category_name,
                            ROW_NUMBER() OVER (
                                PARTITION BY si.person_id, DATE(si.date), c.camera_category_id
                                ORDER BY si.time_in, si.id
                            ) AS rn
                        FROM person_face si
                        INNER JOIN camera c ON c.id = si.camera_id
                        INNER JOIN camera_category cc
                            ON cc.id = c.camera_category_id
                            AND cc.is_worked_hours = 0
                        WHERE si.type = 'IN'
                        AND DATE(si.date) BETWEEN '$start_date' AND '$end_date'
                    ),

                    non_work_outs AS (
                        SELECT
                            si.id,
                            si.person_id,
                            DATE(si.date) AS attendance_date,
                            si.time_out,
                            c.camera_category_id,
                            ROW_NUMBER() OVER (
                                PARTITION BY si.person_id, DATE(si.date), c.camera_category_id
                                ORDER BY si.time_out, si.id
                            ) AS rn
                        FROM person_face si
                        INNER JOIN camera c ON c.id = si.camera_id
                        INNER JOIN camera_category cc
                            ON cc.id = c.camera_category_id
                            AND cc.is_worked_hours = 0
                        WHERE si.type = 'OUT'
                        AND DATE(si.date) BETWEEN '$start_date' AND '$end_date'
                    ),

                    non_work_pairs AS (
                        SELECT
                            ni.person_id,
                            ni.attendance_date,
                            ni.time_in,
                            nwo.time_out,
                            ni.camera_category_id,
                            ni.category_name,
                            TIMESTAMPDIFF(
                                SECOND,
                                ni.time_in,
                                nwo.time_out
                            ) AS non_worked_seconds
                        FROM non_work_ins ni
                        INNER JOIN non_work_outs nwo
                            ON nwo.person_id = ni.person_id
                            AND nwo.attendance_date = ni.attendance_date
                            AND nwo.camera_category_id = ni.camera_category_id
                            AND nwo.rn = ni.rn
                            AND nwo.time_out >= ni.time_in
                    ),

                    non_work_duration AS (
                        SELECT
                            person_id,
                            attendance_date,
                            SUM(non_worked_seconds) AS non_worked_seconds
                        FROM non_work_pairs
                        GROUP BY person_id, attendance_date
                    ),

                    non_work_list AS (
                        SELECT
                            person_id,
                            attendance_date,
                            GROUP_CONCAT(
                                CONCAT(
                                    TIME_FORMAT(time_in, '%H:%i'),
                                    ' - ',
                                    TIME_FORMAT(time_out, '%H:%i'),
                                    ' ',
                                    category_name
                                )
                                ORDER BY time_in, camera_category_id
                                SEPARATOR ', '
                            ) AS non_worked_time_list
                        FROM non_work_pairs
                        GROUP BY person_id, attendance_date
                    ),

                    worked_pairs AS (
                        SELECT
                            wi.person_id,
                            DATE(wi.date) AS attendance_date,
                            wi.time_in,
                            wo.time_out,
                            wi.camera_category_id,
                            wi.category_name,
                            TIMESTAMPDIFF(
                                SECOND,
                                wi.time_in,
                                wo.time_out
                            ) AS worked_seconds
                        FROM worked_ins wi
                        INNER JOIN worked_outs wo
                            ON wo.person_id = wi.person_id
                            AND DATE(wo.date) = DATE(wi.date)
                            AND wo.camera_category_id = wi.camera_category_id
                            AND wo.rn = wi.rn
                            AND wo.time_out >= wi.time_in
                    ),

                    worked_sessions AS (
                        SELECT
                            person_id,
                            attendance_date,
                            camera_category_id,
                            category_name,
                            MIN(time_in) AS first_time_in,
                            MAX(time_out) AS last_time_out,
                            SUM(worked_seconds) AS worked_seconds,
                            COUNT(*) AS total_sessions
                        FROM worked_pairs
                        GROUP BY
                            person_id,
                            attendance_date,
                            camera_category_id,
                            category_name
                    ),

                    worked_duration AS (
                        SELECT
                            person_id,
                            attendance_date,
                            MIN(first_time_in) AS first_time_in,
                            MAX(last_time_out) AS last_time_out,
                            SUM(worked_seconds) AS total_duration_seconds
                        FROM worked_sessions
                        GROUP BY person_id, attendance_date
                    ),

                    worked_time_list AS (
                        SELECT
                            person_id,
                            attendance_date,
                            GROUP_CONCAT(
                                CONCAT(
                                    TIME_FORMAT(time_in, '%H:%i'),
                                    ' - ',
                                    TIME_FORMAT(time_out, '%H:%i'),
                                    ' ',
                                    category_name
                                )
                                ORDER BY time_in, camera_category_id
                                SEPARATOR ', '
                            ) AS worked_time_list
                        FROM worked_pairs
                        GROUP BY person_id, attendance_date
                    ),

                    attendance_calculation AS (
                        SELECT
                            ti.person_id,
                            MAX(ti.student_name) AS student_name,
                            MAX(ti.person_no) AS person_no,
                            MAX(ti.register_number) AS register_number,
                            MAX(ti.department_name) AS department_name,
                            MAX(ti.designation_name) AS designation_name,
                            MAX(ti.image) AS image,
                            DATE(ti.date) AS attendance_date,

                            wd.first_time_in AS time_in,
                            wd.last_time_out AS time_out,

                            COALESCE(wd.total_duration_seconds, 0)
                                AS total_duration_seconds,

                            COALESCE(nw.non_worked_seconds, 0)
                                AS non_worked_seconds,

                            GREATEST(
                                0,
                                COALESCE(wd.total_duration_seconds, 0)
                                - COALESCE(nw.non_worked_seconds, 0)
                            ) AS actual_worked_seconds,

                            nwl.non_worked_time_list,
                            wtl.worked_time_list

                        FROM worked_ins ti

                        INNER JOIN worked_duration wd
                            ON wd.person_id = ti.person_id
                            AND wd.attendance_date = DATE(ti.date)

                        LEFT OUTER JOIN non_work_duration nw
                            ON nw.person_id = ti.person_id
                            AND nw.attendance_date = DATE(ti.date)

                        LEFT OUTER JOIN non_work_list nwl
                            ON nwl.person_id = ti.person_id
                            AND nwl.attendance_date = DATE(ti.date)

                        LEFT OUTER JOIN worked_time_list wtl
                            ON wtl.person_id = ti.person_id
                            AND wtl.attendance_date = DATE(ti.date)

                        GROUP BY
                            ti.person_id,
                            DATE(ti.date),
                            wd.first_time_in,
                            wd.last_time_out,
                            wd.total_duration_seconds,
                            nw.non_worked_seconds,
                            nwl.non_worked_time_list,
                            wtl.worked_time_list
                    )

                    SELECT
                        person_id,
                        student_name,
                        person_no,
                        register_number,
                        department_name,
                        designation_name,
                        image,
                        attendance_date AS date,
                        time_in,
                        time_out,

                        TIME_FORMAT(
                        SEC_TO_TIME(total_duration_seconds),
                        '%H:%i:%s'
                    ) AS total_duration,

                    -- Non-worked hours
                    TIME_FORMAT(
                        SEC_TO_TIME(non_worked_seconds),
                        '%H:%i:%s'
                    ) AS non_worked_hours,

                    -- Non-worked time details
                    non_worked_time_list,

                    -- Worked time details
                    worked_time_list,

                    -- Actual worked hours
                    TIME_FORMAT(
                        SEC_TO_TIME(actual_worked_seconds),
                        '%H:%i:%s'
                    ) AS worked_hours,

                    -- OT after 8 hours
                    TIME_FORMAT(
                        SEC_TO_TIME(
                            GREATEST(actual_worked_seconds - 28800, 0)
                        ),
                        '%H:%i:%s'
                    ) AS ot_hours,

                    -- Total worked hours
                    TIME_FORMAT(
                        SEC_TO_TIME(actual_worked_seconds),
                        '%H:%i:%s'
                    ) AS total_worked_hours,

                        -- Debug values
                        total_duration_seconds,
                        non_worked_seconds,
                        actual_worked_seconds

                    FROM attendance_calculation
                    ORDER BY person_id, attendance_date;
            ";


            }
            else{
                $qry = "

                    WITH worked_ins AS (
                        SELECT
                            si.id AS in_id,
                            si.person_id,
                            s.name AS student_name,
                            s.register_number,
                            d.name AS department_name,
                            d2.name AS designation_name,
                            s.image,
                            si.person_no,
                            si.date,
                            si.time_in,
                            si.image AS time_in_image,
                            c.camera_category_id,
                            cc.name AS category_name,
                            ROW_NUMBER() OVER (
                                PARTITION BY si.person_id, DATE(si.date), c.camera_category_id
                                ORDER BY si.time_in, si.id
                            ) AS rn
                        FROM person_face si
                        INNER JOIN person s ON s.id = si.person_id
                        LEFT JOIN department d ON d.id = s.department_id
                        LEFT JOIN designation d2 ON d2.id = s.designation_id
                        INNER JOIN camera c ON c.id = si.camera_id
                        INNER JOIN camera_category cc
                            ON cc.id = c.camera_category_id
                            AND cc.is_worked_hours = 1
                        WHERE si.type = 'IN'
                        AND DATE(si.date) BETWEEN '$start_date' AND '$end_date'
                        AND si.person_id = '$student_id'
                    ),

                    worked_outs AS (
                        SELECT
                            si.id AS out_id,
                            si.person_id,
                            si.date,
                            si.time_out,
                            si.image AS time_out_image,
                            c.camera_category_id,
                            ROW_NUMBER() OVER (
                                PARTITION BY si.person_id, DATE(si.date), c.camera_category_id
                                ORDER BY si.time_out, si.id
                            ) AS rn
                        FROM person_face si
                        INNER JOIN camera c ON c.id = si.camera_id
                        INNER JOIN camera_category cc
                            ON cc.id = c.camera_category_id
                            AND cc.is_worked_hours = 1
                        WHERE si.type = 'OUT'
                        AND DATE(si.date) BETWEEN '$start_date' AND '$end_date'
                        AND si.person_id = '$student_id'
                    ),

                    non_work_ins AS (
                        SELECT
                            si.id,
                            si.person_id,
                            DATE(si.date) AS attendance_date,
                            si.time_in,
                            c.camera_category_id,
                            cc.name AS category_name,
                            ROW_NUMBER() OVER (
                                PARTITION BY si.person_id, DATE(si.date), c.camera_category_id
                                ORDER BY si.time_in, si.id
                            ) AS rn
                        FROM person_face si
                        INNER JOIN camera c ON c.id = si.camera_id
                        INNER JOIN camera_category cc
                            ON cc.id = c.camera_category_id
                            AND cc.is_worked_hours = 0
                        WHERE si.type = 'IN'
                        AND DATE(si.date) BETWEEN '$start_date' AND '$end_date'
                        AND si.person_id = '$student_id'
                    ),

                    non_work_outs AS (
                        SELECT
                            si.id,
                            si.person_id,
                            DATE(si.date) AS attendance_date,
                            si.time_out,
                            c.camera_category_id,
                            ROW_NUMBER() OVER (
                                PARTITION BY si.person_id, DATE(si.date), c.camera_category_id
                                ORDER BY si.time_out, si.id
                            ) AS rn
                        FROM person_face si
                        INNER JOIN camera c ON c.id = si.camera_id
                        INNER JOIN camera_category cc
                            ON cc.id = c.camera_category_id
                            AND cc.is_worked_hours = 0
                        WHERE si.type = 'OUT'
                        AND DATE(si.date) BETWEEN '$start_date' AND '$end_date'
                        AND si.person_id = '$student_id'
                    ),

                    non_work_pairs AS (
                        SELECT
                            ni.person_id,
                            ni.attendance_date,
                            ni.time_in,
                            nwo.time_out,
                            ni.camera_category_id,
                            ni.category_name,
                            TIMESTAMPDIFF(
                                SECOND,
                                ni.time_in,
                                nwo.time_out
                            ) AS non_worked_seconds
                        FROM non_work_ins ni
                        INNER JOIN non_work_outs nwo
                            ON nwo.person_id = ni.person_id
                            AND nwo.attendance_date = ni.attendance_date
                            AND nwo.camera_category_id = ni.camera_category_id
                            AND nwo.rn = ni.rn
                            AND nwo.time_out >= ni.time_in
                    ),

                    non_work_duration AS (
                        SELECT
                            person_id,
                            attendance_date,
                            SUM(non_worked_seconds) AS non_worked_seconds
                        FROM non_work_pairs
                        GROUP BY person_id, attendance_date
                    ),

                    non_work_list AS (
                        SELECT
                            person_id,
                            attendance_date,
                            GROUP_CONCAT(
                                CONCAT(
                                    TIME_FORMAT(time_in, '%H:%i'),
                                    ' - ',
                                    TIME_FORMAT(time_out, '%H:%i'),
                                    ' ',
                                    category_name
                                )
                                ORDER BY time_in, camera_category_id
                                SEPARATOR ', '
                            ) AS non_worked_time_list
                        FROM non_work_pairs
                        GROUP BY person_id, attendance_date
                    ),

                    worked_pairs AS (
                        SELECT
                            wi.person_id,
                            DATE(wi.date) AS attendance_date,
                            wi.time_in,
                            wo.time_out,
                            wi.camera_category_id,
                            wi.category_name,
                            TIMESTAMPDIFF(
                                SECOND,
                                wi.time_in,
                                wo.time_out
                            ) AS worked_seconds
                        FROM worked_ins wi
                        INNER JOIN worked_outs wo
                            ON wo.person_id = wi.person_id
                            AND DATE(wo.date) = DATE(wi.date)
                            AND wo.camera_category_id = wi.camera_category_id
                            AND wo.rn = wi.rn
                            AND wo.time_out >= wi.time_in
                    ),

                    worked_sessions AS (
                        SELECT
                            person_id,
                            attendance_date,
                            camera_category_id,
                            category_name,
                            MIN(time_in) AS first_time_in,
                            MAX(time_out) AS last_time_out,
                            SUM(worked_seconds) AS worked_seconds,
                            COUNT(*) AS total_sessions
                        FROM worked_pairs
                        GROUP BY
                            person_id,
                            attendance_date,
                            camera_category_id,
                            category_name
                    ),

                    worked_duration AS (
                        SELECT
                            person_id,
                            attendance_date,
                            MIN(first_time_in) AS first_time_in,
                            MAX(last_time_out) AS last_time_out,
                            SUM(worked_seconds) AS total_duration_seconds
                        FROM worked_sessions
                        GROUP BY person_id, attendance_date
                    ),

                    worked_time_list AS (
                        SELECT
                            person_id,
                            attendance_date,
                            GROUP_CONCAT(
                                CONCAT(
                                    TIME_FORMAT(time_in, '%H:%i'),
                                    ' - ',
                                    TIME_FORMAT(time_out, '%H:%i'),
                                    ' ',
                                    category_name
                                )
                                ORDER BY time_in, camera_category_id
                                SEPARATOR ', '
                            ) AS worked_time_list
                        FROM worked_pairs
                        GROUP BY person_id, attendance_date
                    ),

                    attendance_calculation AS (
                        SELECT
                            ti.person_id,
                            MAX(ti.student_name) AS student_name,
                            MAX(ti.person_no) AS person_no,
                            MAX(ti.register_number) AS register_number,
                            MAX(ti.department_name) AS department_name,
                            MAX(ti.designation_name) AS designation_name,
                            MAX(ti.image) AS image,
                            DATE(ti.date) AS attendance_date,

                            wd.first_time_in AS time_in,
                            wd.last_time_out AS time_out,

                            COALESCE(wd.total_duration_seconds, 0)
                                AS total_duration_seconds,

                            COALESCE(nw.non_worked_seconds, 0)
                                AS non_worked_seconds,

                            GREATEST(
                                0,
                                COALESCE(wd.total_duration_seconds, 0)
                                - COALESCE(nw.non_worked_seconds, 0)
                            ) AS actual_worked_seconds,

                            nwl.non_worked_time_list,
                            wtl.worked_time_list

                        FROM worked_ins ti

                        INNER JOIN worked_duration wd
                            ON wd.person_id = ti.person_id
                            AND wd.attendance_date = DATE(ti.date)

                        LEFT OUTER JOIN non_work_duration nw
                            ON nw.person_id = ti.person_id
                            AND nw.attendance_date = DATE(ti.date)

                        LEFT OUTER JOIN non_work_list nwl
                            ON nwl.person_id = ti.person_id
                            AND nwl.attendance_date = DATE(ti.date)

                        LEFT OUTER JOIN worked_time_list wtl
                            ON wtl.person_id = ti.person_id
                            AND wtl.attendance_date = DATE(ti.date)

                        GROUP BY
                            ti.person_id,
                            DATE(ti.date),
                            wd.first_time_in,
                            wd.last_time_out,
                            wd.total_duration_seconds,
                            nw.non_worked_seconds,
                            nwl.non_worked_time_list,
                            wtl.worked_time_list
                    )

                    SELECT
                        person_id,
                        student_name,
                        person_no,
                        register_number,
                        department_name,
                        designation_name,
                        image,
                        attendance_date AS date,
                        time_in,
                        time_out,

                        TIME_FORMAT(
                        SEC_TO_TIME(total_duration_seconds),
                        '%H:%i:%s'
                    ) AS total_duration,

                    -- Non-worked hours
                    TIME_FORMAT(
                        SEC_TO_TIME(non_worked_seconds),
                        '%H:%i:%s'
                    ) AS non_worked_hours,

                    -- Non-worked time details
                    non_worked_time_list,

                    -- Worked time details
                    worked_time_list,

                    -- Actual worked hours
                    TIME_FORMAT(
                        SEC_TO_TIME(actual_worked_seconds),
                        '%H:%i:%s'
                    ) AS worked_hours,

                    -- OT after 8 hours
                    TIME_FORMAT(
                        SEC_TO_TIME(
                            GREATEST(actual_worked_seconds - 28800, 0)
                        ),
                        '%H:%i:%s'
                    ) AS ot_hours,

                    -- Total worked hours
                    TIME_FORMAT(
                        SEC_TO_TIME(actual_worked_seconds),
                        '%H:%i:%s'
                    ) AS total_worked_hours,

                        -- Debug values
                        total_duration_seconds,
                        non_worked_seconds,
                        actual_worked_seconds

                    FROM attendance_calculation
                    ORDER BY person_id, attendance_date;

            ";

            }

            $data = DB::select($qry);
            return response($data);
        } catch (Exception $e) {
            return response(["Type" => "E", "Message" => $e->getMessage()]);
        }
    }

    //  public function AttendanceList($start_date , $end_date , $student_id = null)
    // {
    //     try {
    //         if($student_id == null || $student_id == '' || $student_id == 'null' || $student_id == 'all'){
    //             $qry = "
    //             WITH time_ins AS (
    //             SELECT
    //                 si.id AS in_id,
    //                 si.person_id,
    //                 s.name AS student_name,
    //                 s.register_number,
    //                 d.name AS department_name,
    //                 d2.name AS designation_name,
    //                 s.image,
    //                 si.person_no,
    //                 si.date,
    //                 si.created_on AS time_in_datetime,
    //                 si.time_in,
    //                 si.image AS time_in_image,

    //                 ROW_NUMBER() OVER (
    //                     PARTITION BY si.person_id, DATE(si.date)
    //                     ORDER BY si.time_in, si.id
    //                 ) AS rn

    //             FROM person_face si

    //             INNER JOIN person s
    //                 ON s.id = si.person_id

    //             LEFT JOIN department d
    //                 ON d.id = s.department_id

    //             LEFT JOIN designation d2
    //                 ON d2.id = s.designation_id

    //             WHERE si.type = 'IN'
    //             AND DATE(si.date) BETWEEN '$start_date' AND '$end_date'
    //         ),

    //         time_outs AS (
    //             SELECT
    //                 si.id AS out_id,
    //                 si.person_id,
    //                 si.date,
    //                 si.created_on AS time_out_datetime,
    //                 si.time_out,
    //                 si.image AS time_out_image,

    //                 ROW_NUMBER() OVER (
    //                     PARTITION BY si.person_id, DATE(si.date)
    //                     ORDER BY si.time_out, si.id
    //                 ) AS rn

    //             FROM person_face si

    //             WHERE si.type = 'OUT'
    //             AND DATE(si.date) BETWEEN '$start_date' AND '$end_date'
    //         )

    //         SELECT
    //             ti.person_id,
    //             ti.student_name,
    //             ti.person_no,
    //             ti.register_number,
    //             ti.department_name,
    //             ti.designation_name,
    //             ti.image,
    //             ti.date,

    //             ti.time_in,
    //             tos.time_out,

    //             TIME_FORMAT(
    //                 TIMEDIFF(
    //                     tos.time_out,
    //                     ti.time_in
    //                 ),
    //                 '%H:%i:%s'
    //             ) AS worked_hours,

    //             ti.time_in_image,
    //             tos.time_out_image

    //         FROM time_ins ti

    //         LEFT OUTER JOIN time_outs tos
    //             ON tos.person_id = ti.person_id
    //             AND DATE(tos.date) = DATE(ti.date)
    //             AND tos.rn = ti.rn

    //         ORDER BY
    //             ti.person_id,
    //             ti.date,
    //             ti.rn;

    //         ";


    //         }
    //         else{
    //             $qry = "
    //             WITH time_ins AS (
    //             SELECT
    //                 si.id AS in_id,
    //                 si.person_id,
    //                 s.name AS student_name,
    //                 s.register_number,
    //                 d.name AS department_name,
    //                 d2.name AS designation_name,
    //                 s.image,
    //                 si.person_no,
    //                 si.date,
    //                 si.created_on AS time_in_datetime,
    //                 si.time_in,
    //                 si.image AS time_in_image,

    //                 ROW_NUMBER() OVER (
    //                     PARTITION BY si.person_id, DATE(si.date)
    //                     ORDER BY si.time_in, si.id
    //                 ) AS rn

    //             FROM person_face si

    //             INNER JOIN person s
    //                 ON s.id = si.person_id

    //             LEFT JOIN department d
    //                 ON d.id = s.department_id

    //             LEFT JOIN designation d2
    //                 ON d2.id = s.designation_id

    //             WHERE si.type = 'IN'
    //             AND DATE(si.date) BETWEEN '$start_date' AND '$end_date'
    //             AND si.person_id = '$student_id'
    //         ),

    //         time_outs AS (
    //             SELECT
    //                 si.id AS out_id,
    //                 si.person_id,
    //                 si.date,
    //                 si.created_on AS time_out_datetime,
    //                 si.time_out,
    //                 si.image AS time_out_image,

    //                 ROW_NUMBER() OVER (
    //                     PARTITION BY si.person_id, DATE(si.date)
    //                     ORDER BY si.time_out, si.id
    //                 ) AS rn

    //             FROM person_face si

    //             WHERE si.type = 'OUT'
    //             AND DATE(si.date) BETWEEN '$start_date' AND '$end_date'
    //             AND si.person_id = '$student_id'
    //         )

    //         SELECT
    //             ti.person_id,
    //             ti.student_name,
    //             ti.person_no,
    //             ti.register_number,
    //             ti.department_name,
    //             ti.designation_name,
    //             ti.image,
    //             ti.date,

    //             ti.time_in,
    //             tos.time_out,

    //             TIME_FORMAT(
    //                 TIMEDIFF(
    //                     tos.time_out,
    //                     ti.time_in
    //                 ),
    //                 '%H:%i:%s'
    //             ) AS worked_hours,

    //             ti.time_in_image,
    //             tos.time_out_image

    //         FROM time_ins ti

    //         LEFT OUTER JOIN time_outs tos
    //             ON tos.person_id = ti.person_id
    //             AND DATE(tos.date) = DATE(ti.date)
    //             AND tos.rn = ti.rn

    //         ORDER BY
    //             ti.person_id,
    //             ti.date,
    //             ti.rn;
    //         ";

    //         }

    //         $data = DB::select($qry);
    //         return response($data);
    //     } catch (Exception $e) {
    //         return response(["Type" => "E", "Message" => $e->getMessage()]);
    //     }
    // }

    // public function AttendanceList($start_date , $end_date , $student_id = null)
    // {
    //     try {
    //         if($student_id == null || $student_id == '' || $student_id == 'null'){
    //             $qry = "
    //             WITH time_ins AS (
    //             SELECT
    //                 si.person_id,
    //                 s.name AS student_name,
    //                 s.register_number,
    //                 s.image,
    //                 si.person_no,
    //                 si.date,
    //                 DATE_FORMAT(si.created_on, '%H:%i:%s') as time_in,
    //                 si.image AS time_in_image,
    //                 ROW_NUMBER() OVER (PARTITION BY si.person_id, si.date ORDER BY DATE_FORMAT(si.created_on, '%H:%i:%s')) AS rn
    //             FROM person_face si
    //             inner JOIN person s ON s.id = si.person_id
    //             WHERE si.type = 'IN'
    //             and DATE_FORMAT(si.created_on, '%Y-%m-%d') BETWEEN '$start_date' AND '$end_date'
    //         ),

    //         time_outs AS (
    //             SELECT
    //                 si.person_id,
    //                 si.date,
    //                 DATE_FORMAT(si.created_on, '%H:%i:%s') as time_out,
    //                 si.image AS time_out_image,
    //                 ROW_NUMBER() OVER (PARTITION BY si.person_id, si.date ORDER BY DATE_FORMAT(si.created_on, '%H:%i:%s')) AS rn
    //             FROM person_face si
    //             WHERE si.type = 'OUT'
    //             and DATE_FORMAT(si.created_on, '%Y-%m-%d') BETWEEN '$start_date' AND '$end_date'
    //         )

    //         SELECT
    //             ti.person_id,
    //             ti.student_name,
    //             ti.person_no,
    //             ti.register_number,
    //             ti.image,
    //             ti.date,
    //             ti.time_in,
    //             to_.time_out,
    //             ti.time_in_image,
    //             to_.time_out_image
    //         FROM time_ins ti
    //         LEFT JOIN time_outs to_
    //             ON ti.person_id = to_.person_id
    //         AND ti.date = to_.date
    //         AND ti.rn = to_.rn
    //         ORDER BY ti.person_id, ti.date, ti.time_in;
    //         ";


    //         }
    //         else{
    //             $qry = "
    //             WITH time_ins AS (
    //             SELECT
    //                 si.person_id,
    //                 s.name AS student_name,
    //                 s.register_number,
    //                 s.image,
    //                 si.person_no,
    //                 si.date,
    //                 DATE_FORMAT(si.created_on, '%H:%i:%s') as time_in,
    //                 si.image AS time_in_image,
    //                 ROW_NUMBER() OVER (PARTITION BY si.person_id, si.date ORDER BY DATE_FORMAT(si.created_on, '%H:%i:%s')) AS rn
    //             FROM person_face si
    //             inner JOIN person s ON s.id = si.person_id
    //             WHERE si.type = 'IN'
    //             and DATE_FORMAT(si.created_on, '%Y-%m-%d') BETWEEN '$start_date' AND '$end_date'
    //             AND si.person_id = '$student_id'
    //         ),

    //         time_outs AS (
    //             SELECT
    //                 si.person_id,
    //                 si.date,
    //                 DATE_FORMAT(si.created_on, '%H:%i:%s') as time_out,
    //                 si.image AS time_out_image,
    //                 ROW_NUMBER() OVER (PARTITION BY si.person_id, si.date ORDER BY DATE_FORMAT(si.created_on, '%H:%i:%s')) AS rn
    //             FROM person_face si
    //             WHERE si.type = 'OUT'
    //             and DATE_FORMAT(si.created_on, '%Y-%m-%d') BETWEEN '$start_date' AND '$end_date'
    //             AND si.person_id = '$student_id'
    //         )

    //         SELECT
    //             ti.person_id,
    //             ti.student_name,
    //             ti.person_no,
    //             ti.register_number,
    //             ti.image,
    //             ti.date,
    //             ti.time_in,
    //             to_.time_out,
    //             ti.time_in_image,
    //             to_.time_out_image
    //         FROM time_ins ti
    //         LEFT JOIN time_outs to_
    //             ON ti.person_id = to_.person_id
    //         AND ti.date = to_.date
    //         AND ti.rn = to_.rn
    //         ORDER BY ti.person_id, ti.date, ti.time_in;
    //         ";

    //         }

    //         $data = DB::select($qry);
    //         return response($data);
    //     } catch (Exception $e) {
    //         return response(["Type" => "E", "Message" => $e->getMessage()]);
    //     }
    // }

    /**
     * @OA\Get(
     *     path="/api/PersonFaceList",
     *     tags={"Person Face"},
     *     summary="Get list of person faces",
     *     @OA\Response(
     *         response=200,
     *         description="List of person faces"
     *     )
     * )
     */
    public function PersonFaceList()
    {
        try {
            $path = storage_path('app/public/Upload/personimage/');
            $files = File::allFiles($path);
            foreach ($files as $file) {
                $filename = $file->getFilename(); // 1266_Karthikeyan.JPG
                $id = explode('_', $filename)[0];
                $names = explode('_', $filename)[1];
                $dd = explode('.', $names);
                $name = $dd[0];
                $person = person::where('register_number', $id)
                    ->where('name', $name)
                    ->first();
                if ($person) {
                        $person->image = env('Live_Url') . 'Upload/personimage/' . $filename;
                        $person->save();
                }
            }
            $data = "";
            return response($data);
        } catch (Exception $e) {
            return response(["Type" => "E", "Message" => $e->getMessage()]);
        }
    }
}
