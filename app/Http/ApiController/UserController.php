<?php

namespace App\Http\ApiController;

use App\Helper\MailHelper;
use App\Http\Controllers\Controller;
use App\Http\Model\user;
use App\Http\Model\user_camera;
use App\Http\Model\user_login_info;
use App\Http\Model\user_role;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Http\Model\user_module_permission;

/**
 * @OA\Info(
 *     title="API",
 *     version="1.0.0",
 *     description="API documentation for the project."
 * )
 *
 * @OA\Server(
 *     url="http://127.0.0.1:8000/",
 *     description="Main API Server"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT"
 * )
 */
class UserController extends Controller
{
    private $apiToken;

    public function __construct()
    {
        $this->apiToken = uniqid(base64_encode(Str::random(60)));
    }

    public function List()
    {
        $data = user::where('user_role_id', '!=', 'e58907f1-2baa-4ffe-97c0-02d9fd28c7f8')->with(['user_role'])->get();
        return response($data);
    }

    /**
     * @OA\Get(
     *     path="/api/UserList",
     *     summary="Get list of all users except Super Admin",
     *     tags={"User"},
     *     security={{"bearerAuth":{}}},
     *
     *     @OA\Response(response=200, description="List of users"),
     *     @OA\Response(response=404, description="Super Admin role not found")
     * )
     */
    public function WithList()
    {
        // Find the user_role_id where the role name is "Super Admin"
        $superAdminRole = user_role::where('name', 'Super Admin')->first();

        if (! $superAdminRole) {
            return response()->json(['error' => 'Super Admin role not found'], 404);
        }

        // Use the found user_role_id in the query
        $data = User::with(['user_role'])->where('user_role_id', '>', $superAdminRole->id)->get();

        return response()->json($data);
    }

    /**
     * @OA\Get(
     *     path="/api/UserById/{id}",
     *     summary="Get user by ID",
     *     tags={"User"},
     *     security={{"bearerAuth":{}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="User ID",
     *
     *         @OA\Schema(type="string")
     *     ),
     *
     *     @OA\Response(response=200, description="User data"),
     *     @OA\Response(response=404, description="User not found")
     * )
     */
    public function ById($id)
    {
        $data = user::with([
            'user_role',
            'module_permissions'
        ])->find($id);

        if (!$data) {
            return response([
                'Type' => 'E',
                'Message' => 'User not found'
            ], 404);
        }

        $data->module_permissions = $data->module_permissions
            ->pluck('permission_key')
            ->values();

        return response($data);
    }

    /**
     * @OA\Post(
     *     path="/api/UserInsert",
     *     summary="Insert a new user",
     *     tags={"User"},
     *     security={{"bearerAuth":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"user_role_id", "email"},
     *
     *             @OA\Property(property="user_role_id", type="integer"),
     *             @OA\Property(property="email", type="string"),
     *             @OA\Property(property="first_name", type="string"),
     *             @OA\Property(property="last_name", type="string"),
     *         )
     *     ),
     *
     *     @OA\Response(response=200, description="User created successfully"),
     *     @OA\Response(response=400, description="Email already exists")
     * )
     */
    public function Insert(Request $request)
    {
        $request->validate([
            'module_permissions' => 'sometimes|array',
            'module_permissions.*' => 'string|in:master,camera,user,favourites,record_view',
        ]);

        try {

            // Get module permissions separately
            $modulePermissions = $request->input('module_permissions', []);

            // Get user fields
            $data = new user();
            $data = $request->only($data->fillable);

            // IMPORTANT: Do not insert permissions into user table
            unset($data['module_permissions']);

            // Check duplicate email
            if (
                user::where('user_role_id', $data['user_role_id'])
                    ->where('email', $data['email'])
                    ->exists()
            ) {
                return response([
                    'Type' => 'E',
                    'Message' => $data['email'] . ' already exists'
                ]);
            }

            // Keep original password before encryption
            $plainPassword = $data['password'];

            $data['password'] = Crypt::encryptString($plainPassword);
            $data['confirm_password'] = Crypt::encryptString($plainPassword);

            // Send OTP email
            $new_password = rand(100000, 999999);

            $view = view('Otp', [
                'new_password' => $new_password
            ]);

            $view->render();

            $Mail = MailHelper::SendMail(
                $data['email'],
                'Otp password',
                $view
            );

            if ($Mail['Type'] == 'S') {

                $result = DB::transaction(function () use ($data, $modulePermissions) {

                    // Create user
                    $user = user::create($data);

                    // Save selected permissions separately
                    $this->SyncModulePermissions(
                        $user,
                        $modulePermissions
                    );

                    return $user;
                });

                return response([
                    'Type' => 'S',
                    'Message' => 'Created successfully',
                    'Id' => $result->id
                ]);

            } else {

                return response([
                    'Type' => 'E',
                    'Message' => $Mail['Message']
                ]);
            }

        } catch (Exception $e) {

            return response([
                'Type' => 'E',
                'Message' => $e->getMessage()
            ]);
        }
    }
    /**
     * @OA\Put(
     *     path="/api/UserUpdate",
     *     summary="Update user details",
     *     tags={"User"},
     *     security={{"bearerAuth":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"id", "email"},
     *
     *             @OA\Property(property="id", type="integer"),
     *             @OA\Property(property="email", type="string"),
     *             @OA\Property(property="first_name", type="string"),
     *             @OA\Property(property="last_name", type="string"),
     *         )
     *     ),
     *
     *     @OA\Response(response=200, description="User updated successfully"),
     *     @OA\Response(response=400, description="Email already exists")
     * )
     */
    public function Update(Request $request)
    {
        $request->validate([
            'id' => 'required',
            'module_permissions' => 'sometimes|array',
            'module_permissions.*' => 'string|in:master,camera,user,favourites,record_view',
        ]);

        try {

            // Extract permissions separately
            $modulePermissions = $request->input('module_permissions', []);

            // Get user fields
            $data = new user();
            $data = $request->only($data->fillable);

            // IMPORTANT: Do not update permissions in user table
            unset($data['module_permissions']);

            // Check duplicate email
            if (
                user::where('id', '!=', $data['id'])
                    ->where('email', $data['email'])
                    ->exists()
            ) {
                return response([
                    'Type' => 'E',
                    'Message' => $data['email'] . ' already exists'
                ]);
            }

            $result = DB::transaction(function () use ($data, $modulePermissions) {

                // Find existing user
                $user = user::findOrFail($data['id']);

                // Update user details
                $user->update($data);

                // Synchronize module permissions
                $this->SyncModulePermissions(
                    $user,
                    $modulePermissions
                );

                return $user;
            });

            return response([
                'Type' => 'S',
                'Message' => 'Updated successfully',
                'Id' => $result->id
            ]);

        } catch (Exception $e) {

            return response([
                'Type' => 'E',
                'Message' => $e->getMessage()
            ]);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/UserDelete/{id}",
     *     summary="Delete a user",
     *     tags={"User"},
     *     security={{"bearerAuth":{}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="User ID",
     *
     *         @OA\Schema(type="integer")
     *     ),
     *
     *     @OA\Response(response=200, description="User deleted successfully"),
     *     @OA\Response(response=404, description="User not found")
     * )
     */
    public function Delete($id)
    {
        user::findOrFail($id)->delete();

        return response(['Type' => 'S', 'Message' => 'Deleted successfully']);
    }


    /**
     * @OA\Post(
     *     path="/api/UserLogin",
     *     summary="Login user",
     *     tags={"Auth"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email", "password"},
     *             @OA\Property(property="email", type="string", example="admin@gmail.com"),
     *             @OA\Property(property="password", type="string", example="123456"),
     *             @OA\Property(property="device_id", type="string", example="WEB-123456"),
     *             @OA\Property(property="system_name", type="string", example="Windows"),
     *             @OA\Property(property="system_version", type="string", example="Windows 11"),
     *             @OA\Property(property="model_number", type="string", example="Desktop"),
     *             @OA\Property(property="app_version", type="string", example="1.0.0"),
     *             @OA\Property(property="onesignal_subscription_id", type="string", example="")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Login successful"),
     *     @OA\Response(response=401, description="Invalid credentials")
     * )
     */
    public function Login(Request $request)
    {
        try {

            // Get login credentials
            $email = $request->email;
            $password = $request->password;

            // Find existing user with role
            $data = user::with('user_role')
                ->where('email', $email)
                ->first();

            if (!$data) {
                return response([
                    'Type' => 'E',
                    'Message' => 'User name incorrect',
                ], 401);
            }

            // Check account status
            if ($data->status != 1) {
                return response([
                    'Type' => 'E',
                    'Message' => 'Your account deactivated, please contact administrator',
                ], 401);
            }

            // Verify encrypted password
            if (Crypt::decryptString($data->password) != $password) {
                return response([
                    'Type' => 'E',
                    'Message' => 'Password incorrect',
                ], 401);
            }

            // Generate API token
            $apiToken = Str::random(80);

            // Update actual logged-in user's API token
            DB::table('user')
                ->where('id', $data->id)
                ->update([
                    'api_token' => $apiToken,
                ]);

            $data->api_token = $apiToken;

            // Get module permissions
            $modulePermissions = [];

            if (
                $data->user_role &&
                $data->user_role->name !== 'Super Admin'
            ) {
                $modulePermissions = $data->module_permissions()
                    ->orderBy('display_order', 'ASC')
                    ->pluck('permission_key')
                    ->toArray();
            }

            // Save device login information
            if ($request->filled('device_id')) {

                user_login_info::updateOrCreate(
                    [
                        'user_id' => $data->id,
                        'device_id' => $request->device_id,
                    ],
                    [
                        'system_name' => $request->system_name,
                        'system_version' => $request->system_version,
                        'model_number' => $request->model_number,
                        'app_version' => $request->app_version,
                        'onesignal_subscription_id' => $request->onesignal_subscription_id,
                        'ip_address' => $request->ip(),
                        'login_time' => now(),
                        'last_seen' => now(),
                        'created_by_id' => $data->id,
                        'updated_by_id' => $data->id,
                    ]
                );
            }

            // Prepare user response
            $userData = $data->toArray();

            // Add module permissions
            $userData['module_permissions'] = $modulePermissions;

            // Don't expose password information
            unset(
                $userData['password'],
                $userData['confirm_password']
            );

            return response([
                'Type' => 'S',
                'Message' => 'Login successfully',
                'AdditionalData' => [
                    'User' => $userData,
                ],
            ]);

        } catch (Exception $e) {

            return response([
                'Type' => 'E',
                'Message' => $e->getMessage(),
            ], 500);
        }
    }


    /**
     * @OA\Post(
     *     path="/api/ChangePassword",
     *     tags={"User"},
     *     summary="Change user password",
     *     security={{"bearerAuth":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"user_id","old_password","password"},
     *
     *             @OA\Property(property="user_id", type="integer"),
     *             @OA\Property(property="old_password", type="string", format="password"),
     *             @OA\Property(property="password", type="string", format="password")
     *         )
     *     ),
     *
     *     @OA\Response(response=200, description="Password changed successfully")
     * )
     */
    public function ChangePassword(Request $request)
    {
        try {
            $userdata = new user();
            $user = user::find($request['user_id']);
            if (! $user) {
                return response(['Type' => 'E', 'Message' => 'User not found']);
            }
            if (Crypt::decryptString($user['password']) == $request['old_password']) {
                $userdata['password'] = Crypt::encryptString($request['password']);
                $userdata['api_token'] = null;
                $userdata['remember_token'] = null;
                $userdata['reset_password'] = false;
                user::findOrFail($user['id'])->update($userdata->toArray());

                return response(['Type' => 'S', 'Message' => 'User Change Password successfully']);
            } else {
                return response(['Type' => 'E', 'Message' => 'Old password is wrong']);
            }
        } catch (Exception $e) {
            return response(['Type' => 'E', 'Message' => $e->getMessage()]);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/ForgetPassword",
     *     tags={"User"},
     *     summary="Send forgot password email",
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"email"},
     *
     *             @OA\Property(property="email", type="string", format="email")
     *         )
     *     ),
     *
     *     @OA\Response(response=200, description="Password reset email sent")
     * )
     */
    public function ForgetPassword(Request $request)
    {
        try {
            if (user::where('email', $request['email'])->count() > 0) {
                $new_password = rand(100000, 999999);
                $data = user::where('email', $request['email'])->first();
                $domain_name = 'https://tapitbizcard.app/Admin/resetpassword/'.$data['id'];
                $view = view('Forgot', ['new_password' => $new_password, 'domain_name' => $domain_name]);
                $view->render();
                MailHelper::SendMail($request['email'], 'Forgot password', $view);

                user::find($data['id'])->update(['password' => Crypt::encryptString($new_password)]);

                return response(['Type' => 'S', 'Message' => 'Check mail, password reset sucessfully.', 'Id' => $data['id']]);
            } else {
                return response(['Type' => 'E', 'Message' => 'Email is incorrect']);
            }
        } catch (Exception $e) {
            return response(['Type' => 'E', 'Message' => $e->getMessage()]);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/ResetPassword",
     *     tags={"User"},
     *     summary="Reset password using OTP",
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"id","temp_password","password","confirmPassword"},
     *
     *             @OA\Property(property="id", type="integer"),
     *             @OA\Property(property="temp_password", type="string"),
     *             @OA\Property(property="password", type="string", format="password"),
     *             @OA\Property(property="confirmPassword", type="string", format="password")
     *         )
     *     ),
     *
     *     @OA\Response(response=200, description="Password reset successfully")
     * )
     */
    public function ResetPassword(Request $request)
    {
        try {
            $user = user::find($request['id']);
            if (Crypt::decryptString($user['password']) == $request['temp_password']) {
                $user['password'] = Crypt::encryptString($request['password']);
                $user['confirm_password'] = Crypt::encryptString($request['confirmPassword']);
                unset($request['confirmPassword']);
                unset($request['temp_password']);
                user::findOrFail($request['id'])->update($user->toArray());

                return response(['Type' => 'S', 'Message' => 'Password Reset successfully']);
            } else {
                return response(['Type' => 'E', 'Message' => 'OTP is wrong']);
            }
        } catch (Exception $e) {
            return response(['Type' => 'E', 'Message' => $e->getMessage()]);
        }
    }

    public function Decrypt($data)
    {
        return Crypt::decryptString($data);
    }

    /**
     * @OA\Post(
     *     path="/api/UserLogout",
     *     tags={"User"},
     *     summary="Logout user",
     *     security={{"bearerAuth":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"user_id","device_id"},
     *
     *             @OA\Property(property="user_id", type="string", example="b5cec1c6-8783-4e60-b88b-d49d8ae658a7"),
     *             @OA\Property(property="device_id", type="string", example="ANDROID123456")
     *         )
     *     ),
     *
     *     @OA\Response(response=200, description="Logout Successfully")
     * )
     */
    public function UserLogout(Request $request)
    {
        try {

            $request->validate([
                'user_id' => 'required',
                'device_id' => 'required',
            ]);

            // Clear API Token
            DB::table('user')
                ->where('id', $request->user_id)
                ->update([
                    'api_token' => '',
                ]);

            // Remove logged-in device
            user_login_info::where('user_id', $request->user_id)
                ->where('device_id', $request->device_id)
                ->delete();

            return response()->json([
                'Type' => 'S',
                'Message' => 'Logout Successfully',
            ]);

        } catch (\Exception $e) {

            return response()->json([
                'Type' => 'E',
                'Message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/NewUserInsert",
     *     tags={"User"},
     *     summary="Insert a new user with default password",
     *     security={{"bearerAuth":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"email","user_role_id"},
     *
     *             @OA\Property(property="email", type="string", format="email"),
     *             @OA\Property(property="user_role_id", type="integer")
     *         )
     *     ),
     *
     *     @OA\Response(response=200, description="User created successfully")
     * )
     */
    public function NewUserInsert(Request $request)
    {
        try {
            $validated = $request->validate([
                'first_name' => 'required',
                'last_name' => 'required',
                'email' => 'required|email',
                'user_role_id' => 'required',
                'notification' => 'nullable',
                'module_permissions' => 'nullable|array',
                'module_permissions.*' => 'in:master,camera,user,favourites,record_view',
            ]);

            return DB::transaction(function () use ($validated) {

                $exists = user::where('email', $validated['email'])->exists();

                if ($exists) {
                    return response([
                        'Type' => 'E',
                        'Message' => $validated['email'] . ' already exists'
                    ]);
                }

                $defaultPassword = 'Login@123';

                // Remove permissions before inserting into user table
                $modulePermissions = $validated['module_permissions'] ?? [];

                unset($validated['module_permissions']);

                $validated['password'] = Crypt::encryptString($defaultPassword);
                $validated['confirm_password'] = Crypt::encryptString($defaultPassword);

                $result = user::create($validated);

                // Insert permissions into separate table
                $this->SyncModulePermissions($result, $modulePermissions);

                return response([
                    'Type' => 'S',
                    'Message' => 'User created successfully',
                    'Id' => $result->id,
                ]);
            });

        } catch (Exception $e) {
            return response([
                'Type' => 'E',
                'Message' => $e->getMessage()
            ], 500);
        }
    }
    /**
     * @OA\Post(
     *     path="/api/DecryptPassword",
     *     tags={"User"},
     *     summary="Decrypt password",
     *     security={{"bearerAuth":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"encrypted"},
     *
     *             @OA\Property(property="encrypted", type="string")
     *         )
     *     ),
     *
     *     @OA\Response(response=200, description="Decrypted password")
     * )
     */
    public function DecryptPassord(Request $request)
    {
        try {
            return Crypt::decryptString($request);
        } catch (Exception $e) {
            return response(['Type' => 'E', 'Message' => $e->getMessage()]);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/RefreshOneSignalUpdate",
     *     summary="Update user details",
     *     tags={"User"},
     *     security={{"bearerAuth":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"user_id", "device_id", "onesignal_subscription_id"},
     *             @OA\Property(property="user_id", type="string",format="string", example=""),
     *             @OA\Property(property="device_id", type="string",format="string", example=""),
     *             @OA\Property(property="onesignal_subscription_id", type="string",format="string", example=""),
     *         )
     *     ),
     *
     *     @OA\Response(response=200, description="User updated successfully"),
     *     @OA\Response(response=400, description="Email already exists")
     * )
     */
    public function RefreshOneSignalUpdate(Request $request)
    {
        try {
            $data = new user_login_info();
            $data = $request->only($data->fillable);
            $user = user_login_info::where('user_id', $data['user_id'])->where('device_id', $data['device_id'])->first();
            if (! $user) {
                return response(['Type' => 'E', 'Message' => 'User or device not found']);
            }
            else{
                $user['onesignal_subscription_id'] = $data['onesignal_subscription_id'];
                user_login_info::findOrFail($user['id'])->update($user->toArray());
                return response(['Type' => 'S', 'Message' => 'Updated successfully']);
            }
        } catch (Exception $e) {
            return response(['Type' => 'E', 'Message' => $e->getMessage()]);
        }
    }

    private function GetAvailableModulePermissions()
    {
        return [
            'master' => 1,
            'camera' => 2,
            'user' => 3,
            'favourites' => 4,
            'record_view' => 5,
        ];
    }

    private function SyncModulePermissions($user, array $permissions = [])
    {
        $user->load('user_role');

        // Super Admin automatically gets all permissions
        if (
            $user->user_role &&
            $user->user_role->name === 'Super Admin'
        ) {
            user_module_permission::where('user_id', $user->id)->delete();

            return;
        }

        $availablePermissions = $this->GetAvailableModulePermissions();

        $permissions = array_values(array_unique($permissions));

        $permissions = array_intersect(
            $permissions,
            array_keys($availablePermissions)
        );

        // Delete previous permissions
        user_module_permission::where('user_id', $user->id)->delete();

        // Insert new permissions
        foreach ($permissions as $permission) {

            user_module_permission::create([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'permission_key' => $permission,
                'display_order' => $availablePermissions[$permission],
                'created_at' => now(),
            ]);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/UserCameraPermissionList/{user_id}",
     *     operationId="UserCameraPermissionList",
     *     tags={"User"},
     *     summary="Get camera hierarchy and assigned camera permissions",
     *     security={{"bearerAuth":{}}},
     *
     *     @OA\Parameter(
     *         name="user_id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Camera permission hierarchy"
     *     )
     * )
     */
    public function UserCameraPermissionList($user_id)
    {
        try {

            $user = user::with('user_role')->find($user_id);

            if (!$user) {
                return response()->json([
                    'status' => false,
                    'message' => 'User not found'
                ], 404);
            }

            $cameraRows = DB::table('branch as b')
                ->leftJoin('block as bl', 'bl.branch_id', '=', 'b.id')
                ->leftJoin('floor as f', 'f.block_id', '=', 'bl.id')
                ->leftJoin('location as l', 'l.floor_id', '=', 'f.id')
                ->leftJoin('nvr as n', 'n.location_id', '=', 'l.id')
                ->leftJoin('camera as c', 'c.nvr_id', '=', 'n.id')
                ->select(
                    'b.id as branch_id',
                    'b.name as branch_name',

                    'bl.id as block_id',
                    'bl.name as block_name',

                    'f.id as floor_id',
                    'f.name as floor_name',

                    'l.id as location_id',
                    'l.name as location_name',

                    'n.id as nvr_id',
                    'n.asset_number as nvr_name',

                    'c.id as camera_id',
                    'c.name as camera_name'
                )
                ->orderBy('b.display_order')
                ->orderBy('bl.display_order')
                ->orderBy('f.display_order')
                ->orderBy('l.display_order')
                ->orderBy('n.asset_number')
                ->orderBy('c.name')
                ->get();

            $branches = [];

            foreach ($cameraRows as $row) {

                $branchId = $row->branch_id;

                if (!isset($branches[$branchId])) {
                    $branches[$branchId] = [
                        'id' => $branchId,
                        'name' => $row->branch_name,
                        'blocks' => []
                    ];
                }

                if (!$row->block_id) {
                    continue;
                }

                if (!isset($branches[$branchId]['blocks'][$row->block_id])) {
                    $branches[$branchId]['blocks'][$row->block_id] = [
                        'id' => $row->block_id,
                        'name' => $row->block_name,
                        'floors' => []
                    ];
                }

                if (!$row->floor_id) {
                    continue;
                }

                if (!isset($branches[$branchId]['blocks'][$row->block_id]['floors'][$row->floor_id])) {
                    $branches[$branchId]['blocks'][$row->block_id]['floors'][$row->floor_id] = [
                        'id' => $row->floor_id,
                        'name' => $row->floor_name,
                        'locations' => []
                    ];
                }

                if (!$row->location_id) {
                    continue;
                }

                if (!isset($branches[$branchId]['blocks'][$row->block_id]['floors'][$row->floor_id]['locations'][$row->location_id])) {
                    $branches[$branchId]['blocks'][$row->block_id]['floors'][$row->floor_id]['locations'][$row->location_id] = [
                        'id' => $row->location_id,
                        'name' => $row->location_name,
                        'nvrs' => []
                    ];
                }

                if (!$row->nvr_id) {
                    continue;
                }

                $locationPath = &$branches[$branchId]['blocks'][$row->block_id]['floors'][$row->floor_id]['locations'][$row->location_id];

                if (!isset($locationPath['nvrs'][$row->nvr_id])) {
                    $locationPath['nvrs'][$row->nvr_id] = [
                        'id' => $row->nvr_id,
                        'name' => $row->nvr_name,
                        'cameras' => []
                    ];
                }

                if ($row->camera_id) {
                    $locationPath['nvrs'][$row->nvr_id]['cameras'][$row->camera_id] = [
                        'id' => $row->camera_id,
                        'name' => $row->camera_name
                    ];
                }

                unset($locationPath);
            }

            // Get camera assignments for the selected user.
            $assignedCameras = user_camera::where('user_id', $user_id)
                ->pluck('camera_id')
                ->toArray();

            // Convert nested associative arrays into indexed arrays.
            $branches = array_values(array_map(function ($branch) {

                $branch['blocks'] = array_values(array_map(function ($block) {

                    $block['floors'] = array_values(array_map(function ($floor) {

                        $floor['locations'] = array_values(array_map(function ($location) {

                            $location['nvrs'] = array_values(array_map(function ($nvr) {
                                $nvr['cameras'] = array_values($nvr['cameras']);
                                return $nvr;
                            }, $location['nvrs']));

                            return $location;

                        }, $floor['locations']));

                        return $floor;

                    }, $block['floors']));

                    return $block;

                }, $branch['blocks']));

                return $branch;

            }, $branches));

            return response()->json([
                'status' => true,
                'message' => 'Camera hierarchy retrieved successfully',
                'data' => [
                    'branches' => $branches,
                    'assigned_camera_ids' => $assignedCameras
                ]
            ]);

        } catch (\Exception $e) {

            \Log::error('UserCameraPermissionList Error', [
                'user_id' => $user_id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/UserCameraPermissionSave",
     *     operationId="UserCameraPermissionSave",
     *     tags={"User"},
     *     summary="Save user camera permissions",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"user_id", "camera_ids"},
     *             @OA\Property(
     *                 property="user_id",
     *                 type="string",
     *                 format="uuid"
     *             ),
     *             @OA\Property(
     *                 property="camera_ids",
     *                 type="array",
     *                 @OA\Items(type="string", format="uuid")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Camera permissions saved successfully"
     *     )
     * )
     */
    public function UserCameraPermissionSave(Request $request)
    {
        try {

            $request->validate([
                'user_id' => 'required|uuid|exists:user,id',
                'camera_ids' => 'present|array',
                'camera_ids.*' => 'required|uuid|distinct|exists:camera,id',
            ]);

            DB::beginTransaction();

            $targetUser = user::with('user_role')->findOrFail($request->user_id);

            // Super Admin automatically has access to all cameras.
            // No individual camera assignments are required.
            if ($targetUser->user_role && $targetUser->user_role->name === 'Super Admin') {

                user_camera::where('user_id', $targetUser->id)->delete();

                DB::commit();

                return response()->json([
                    'status' => true,
                    'message' => 'Super Admin automatically has access to all cameras.'
                ]);
            }

            // Remove existing camera assignments.
            user_camera::where('user_id', $targetUser->id)->delete();

            // Insert newly selected cameras.
            foreach (array_unique($request->camera_ids) as $cameraId) {

                user_camera::create([
                    'id' => (string) \Illuminate\Support\Str::uuid(),
                    'user_id' => $targetUser->id,
                    'camera_id' => $cameraId,
                    'created_by_id' => auth()->id(),
                    'created_on' => now(),
                ]);
            }

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Camera permissions saved successfully.'
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {

            throw $e;

        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
