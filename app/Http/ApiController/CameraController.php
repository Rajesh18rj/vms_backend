<?php

namespace App\Http\ApiController;

use App\Http\Controllers\Controller;
use App\Http\Model\camera;
use App\Http\Model\nvr;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CameraController extends Controller
{
    public function __construct()
    {
    }

    /**
     * @OA\Get(
     *     path="/api/CameraList",
     *     summary="Get list of all Cameras",
     *     tags={"Camera"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="List of Cameras"),
     *     @OA\Response(response=500, description="Internal server error")
     * )
     */
    public function List()
    {
        try {
            $data = camera::orderBy('display_order')->get();
            return response($data);
        } catch (Exception $e) {
            return response(["Type" => "E", "Message" => $e->getMessage()]);
        }

    }

    /**
     * @OA\Get(
     *     path="/api/CameraById/{id}",
     *     summary="Get Camera by ID",
     *     tags={"Camera"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Camera ID",
     *         @OA\Schema(type="string", example="")
     *     ),
     *     @OA\Response(response=200, description="Camera data"),
     *     @OA\Response(response=404, description="Data not found"),
     *     @OA\Response(response=500, description="Internal server error")
     * )
     */
    public function ById($id)
    {
        try {
            $data = camera::find($id);

            if (empty($data)) {
                return response(["Type" => "s", "Message" => "Data Not Found"]);
            }

            return response($data);
        } catch (Exception $e) {
            return response(["Type" => "E", "Message" => $e->getMessage()]);
        }
    }


    private function generateStreamingUrl($nvrData, $streamingType, $channelNo, $port)
    {
        $manufacturer = $nvrData->manufacturer;

        if (!$manufacturer) {
            throw new Exception("Manufacturer not found for the selected NVR");
        }

        $template = match ($streamingType) {
            'main'   => $manufacturer->mainstream_url,
            'sub'    => $manufacturer->substream_url,
            'mobile' => $manufacturer->mobile_url,
            default  => throw new Exception("Invalid streaming type"),
        };

        if (empty($template)) {
            throw new Exception("Streaming URL template not configured for this manufacturer");
        }

        if (empty($nvrData->username) || empty($nvrData->password)) {
            throw new Exception("Username or password is missing in the selected NVR");
        }

        $replacements = [
            '<username>'  => rawurlencode($nvrData->username),
            '<password>'  => rawurlencode($nvrData->password),
            '<ip_address>' => $nvrData->ip_address,
            '<port>'       => $port ?: 80,
            '<channelNo>'  => $channelNo,
        ];

        return str_replace(
            array_keys($replacements),
            array_values($replacements),
            $template
        );
    }


    /**
     * @OA\Post(
     *     path="/api/CameraInsert",
     *     operationId="CameraInsert",
     *     tags={"Camera"},
     *     summary="Insert a new Camera",
     *     security={{"bearerAuth":{}}},
     *     description="CameraInsert. IP address is fetched from the selected NVR.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "nvr_id", "created_by_id"},
     *             @OA\Property(property="name", type="string", example=""),
     *             @OA\Property(property="serial_number", type="string", example="", nullable=true),
     *             @OA\Property(property="model_number", type="string", example="", nullable=true),
     *             @OA\Property(property="manufacturer_id", type="string", format="uuid", example="", nullable=true),
     *             @OA\Property(property="branch_id", type="string", format="uuid", example="", nullable=true),
     *             @OA\Property(property="nvr_id", type="string", format="uuid", example=""),
     *             @OA\Property(property="channel_no", type="string", example="1"),
     *             @OA\Property(property="port", type="integer", example=80, nullable=true),
     *             @OA\Property(property="camera_type", type="string", example="", nullable=true),
     *             @OA\Property(property="location_id", type="string", format="uuid", example="", nullable=true),
     *             @OA\Property(property="installed_date", type="string", format="date", example="2026-01-15", nullable=true),
     *             @OA\Property(property="streaming_type", type="string", enum={"main", "sub", "mobile"}, example="main", nullable=true),
     *             @OA\Property(property="streaming_url", type="string", example="", nullable=true),
     *             @OA\Property(property="latitude", type="number", format="float", example=11.0168, nullable=true),
     *             @OA\Property(property="longitude", type="number", format="float", example=76.9558, nullable=true),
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
        $request->validate([
            'name' => 'required|string',
            'nvr_id' => 'required|exists:nvr,id',
            'channel_no' => 'required',
            'streaming_type' => 'required|in:main,sub,mobile',
            'port' => 'nullable|integer|min:1|max:65535',
        ]);

        try {
            $model = new camera();
            $data = $request->only($model->fillable);

            if (camera::where('name', $data["name"])->count() > 0) {
                return response([
                    "Type" => "E",
                    "Message" => "Record already exists"
                ]);
            }

            // Fetch NVR and manufacturer
            $nvrData = nvr::with('manufacturer')
                ->findOrFail($data["nvr_id"]);

            // Default port is 80
            $data["port"] = !empty($data["port"]) ? $data["port"] : 80;

            // Get IP and manufacturer from selected NVR
            $data["ip_address"] = $nvrData->ip_address;
            $data["manufacturer_id"] = $nvrData->manufacturer_id;

            // Generate streaming URL automatically
            $data["streaming_url"] = $this->generateStreamingUrl(
                $nvrData,
                $data["streaming_type"],
                $data["channel_no"],
                $data["port"]
            );

            $result = camera::create($data);

            return response([
                "Type" => "S",
                "Message" => "Created successfully",
                "Id" => $result["id"]
            ]);

        } catch (Exception $e) {
            return response([
                "Type" => "E",
                "Message" => $e->getMessage()
            ]);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/CameraUpdate",
     *     summary="Update an existing Camera",
     *     tags={"Camera"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id", "name", "nvr_id", "updated_by_id"},
     *             @OA\Property(property="id", type="string", format="uuid", example=""),
     *             @OA\Property(property="name", type="string", example=""),
     *             @OA\Property(property="serial_number", type="string", example="", nullable=true),
     *             @OA\Property(property="model_number", type="string", example="", nullable=true),
     *             @OA\Property(property="manufacturer_id", type="string", format="uuid", example="", nullable=true),
     *             @OA\Property(property="branch_id", type="string", format="uuid", example="", nullable=true),
     *             @OA\Property(property="nvr_id", type="string", format="uuid", example=""),
     *             @OA\Property(property="channel_no", type="string", example="1"),
     *             @OA\Property(property="port", type="integer", example=80, nullable=true),
     *             @OA\Property(property="camera_type", type="string", example="", nullable=true),
     *             @OA\Property(property="location_id", type="string", format="uuid", example="", nullable=true),
     *             @OA\Property(property="installed_date", type="string", format="date", example="2026-01-15", nullable=true),
     *             @OA\Property(property="streaming_type", type="string", enum={"main", "sub", "mobile"}, example="main"),
     *             @OA\Property(property="latitude", type="number", format="float", example=11.0168, nullable=true),
     *             @OA\Property(property="longitude", type="number", format="float", example=76.9558, nullable=true),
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
        $request->validate([
            'id' => 'required|exists:camera,id',
            'name' => 'required|string',
            'nvr_id' => 'required|exists:nvr,id',
            'channel_no' => 'required',
            'streaming_type' => 'required|in:main,sub,mobile',
            'port' => 'nullable|integer|min:1|max:65535',
        ]);

        try {
            $model = new camera();
            $data = $request->only($model->fillable);

            $cameraData = camera::findOrFail($data['id']);

            if (
                camera::where('id', '!=', $data["id"])
                    ->where('name', $data["name"])
                    ->count() > 0
            ) {
                return response([
                    "Type" => "E",
                    "Message" => "Record already exists"
                ]);
            }

            // Fetch NVR and manufacturer
            $nvrData = nvr::with('manufacturer')
                ->findOrFail($data["nvr_id"]);

            // Keep existing port if not provided; otherwise default to 80
            $data["port"] = !empty($data["port"])
                ? $data["port"]
                : ($cameraData->port ?: 80);

            // Get IP and manufacturer from selected NVR
            $data["ip_address"] = $nvrData->ip_address;
            $data["manufacturer_id"] = $nvrData->manufacturer_id;

            // Regenerate streaming URL
            $data["streaming_url"] = $this->generateStreamingUrl(
                $nvrData,
                $data["streaming_type"],
                $data["channel_no"],
                $data["port"]
            );

            $cameraData->update($data);

            return response([
                "Type" => "S",
                "Message" => "Updated successfully",
                "Id" => $data['id']
            ]);

        } catch (Exception $e) {
            return response([
                "Type" => "E",
                "Message" => $e->getMessage()
            ]);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/CameraDelete/{id}",
     *     summary="Delete a Camera by ID",
     *     tags={"Camera"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Camera ID",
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
            camera::findOrFail($id)->delete();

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
     * @OA\Get(
     *     path="/api/VmsCameraList",
     *     operationId="VMS Camera List",
     *     tags={"Camera"},
     *     summary="Get Active Streaming Camera List",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Active camera list retrieved successfully"
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error"
     *     )
     * )
     */
    public function VmsCameraList()
    {
        try {

            $cameras = camera::with([
                'nvr',
                'location.floor.block.branch'
            ])
                ->where('status', 1)
                ->orderBy('display_order')
                ->get();

            $data = $cameras->map(function ($camera) {

                $location = $camera->location;
                $floor = $location?->floor;
                $block = $floor?->block;
                $branch = $block?->branch;
                $nvr = $camera->nvr;

                return [
                    'id'              => $camera->id,
                    'Branch_id'       => $branch?->id,
                    'Branch_name'     => $branch?->name,
                    'nvr_id'          => $camera->nvr_id,
                    'nvr_name'        => $nvr?->asset_number,
                    'camera_name'     => $camera->name,
                    'camera_id'       => $camera->id,

                    'camera_location' => [
                        'branch' => $branch?->name,
                        'block'  => $block?->name,
                        'floor'  => $floor?->name,
                        'location' => $location?->name,
                    ],

                    'channel_no'      => $camera->channel_no,
                    'streaming_url'   => $camera->streaming_url,
                    'is_active'       => $camera->status,
                ];
            });

            return response()->json([
                'Type' => 'S',
                'Message' => 'Active streaming camera list retrieved successfully',
                'Data' => $data
            ], 200);

        } catch (\Exception $e) {

            return response()->json([
                'Type' => 'E',
                'Message' => $e->getMessage(),
                'Data' => []
            ], 500);
        }
    }



    /**
     * @OA\Put(
     *     path="/api/CameraStatusUpdate",
     *     operationId="CameraStatusUpdate",
     *     tags={"Camera"},
     *     summary="Update Camera Working Status",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"camera_id", "working_status"},
     *             @OA\Property(
     *                 property="camera_id",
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
     *         description="Camera status updated successfully"
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Camera not found"
     *     )
     * )
     */
    public function CameraStatusUpdate(Request $request)
    {
        try {

            $validator = Validator::make($request->all(), [
                'camera_id' => 'required|uuid|exists:camera,id',
                'working_status' => 'required|in:0,1',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'Type' => 'E',
                    'Message' => $validator->errors()->first(),
                    'Data' => []
                ], 422);
            }

            $camera = camera::findOrFail($request->camera_id);

            $camera->working_status = $request->working_status;
            $camera->save();

            return response()->json([
                'Type' => 'S',
                'Message' => 'Camera status updated successfully',
                'Data' => [
                    'camera_id' => $camera->id,
                    'working_status' => $camera->working_status,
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
