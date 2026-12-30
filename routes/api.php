<?php

use App\Http\Middleware\BasicAuth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('APIToken')->group(function () {

    Route::get('UserRoleById/{id}', 'UserRoleController@ById');
    Route::post('UserRoleInsert', 'UserRoleController@Insert');
    Route::Put('UserRoleUpdate', 'UserRoleController@Update');
    Route::Delete('UserRoleDelete/{id}', 'UserRoleController@Delete');

    Route::get('UserList', 'UserController@List');
    Route::get('UserById/{id}', 'UserController@ById');
    Route::post('UserInsert', 'UserController@Insert');
    Route::post('NewUserInsert', 'UserController@NewUserInsert');
    Route::Put('UserUpdate', 'UserController@Update');
    Route::get('UserDelete/{id}', 'UserController@Delete');
    Route::post('UserLogout', 'UserController@UserLogout');
    Route::post('ChangePassword', 'UserController@ChangePassword');
    Route::post('DecryptPassword', 'UserController@DecryptPassord');
    Route::Put('RefreshOneSignalUpdate', 'UserController@RefreshOneSignalUpdate');
    Route::get('UserCameraPermissionList/{user_id}', 'UserController@UserCameraPermissionList');
    Route::post('UserCameraPermissionSave', 'UserController@UserCameraPermissionSave');

    Route::get('AppSettingsList', 'AppSettingsController@List');
    Route::get('AppSettingsById/{id}', 'AppSettingsController@ById');
    Route::post('AppSettingsInsert', 'AppSettingsController@Insert');
    Route::Put('AppSettingsUpdate', 'AppSettingsController@Update');
    Route::Delete('AppSettingsDelete/{id}', 'AppSettingsController@Delete');


    Route::get('BranchList', 'BranchController@List');
    Route::get('BranchById/{id}', 'BranchController@ById');
    Route::post('BranchInsert', 'BranchController@Insert');
    Route::put('BranchUpdate', 'BranchController@Update');
    Route::delete('BranchDelete/{id}', 'BranchController@Delete');


    Route::get('BlockList', 'BlockController@List');
    Route::get('BlockById/{id}', 'BlockController@ById');
    Route::post('BlockInsert', 'BlockController@Insert');
    Route::Put('BlockUpdate', 'BlockController@Update');
    Route::Delete('BlockDelete/{id}', 'BlockController@Delete');

    Route::get('FloorList', 'FloorController@List');
    Route::get('FloorById/{id}', 'FloorController@ById');
    Route::post('FloorInsert', 'FloorController@Insert');
    Route::Put('FloorUpdate', 'FloorController@Update');
    Route::Delete('FloorDelete/{id}', 'FloorController@Delete');

    Route::get('LocationList', 'LocationController@List');
    Route::get('LocationById/{id}', 'LocationController@ById');
    Route::post('LocationInsert', 'LocationController@Insert');
    Route::put('LocationUpdate', 'LocationController@Update');
    Route::delete('LocationDelete/{id}', 'LocationController@Delete');

    Route::get('ManufacturerList', 'ManufacturerController@List');
    Route::get('ManufacturerById/{id}', 'ManufacturerController@ById');
    Route::post('ManufacturerInsert', 'ManufacturerController@Insert');
    Route::put('ManufacturerUpdate', 'ManufacturerController@Update');
    Route::delete('ManufacturerDelete/{id}', 'ManufacturerController@Delete');

    Route::get('SectionList', 'SectionController@List');
    Route::get('SectionById/{id}', 'SectionController@ById');
    Route::post('SectionInsert', 'SectionController@Insert');
    Route::Put('SectionUpdate', 'SectionController@Update');
    Route::Delete('SectionDelete/{id}', 'SectionController@Delete');

    Route::get('NVRList', 'NvrController@List');
    Route::get('NVRById/{id}', 'NvrController@ById');
    Route::post('NVRInsert', 'NvrController@Insert');
    Route::put('NVRUpdate', 'NvrController@Update');
    Route::delete('NVRDelete/{id}', 'NvrController@Delete');
    Route::put('NVRStatusUpdate', 'NvrController@NVRStatusUpdate');

    Route::get('CameraList', 'CameraController@List');
    Route::get('CameraById/{id}', 'CameraController@ById');
    Route::post('CameraInsert', 'CameraController@Insert');
    Route::put('CameraUpdate', 'CameraController@Update');
    Route::delete('CameraDelete/{id}', 'CameraController@Delete');


    Route::get('/VmsCameraList', 'CameraController@VmsCameraList');
    Route::put('/CameraStatusUpdate', 'CameraController@CameraStatusUpdate');


    // Favourite Camera
    Route::get('FavouriteCameraList', 'FavouriteCameraController@List');
    Route::get('FavouriteCameraById/{id}', 'FavouriteCameraController@ById');
    Route::post('FavouriteCameraInsert', 'FavouriteCameraController@Insert');
    Route::put('FavouriteCameraUpdate', 'FavouriteCameraController@Update');
    Route::delete('FavouriteCameraDelete/{id}', 'FavouriteCameraController@Delete');

// Favourite Camera Details
    Route::get('FavouriteCameraDetailList', 'FavouriteCameraController@DetailList');
    Route::get('FavouriteCameraDetailById/{id}', 'FavouriteCameraController@DetailById');
    Route::post('FavouriteCameraDetailInsert', 'FavouriteCameraController@DetailInsert');
    Route::put('FavouriteCameraDetailUpdate', 'FavouriteCameraController@DetailUpdate');
    Route::delete('FavouriteCameraDetailDelete/{id}', 'FavouriteCameraController@DetailDelete');

// Favourite Camera User Assignment
    Route::get('FavouriteCameraAssignedUserList/{favourite_camera_id}', 'FavouriteCameraController@AssignedUserList');
    Route::post('FavouriteCameraAssignUsers', 'FavouriteCameraController@AssignUsers');
    Route::delete('FavouriteCameraUnassignUser/{id}', 'FavouriteCameraController@UnassignUser');


//    Route::get('PersonList', 'PersonController@List');
//    Route::get('PersonById/{id}', 'PersonController@ById');
//    Route::post('PersonInsert', 'PersonController@Insert');
//    Route::Put('PersonUpdate', 'PersonController@Update');
//    Route::Delete('PersonDelete/{id}', 'PersonController@Delete');
//    Route::post('PersonBulkUpload', 'PersonController@PersonBulkUpload');

//    Route::get('CategoryList', 'CategoryController@List');
//    Route::get('CategoryById/{id}', 'CategoryController@ById');
//    Route::post('CategoryInsert', 'CategoryController@Insert');
//    Route::Put('CategoryUpdate', 'CategoryController@Update');
//    Route::Delete('CategoryDelete/{id}', 'CategoryController@Delete');

    Route::get('SessionList', 'SessionController@List');
    Route::get('SessionById/{id}', 'SessionController@ById');
    Route::post('SessionInsert', 'SessionController@Insert');
    Route::Put('SessionUpdate', 'SessionController@Update');
    Route::Delete('SessionDelete/{id}', 'SessionController@Delete');

//    Route::get('DepartmentList', 'DepartmentController@List');
//    Route::get('DepartmentById/{id}', 'DepartmentController@ById');
//    Route::post('DepartmentInsert', 'DepartmentController@Insert');
//    Route::Put('DepartmentUpdate', 'DepartmentController@Update');
//    Route::Delete('DepartmentDelete/{id}', 'DepartmentController@Delete');
//    Route::get('DepartmentByCategoryId/{category_id}', 'DepartmentController@DepartmentByCategoryId');

//    Route::get('DesignationList', 'DesignationController@List');
//    Route::get('DesignationById/{id}', 'DesignationController@ById');
//    Route::post('DesignationInsert', 'DesignationController@Insert');
//    Route::Put('DesignationUpdate', 'DesignationController@Update');
//    Route::Delete('DesignationDelete/{id}', 'DesignationController@Delete');
//    Route::get('DesignationByDepartmentId/{department_id}', 'DesignationController@DesignationByDepartmentId');

//    Route::post('PersonFaceInsert', 'PersonFaceController@Insert');
//    Route::post('PersonFaceSave', 'PersonFaceController@Save');
//    Route::get('AttendanceList/{start_date}/{end_date}/{student_id}', 'PersonFaceController@AttendanceList');

    Route::post('DashBoardStaffList', 'DashbardController@DashBoardStaffList');
    Route::get('DashBoardStudentDetailList/{person_id}', 'DashbardController@DashBoardStudentDetailList');
    Route::get('Footprint/{person_id}/{date}','DashbardController@Footprint');
    Route::get('DashBoardChartList','DashbardController@DashBoardChartList');
    Route::get('Footprint/{person_id}/{date}', 'DashbardController@Footprint');
    Route::get('CameraPing', 'DashbardController@pingCamera');
    Route::get('DashBoardChartList', 'DashbardController@DashBoardChartList');
    Route::get('LiveAttendanceList', 'DashbardController@LiveAttendanceList');
    Route::get('LiveGroupAttendanceList/{group_id}', 'DashbardController@LiveGroupAttendanceList');
    Route::get('DashBoardStudentViewById/{person_id}', 'DashbardController@DashBoardStudentViewById');
    Route::get('DashBoardNotificationList/{user_id}/{gender}/{department_id}', 'DashbardController@DashBoardNotificationList');
    Route::get('PersonImage/{type}/{filename}', 'DashbardController@PersonImage');

//    Route::post('ReportStaffList', 'ReportController@ReportStaffList');
//    Route::get('PersonFaceList', 'PersonFaceController@PersonFaceList');
//    Route::post('PersonFaceSave', 'PersonFaceController@PersonFaceSave');

//    Route::get('GroupCameraList', 'GroupCameraController@List');
//    Route::get('GroupCameraById/{id}', 'GroupCameraController@ById');
//    Route::get('GroupCameraDetailById/{group_camera_id}', 'GroupCameraController@GroupCameraDetailById');
//    Route::post('GroupCameraInsert', 'GroupCameraController@Insert');
//    Route::Put('GroupCameraUpdate', 'GroupCameraController@Update');
//    Route::Delete('GroupCameraDelete/{id}', 'GroupCameraController@Delete');
//    Route::get('GroupCameraDetailList', 'GroupCameraController@GroupCameraDetailList');

//    Route::get('CameraCategoryList', 'CameraCategoryController@List');
//    Route::get('CameraCategoryById/{id}', 'CameraCategoryController@ById');
//    Route::post('CameraCategoryInsert', 'CameraCategoryController@Insert');
//    Route::Put('CameraCategoryUpdate', 'CameraCategoryController@Update');
//    Route::Delete('CameraCategoryDelete/{id}', 'CameraCategoryController@Delete');

});

Route::middleware([BasicAuth::class])->group(function () {

    Route::post('ImageInsert', 'PersonController@ImageInsert');
    Route::post('animal-detected', 'NotificationController@animalDetected');

});

Route::post('UserLogin', 'UserController@Login');
Route::post('ForgetPassword', 'UserController@ForgetPassword');
Route::post('ResetPassword', 'UserController@ResetPassword');
Route::get('UserRoleList', 'UserRoleController@List');
