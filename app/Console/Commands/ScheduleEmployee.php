<?php

namespace App\Console\Commands;

use App\Http\Model\camera;
use App\Http\Model\category;
use App\Http\Model\person;
use App\Http\Model\person_face;
use App\Http\Model\user;
use App\Http\Model\user_login_info;
use Carbon\Carbon;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ScheduleEmployee extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'schedule-employee';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        ini_set('max_execution_time', 900000000000);
        ini_set('memory_limit', '-1');
        self::EmployeeImport();
    }

    public static function EmployeeImport()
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
                preg_match('/^(.+?)\(/', $filename, $matches);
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
                                //                 self::StrangerSendAttendanceNotification($camera,$filename);

                                //             } catch (Exception $notificationException) {

                                //                 Log::error(
                                //                     'Attendance notification failed',
                                //                     [
                                //                         'person_id' => 'Stranger',
                                //                         'camera_id' => $camera
                                //                             ? $camera['id']
                                //                             : null,
                                //                         'filename' => $filename,
                                //                         'error' => $notificationException->getMessage(),
                                //                     ]
                                //                 );
                                //             }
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

                            //         self::sendAttendanceNotification($student,$camera,$schedule,$filename);

                            //     } catch (Exception $notificationException) {

                            //         Log::error(
                            //             'Attendance notification failed',
                            //             [
                            //                 'person_id' => $student['id'],
                            //                 'person_no' => $code,
                            //                 'camera_id' => $camera
                            //                     ? $camera['id']
                            //                     : null,
                            //                 'filename' => $filename,
                            //                 'error' => $notificationException->getMessage(),
                            //             ]
                            //         );
                            //     }

                    }
                }
            }
            return response(["Type" => "S", "Message" => "Created successfully"]);

        } catch (Exception $e) {
            return response(["Type" => "E", "Message" => $e->getMessage()]);
        }
    }

    public static function sendAttendanceNotification($student,$camera,$schedule,$filename)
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


    public static function StrangerSendAttendanceNotification($camera,$filename)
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
}
