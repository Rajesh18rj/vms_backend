<?php

namespace App\Http\ApiController;

use App\Http\Controllers\Controller;
use App\Http\Model\nvr;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class NvrController extends Controller
{
    public function __construct()
    {
    }

    /**
     * @OA\Get(
     *     path="/api/NVRList",
     *     summary="Get list of all NVRs",
     *     tags={"NVR"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="List of NVRs"),
     *     @OA\Response(response=500, description="Internal server error")
     * )
     */
    public function List()
    {
        try {
            $data = nvr::orderBy('display_order')->get();
            return response($data);
        } catch (Exception $e) {
            return response(["Type" => "E", "Message" => $e->getMessage()]);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/NVRById/{id}",
     *     summary="Get NVR by ID",
     *     tags={"NVR"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="NVR ID",
     *         @OA\Schema(type="string", example="")
     *     ),
     *     @OA\Response(response=200, description="NVR data"),
     *     @OA\Response(response=404, description="Data not found"),
     *     @OA\Response(response=500, description="Internal server error")
     * )
     */
    public function ById($id)
    {
        try {
            $data = nvr::find($id);

            if (empty($data)) {
                return response(["Type" => "s", "Message" => "Data Not Found"]);
            }

            return response($data);
        } catch (Exception $e) {
            return response(["Type" => "E", "Message" => $e->getMessage()]);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/NVRInsert",
     *     operationId="NVRInsert",
     *     tags={"NVR"},
     *     summary="Insert a new NVR",
     *     security={{"bearerAuth":{}}},
     *     description="NVRInsert",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"created_by_id"},
     *             @OA\Property(property="asset_number", type="string", example="", nullable=true),
     *             @OA\Property(property="serial_number", type="string", example="", nullable=true),
     *             @OA\Property(property="model_name", type="string", example="", nullable=true),
     *             @OA\Property(property="manufacturer_id", type="string", format="uuid", example="", nullable=true),
     *             @OA\Property(property="ip_address", type="string", example="", nullable=true),
     *             @OA\Property(property="username", type="string", example="", nullable=true),
     *             @OA\Property(property="password", type="string", example="", nullable=true),
     *             @OA\Property(property="location_id", type="string", format="uuid", example="", nullable=true),
     *             @OA\Property(property="installed_date", type="string", format="date", example="2026-01-15", nullable=true),
     *             @OA\Property(property="display_order", type="integer", format="int64", example=1, nullable=true),
     *             @OA\Property(property="status", type="boolean", example=true, nullable=true),
     *             @OA\Property(property="created_by_id", type="string", example="b5cec1c6-8783-4e60-b88b-d49d8ae658a7")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Success",
     *         @OA\JsonContent(
     *             @OA\Property(property="Type", type="string", example="S"),
     *             @OA\Property(property="Message", type="string", example="Created successfully"),
     *             @OA\Property(property="Id", type="string", example="")
     *         )
     *     )
     * )
     */
    public function Insert(Request $request)
    {
        try {
            $data = new nvr();
            $data = $request->only($data->fillable);

            if (
                !empty($data["asset_number"]) &&
                nvr::where('asset_number', $data["asset_number"])->count() > 0
            ) {
                return response(["Type" => "E", "Message" => "Record already exits"]);
            } else {
                $result = nvr::create($data);

                return response([
                    "Type" => "S",
                    "Message" => "Created successfully",
                    "Id" => $result["id"]
                ]);
            }
        } catch (Exception $e) {
            return response(["Type" => "E", "Message" => $e->getMessage()]);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/NVRUpdate",
     *     summary="Update an existing NVR",
     *     tags={"NVR"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id", "updated_by_id"},
     *             @OA\Property(property="id", type="string", format="uuid", example=""),
     *             @OA\Property(property="asset_number", type="string", example="", nullable=true),
     *             @OA\Property(property="serial_number", type="string", example="", nullable=true),
     *             @OA\Property(property="model_name", type="string", example="", nullable=true),
     *             @OA\Property(property="manufacturer_id", type="string", format="uuid", example="", nullable=true),
     *             @OA\Property(property="ip_address", type="string", example="", nullable=true),
     *             @OA\Property(property="username", type="string", example="", nullable=true),
     *             @OA\Property(property="password", type="string", example="", nullable=true),
     *             @OA\Property(property="location_id", type="string", format="uuid", example="", nullable=true),
     *             @OA\Property(property="installed_date", type="string", format="date", example="2026-01-15", nullable=true),
     *             @OA\Property(property="display_order", type="integer", format="int64", example=1, nullable=true),
     *             @OA\Property(property="status", type="boolean", example=true, nullable=true),
     *             @OA\Property(property="updated_by_id", type="string", example="b5cec1c6-8783-4e60-b88b-d49d8ae658a7")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Updated successfully"),
     *     @OA\Response(response=404, description="Data not found"),
     *     @OA\Response(response=500, description="Internal server error")
     * )
     */
    public function Update(Request $request)
    {
        try {
            $data = new nvr();
            $data = $request->only($data->fillable);

            if (
                !empty($data["asset_number"]) &&
                nvr::where('id', '!=', $data["id"])
                    ->where('asset_number', $data["asset_number"])
                    ->count() > 0
            ) {
                return response(["Type" => "E", "Message" => "Record already exits"]);
            } else {
                nvr::findOrFail($data['id'])->update($data);

                return response([
                    "Type" => "S",
                    "Message" => "Updated successfully",
                    "Id" => $data['id']
                ]);
            }
        } catch (Exception $e) {
            return response(["Type" => "E", "Message" => $e->getMessage()]);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/NVRDelete/{id}",
     *     summary="Delete an NVR by ID",
     *     tags={"NVR"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="NVR ID",
     *         @OA\Schema(type="string", example="")
     *     ),
     *     @OA\Response(response=200, description="Deleted successfully"),
     *     @OA\Response(response=404, description="Data not found"),
     *     @OA\Response(response=500, description="Internal server error")
     * )
     */
    public function Delete($id)
    {
        try {
            nvr::findOrFail($id)->delete();

            return response([
                "Type" => "S",
                "Message" => "Deleted successfully"
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'Type' => 'E',
                'Message' => 'Data Not Found'
            ], 404);
        } catch (Exception $e) {
            return response(["Type" => "E", "Message" => $e->getMessage()]);
        }
    }


    /**
     * @OA\Put(
     *     path="/api/NVRStatusUpdate",
     *     operationId="NVRStatusUpdate",
     *     tags={"NVR"},
     *     summary="Update NVR Working Status",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"nvr_id", "working_status"},
     *             @OA\Property(
     *                 property="nvr_id",
     *                 type="string",
     *                 format="uuid"
     *             ),
     *             @OA\Property(
     *                 property="working_status",
     *                 type="integer",
     *                 enum={0,1},
     *                 description="1 = Working, 0 = Not Working"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="NVR status updated successfully"
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="NVR not found"
     *     )
     * )
     */
    public function NVRStatusUpdate(Request $request)
    {
        try {

            $validator = Validator::make($request->all(), [
                'nvr_id' => 'required|uuid|exists:nvr,id',
                'working_status' => 'required|in:0,1',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'Type' => 'E',
                    'Message' => $validator->errors()->first(),
                    'Data' => []
                ], 422);
            }

            $nvr = nvr::findOrFail($request->nvr_id);

            $nvr->working_status = $request->working_status;
            $nvr->save();

            return response()->json([
                'Type' => 'S',
                'Message' => 'NVR status updated successfully',
                'Data' => [
                    'nvr_id' => $nvr->id,
                    'working_status' => $nvr->working_status,
                ]
            ], 200);

        } catch (\Exception $e) {

            return response()->json([
                'Type' => 'E',
                'Message' => $e->getMessage(),
                'Data' => []
            ], 500);
        }
    }

}
