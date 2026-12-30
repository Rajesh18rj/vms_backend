<?php

namespace App\Http\ApiController;

use App\Http\Controllers\Controller;
use App\Http\Model\favourite_camera;
use App\Http\Model\favourite_camera_detail;
use App\Http\Model\favourite_camera_user;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class FavouriteCameraController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Common Helper Methods
    |--------------------------------------------------------------------------
    */

    private function IsAdmin()
    {
        $user = Auth::guard('api')->user();

        $roleId = $user->user_role_id ?? null;

        $roleName = null;

        if ($roleId) {
            $roleName = DB::table('user_role')
                ->where('id', $roleId)
                ->value('name');
        }

        \Log::info('Favourite Camera Permission Debug', [
            'auth_id' => Auth::id(),
            'user_found' => $user ? true : false,
            'user_role_id' => $roleId,
            'role_name' => $roleName,
        ]);

        return in_array(
            strtolower(trim($roleName ?? '')),
            ['admin', 'super admin']
        );
    }

    private function IsSuperAdmin()
    {
        $user = Auth::user();

        if (!$user) {
            return false;
        }

        $roleName = DB::table('user_role')
            ->where('id', $user->user_role_id)
            ->value('name');

        return strtolower(trim($roleName ?? '')) === 'super admin';
    }

    private function CanViewGroup($favouriteCameraId)
    {
        if ($this->IsAdmin()) {
            return true;
        }

        return favourite_camera_user::where(
            'favourite_camera_id',
            $favouriteCameraId
        )
            ->where('user_id', Auth::id())
            ->where('status', 1)
            ->exists();
    }

    private function ErrorResponse($message)
    {
        return response([
            "Type" => "E",
            "Message" => $message
        ]);
    }

    private function SuccessResponse($message, $id = null)
    {
        $data = [
            "Type" => "S",
            "Message" => $message
        ];

        if ($id !== null) {
            $data["Id"] = $id;
        }

        return response($data);
    }


    /*
    |--------------------------------------------------------------------------
    | Favourite Camera Group APIs
    |--------------------------------------------------------------------------
    */

    /**
     * @OA\Get(
     *     path="/api/FavouriteCameraList",
     *     operationId="FavouriteCameraList",
     *     tags={"Favourite Camera"},
     *     summary="Get favourite camera groups",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Favourite camera group list"
     *     )
     * )
     */
    public function List()
    {
        try {

            $userId = Auth::id();

            $query = favourite_camera::where('status', 1);

            // Admin and Super Admin can view all groups.
            // Normal users can view only assigned groups.
            if (!$this->IsAdmin()) {
                $query->whereHas('favourite_camera_users', function ($q) use ($userId) {
                    $q->where('user_id', $userId)
                        ->where('status', 1);
                });
            }

            $result = $query
                ->withCount([
                    'favourite_camera_details as camera_count' => function ($q) {
                        $q->where('status', 1);
                    },
                    'favourite_camera_users as user_count' => function ($q) {
                        $q->where('status', 1);
                    }
                ])
                ->orderBy('created_on', 'desc')
                ->get();

            return response($result);

        } catch (Exception $e) {

            return $this->ErrorResponse($e->getMessage());
        }
    }


    /**
     * @OA\Get(
     *     path="/api/FavouriteCameraById/{id}",
     *     operationId="FavouriteCameraById",
     *     tags={"Favourite Camera"},
     *     summary="Get favourite camera group by ID",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Favourite camera group details"
     *     )
     * )
     */
    public function ById($id)
    {
        try {

            $result = favourite_camera::where('id', $id)
                ->where('status', 1)
                ->withCount([
                    'favourite_camera_details as camera_count' => function ($q) {
                        $q->where('status', 1);
                    },
                    'favourite_camera_users as user_count' => function ($q) {
                        $q->where('status', 1);
                    }
                ])
                ->firstOrFail();

            if (!$this->CanViewGroup($id)) {
                return $this->ErrorResponse(
                    "You do not have permission to view this favourite camera group."
                );
            }

            return response($result);

        } catch (Exception $e) {

            return $this->ErrorResponse($e->getMessage());
        }
    }


    /**
     * @OA\Post(
     *     path="/api/FavouriteCameraInsert",
     *     operationId="FavouriteCameraInsert",
     *     tags={"Favourite Camera"},
     *     summary="Create favourite camera group",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(property="name", type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Favourite camera group created"
     *     )
     * )
     */
    public function Insert(Request $request)
    {
        try {

            \Log::info('FavouriteCameraInsert Request Debug', [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'bearer_token_present' => !empty($request->bearerToken()),
                'request_user_id' => $request->user()?->id,
                'auth_id' => Auth::id(),
                'auth_user' => Auth::user() ? true : false,
            ]);

            if (!$this->IsAdmin()) {
                return $this->ErrorResponse(
                    "You do not have permission to create favourite camera groups."
                );
            }

            $data = $request->only([
                'name'
            ]);

            if (empty(trim($data['name'] ?? ''))) {
                return $this->ErrorResponse("Group name is required.");
            }

            $data['name'] = trim($data['name']);

            $exists = favourite_camera::whereRaw(
                'LOWER(name) = ?',
                [strtolower($data['name'])]
            )
                ->where('status', 1)
                ->exists();

            if ($exists) {
                return $this->ErrorResponse(
                    "Favourite camera group name already exists."
                );
            }

            $data['created_by_id'] = Auth::id();
            $data['created_on'] = now();
            $data['status'] = 1;

            $result = favourite_camera::create($data);

            return $this->SuccessResponse(
                "Favourite camera group created successfully.",
                $result->id
            );

        } catch (Exception $e) {

            return $this->ErrorResponse($e->getMessage());
        }
    }


    /**
     * @OA\Put(
     *     path="/api/FavouriteCameraUpdate",
     *     operationId="FavouriteCameraUpdate",
     *     tags={"Favourite Camera"},
     *     summary="Update favourite camera group",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id","name"},
     *             @OA\Property(property="id", type="string"),
     *             @OA\Property(property="name", type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Favourite camera group updated"
     *     )
     * )
     */
    public function Update(Request $request)
    {
        try {

            if (!$this->IsAdmin()) {
                return $this->ErrorResponse(
                    "You do not have permission to update favourite camera groups."
                );
            }

            $data = $request->only([
                'id',
                'name'
            ]);

            if (empty($data['id'])) {
                return $this->ErrorResponse("Group ID is required.");
            }

            if (empty(trim($data['name'] ?? ''))) {
                return $this->ErrorResponse("Group name is required.");
            }

            $data['name'] = trim($data['name']);

            $group = favourite_camera::where('id', $data['id'])
                ->where('status', 1)
                ->firstOrFail();

            $exists = favourite_camera::whereRaw(
                'LOWER(name) = ?',
                [strtolower($data['name'])]
            )
                ->where('id', '!=', $data['id'])
                ->where('status', 1)
                ->exists();

            if ($exists) {
                return $this->ErrorResponse(
                    "Favourite camera group name already exists."
                );
            }

            $group->name = $data['name'];
            $group->updated_by_id = Auth::id();
            $group->updated_on = now();
            $group->save();

            return $this->SuccessResponse(
                "Favourite camera group updated successfully.",
                $group->id
            );

        } catch (Exception $e) {

            return $this->ErrorResponse($e->getMessage());
        }
    }


    /**
     * @OA\Delete(
     *     path="/api/FavouriteCameraDelete/{id}",
     *     operationId="FavouriteCameraDelete",
     *     tags={"Favourite Camera"},
     *     summary="Delete favourite camera group",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Favourite camera group deleted"
     *     )
     * )
     */
    public function Delete($id)
    {
        try {

            if (!$this->IsAdmin()) {
                return $this->ErrorResponse(
                    "You do not have permission to delete favourite camera groups."
                );
            }

            DB::transaction(function () use ($id) {

                $group = favourite_camera::where('id', $id)
                    ->firstOrFail();

                favourite_camera_detail::where(
                    'favourite_camera_id',
                    $id
                )->delete();

                favourite_camera_user::where(
                    'favourite_camera_id',
                    $id
                )->delete();

                $group->delete();
            });

            return $this->SuccessResponse(
                "Favourite camera group deleted successfully."
            );

        } catch (Exception $e) {

            return $this->ErrorResponse($e->getMessage());
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Favourite Camera Detail APIs
    |--------------------------------------------------------------------------
    */

    /**
     * @OA\Get(
     *     path="/api/FavouriteCameraDetailList",
     *     operationId="FavouriteCameraDetailList",
     *     tags={"Favourite Camera"},
     *     summary="Get cameras inside a favourite camera group",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="favourite_camera_id",
     *         in="query",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Favourite camera detail list"
     *     )
     * )
     */
    public function DetailList(Request $request)
    {
        try {

            $favourite_camera_id = $request->query('favourite_camera_id');

            if (empty($favourite_camera_id)) {
                return $this->ErrorResponse("Group ID is required.");
            }

            $group = favourite_camera::where('id', $favourite_camera_id)
                ->where('status', 1)
                ->firstOrFail();

            if (!$this->CanViewGroup($favourite_camera_id)) {
                return $this->ErrorResponse(
                    "You do not have permission to view this group."
                );
            }

            $result = DB::table('favourite_camera_detail as fcd')
                ->join('camera as c', 'c.id', '=', 'fcd.camera_id')
                ->where('fcd.favourite_camera_id', $favourite_camera_id)
                ->where('fcd.status', 1)
                ->where('c.status', 1)
                ->select(
                    'fcd.id',
                    'fcd.favourite_camera_id',
                    'fcd.camera_id',
                    'c.name as camera_name',
                    'c.ip_address',
                    'c.camera_type',
                    'c.nvr_id',
                    'c.location_id'
                )
                ->orderBy('c.name')
                ->get();

            return response($result);

        } catch (Exception $e) {

            return $this->ErrorResponse($e->getMessage());
        }
    }


    /**
     * @OA\Get(
     *     path="/api/FavouriteCameraDetailById/{id}",
     *     operationId="FavouriteCameraDetailById",
     *     tags={"Favourite Camera"},
     *     summary="Get favourite camera detail by ID",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Favourite camera detail"
     *     )
     * )
     */
    public function DetailById($id)
    {
        try {

            $result = favourite_camera_detail::where('id', $id)
                ->where('status', 1)
                ->firstOrFail();

            if (!$this->CanViewGroup($result->favourite_camera_id)) {
                return $this->ErrorResponse(
                    "You do not have permission to view this camera."
                );
            }

            $camera = DB::table('camera')
                ->where('id', $result->camera_id)
                ->where('status', 1)
                ->first();

            return response([
                "detail" => $result,
                "camera" => $camera
            ]);

        } catch (Exception $e) {

            return $this->ErrorResponse($e->getMessage());
        }
    }


    /**
     * @OA\Post(
     *     path="/api/FavouriteCameraDetailInsert",
     *     operationId="FavouriteCameraDetailInsert",
     *     tags={"Favourite Camera"},
     *     summary="Add cameras to a favourite camera group",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"favourite_camera_id","camera_ids"},
     *             @OA\Property(property="favourite_camera_id", type="string"),
     *             @OA\Property(
     *                 property="camera_ids",
     *                 type="array",
     *                 @OA\Items(type="string")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Cameras added to group"
     *     )
     * )
     */
    public function DetailInsert(Request $request)
    {
        try {

            if (!$this->IsAdmin()) {
                return $this->ErrorResponse(
                    "You do not have permission to manage group cameras."
                );
            }

            $data = $request->only([
                'favourite_camera_id',
                'camera_ids'
            ]);

            if (empty($data['favourite_camera_id'])) {
                return $this->ErrorResponse("Group ID is required.");
            }

            // An empty array is valid and clears all cameras from the group.
            if (!isset($data['camera_ids']) || !is_array($data['camera_ids'])) {
                return $this->ErrorResponse("Camera IDs must be provided as an array.");
            }

            $group = favourite_camera::where('id', $data['favourite_camera_id'])
                ->where('status', 1)
                ->firstOrFail();

            $cameraIds = array_values(array_unique($data['camera_ids']));

            if (count($cameraIds) > 0) {
                $validCameraCount = DB::table('camera')
                    ->whereIn('id', $cameraIds)
                    ->where('status', 1)
                    ->count();

                if ($validCameraCount !== count($cameraIds)) {
                    return $this->ErrorResponse(
                        "One or more selected cameras are invalid or inactive."
                    );
                }
            }

            DB::transaction(function () use ($group, $cameraIds) {

                // Remove cameras that the Admin has unchecked.
                $removeQuery = favourite_camera_detail::where(
                    'favourite_camera_id',
                    $group->id
                );

                if (count($cameraIds) > 0) {
                    $removeQuery->whereNotIn('camera_id', $cameraIds);
                }

                $removeQuery->delete();

                // Insert newly selected cameras; preserve existing selected rows.
                foreach ($cameraIds as $cameraId) {

                    $exists = favourite_camera_detail::where(
                        'favourite_camera_id',
                        $group->id
                    )
                        ->where('camera_id', $cameraId)
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    favourite_camera_detail::create([
                        'id' => (string) Str::uuid(),
                        'favourite_camera_id' => $group->id,
                        'camera_id' => $cameraId,
                        'status' => 1,
                        'created_by_id' => Auth::id(),
                        'created_on' => now()
                    ]);
                }
            });

            return $this->SuccessResponse(
                "Favourite group cameras updated successfully.",
                $group->id
            );

        } catch (Exception $e) {

            return $this->ErrorResponse($e->getMessage());
        }
    }


    /**
     * @OA\Put(
     *     path="/api/FavouriteCameraDetailUpdate",
     *     operationId="FavouriteCameraDetailUpdate",
     *     tags={"Favourite Camera"},
     *     summary="Update camera inside favourite group",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id","camera_id"},
     *             @OA\Property(property="id", type="string"),
     *             @OA\Property(property="camera_id", type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Favourite camera detail updated"
     *     )
     * )
     */
    public function DetailUpdate(Request $request)
    {
        try {

            if (!$this->IsAdmin()) {
                return $this->ErrorResponse(
                    "You do not have permission to manage group cameras."
                );
            }

            $data = $request->only([
                'id',
                'camera_id'
            ]);

            if (empty($data['id']) || empty($data['camera_id'])) {
                return $this->ErrorResponse(
                    "Detail ID and Camera ID are required."
                );
            }

            $detail = favourite_camera_detail::where(
                'id',
                $data['id']
            )
                ->where('status', 1)
                ->firstOrFail();

            $cameraExists = DB::table('camera')
                ->where('id', $data['camera_id'])
                ->where('status', 1)
                ->exists();

            if (!$cameraExists) {
                return $this->ErrorResponse(
                    "Selected camera does not exist or is inactive."
                );
            }

            $duplicate = favourite_camera_detail::where(
                'favourite_camera_id',
                $detail->favourite_camera_id
            )
                ->where('camera_id', $data['camera_id'])
                ->where('id', '!=', $detail->id)
                ->where('status', 1)
                ->exists();

            if ($duplicate) {
                return $this->ErrorResponse(
                    "This camera already exists in the favourite group."
                );
            }

            $detail->camera_id = $data['camera_id'];
            $detail->updated_by_id = Auth::id();
            $detail->updated_on = now();
            $detail->save();

            return $this->SuccessResponse(
                "Favourite group camera updated successfully.",
                $detail->id
            );

        } catch (Exception $e) {

            return $this->ErrorResponse($e->getMessage());
        }
    }


    /**
     * @OA\Delete(
     *     path="/api/FavouriteCameraDetailDelete/{id}",
     *     operationId="FavouriteCameraDetailDelete",
     *     tags={"Favourite Camera"},
     *     summary="Remove camera from favourite group",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Camera removed from group"
     *     )
     * )
     */
    public function DetailDelete($id)
    {
        try {

            if (!$this->IsAdmin()) {
                return $this->ErrorResponse(
                    "You do not have permission to manage group cameras."
                );
            }

            $detail = favourite_camera_detail::where('id', $id)
                ->firstOrFail();

            $detail->delete();

            return $this->SuccessResponse(
                "Camera removed from favourite group successfully."
            );

        } catch (Exception $e) {

            return $this->ErrorResponse($e->getMessage());
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Favourite Camera User Assignment APIs
    |--------------------------------------------------------------------------
    */

    /**
     * @OA\Get(
     *     path="/api/FavouriteCameraAssignedUserList/{favourite_camera_id}",
     *     operationId="FavouriteCameraAssignedUserList",
     *     tags={"Favourite Camera"},
     *     summary="Get users assigned to a favourite camera group",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="favourite_camera_id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Assigned user list"
     *     )
     * )
     */
    public function AssignedUserList($favourite_camera_id)
    {
        try {

            $authUser = Auth::guard('api')->user();

            \Log::info('AssignedUserList API Debug', [
                'group_id' => $favourite_camera_id,
                'auth_id' => Auth::guard('api')->id(),
                'auth_user' => $authUser ? true : false,
                'request_user_id' => request()->user()?->id,
                'bearer_token_present' => request()->bearerToken() ? true : false,
            ]);

            if (!$this->IsAdmin()) {
                return $this->ErrorResponse(
                    "You do not have permission to view group assignments."
                );
            }

            // Verify that the favourite camera group exists.
            $group = favourite_camera::where(
                'id',
                $favourite_camera_id
            )->firstOrFail();

            // Retrieve assigned users directly from the assignment table.
            $result = DB::table('favourite_camera_user')
                ->where('favourite_camera_id', $favourite_camera_id)
                ->where('status', 1)
                ->select(
                    'id',
                    'favourite_camera_id',
                    'user_id',
                    'assigned_by_id'
                )
                ->get();

            \Log::info('AssignedUserList Result Debug', [
                'group_id' => $group->id,
                'assigned_user_count' => $result->count(),
                'assigned_user_ids' => $result->pluck('user_id')->toArray(),
            ]);

            return response($result);

        } catch (Exception $e) {

            \Log::error('AssignedUserList API Error', [
                'group_id' => $favourite_camera_id,
                'error' => $e->getMessage(),
            ]);

            return $this->ErrorResponse($e->getMessage());
        }
    }


    /**
     * @OA\Post(
     *     path="/api/FavouriteCameraAssignUsers",
     *     operationId="FavouriteCameraAssignUsers",
     *     tags={"Favourite Camera"},
     *     summary="Assign users to a favourite camera group",
     *     description="Synchronizes the users assigned to a group. Users not included in user_ids will be unassigned.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"favourite_camera_id","user_ids"},
     *             @OA\Property(property="favourite_camera_id", type="string"),
     *             @OA\Property(
     *                 property="user_ids",
     *                 type="array",
     *                 @OA\Items(type="string")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Users assigned successfully"
     *     )
     * )
     */
    public function AssignUsers(Request $request)
    {
        try {

            if (!$this->IsAdmin()) {
                return $this->ErrorResponse(
                    "You do not have permission to assign users."
                );
            }

            $assignedById = Auth::guard('api')->id();

            if (empty($assignedById)) {
                return $this->ErrorResponse(
                    "Authenticated user not found."
                );
            }

            $data = $request->only([
                'favourite_camera_id',
                'user_ids'
            ]);

            if (empty($data['favourite_camera_id'])) {
                return $this->ErrorResponse("Group ID is required.");
            }

            if (
                !isset($data['user_ids']) ||
                !is_array($data['user_ids'])
            ) {
                return $this->ErrorResponse(
                    "User IDs must be provided as an array."
                );
            }

            $group = favourite_camera::where(
                'id',
                $data['favourite_camera_id']
            )
                ->where('status', 1)
                ->firstOrFail();

            $userIds = array_values(array_unique($data['user_ids']));

            if (count($userIds) > 0) {

                $validUserCount = DB::table('user')
                    ->whereIn('id', $userIds)
                    ->count();

                if ($validUserCount !== count($userIds)) {
                    return $this->ErrorResponse(
                        "One or more selected users do not exist."
                    );
                }
            }

            DB::transaction(function () use (
                $group,
                $userIds,
                $assignedById
            ) {

                // Remove assignments that are no longer selected.
                favourite_camera_user::where(
                    'favourite_camera_id',
                    $group->id
                )
                    ->whereNotIn('user_id', $userIds)
                    ->delete();

                foreach ($userIds as $userId) {

                    $assignment = favourite_camera_user::where(
                        'favourite_camera_id',
                        $group->id
                    )
                        ->where('user_id', $userId)
                        ->first();

                    if ($assignment) {

                        $assignment->status = 1;
                        $assignment->assigned_by_id = $assignedById;
                        $assignment->updated_by_id = $assignedById;
                        $assignment->updated_on = now();
                        $assignment->save();

                    } else {

                        favourite_camera_user::create([
                            'id' => (string) Str::uuid(),
                            'favourite_camera_id' => $group->id,
                            'user_id' => $userId,
                            'assigned_by_id' => $assignedById,
                            'status' => 1,
                            'created_by_id' => $assignedById,
                            'created_on' => now()
                        ]);
                    }
                }
            });

            return $this->SuccessResponse(
                "Users assigned to favourite camera group successfully.",
                $group->id
            );

        } catch (Exception $e) {

            return $this->ErrorResponse($e->getMessage());
        }
    }


    /**
     * @OA\Delete(
     *     path="/api/FavouriteCameraUnassignUser/{id}",
     *     operationId="FavouriteCameraUnassignUser",
     *     tags={"Favourite Camera"},
     *     summary="Remove user assignment from favourite camera group",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User unassigned successfully"
     *     )
     * )
     */
    public function UnassignUser($id)
    {
        try {

            if (!$this->IsAdmin()) {
                return $this->ErrorResponse(
                    "You do not have permission to remove user assignments."
                );
            }

            $assignment = favourite_camera_user::where('id', $id)
                ->firstOrFail();

            $assignment->delete();

            return $this->SuccessResponse(
                "User removed from favourite camera group successfully."
            );

        } catch (Exception $e) {

            return $this->ErrorResponse($e->getMessage());
        }
    }
}
