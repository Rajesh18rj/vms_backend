<?php

namespace App\Http\ApiController;

use App\Http\Controllers\Controller;
use App\Http\Model\manufacturer;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;

class ManufacturerController extends Controller
{
    public function __construct()
    {
    }

    /**
     * @OA\Get(
     *     path="/api/ManufacturerList",
     *     summary="Get list of all Manufacturers",
     *     tags={"Manufacturer"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="List of Manufacturers"),
     *     @OA\Response(response=500, description="Internal server error")
     * )
     */
    public function List()
    {
        try {
            $data = manufacturer::orderBy('display_order')->get();
            return response($data);
        } catch (Exception $e) {
            return response(["Type" => "E", "Message" => $e->getMessage()]);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/ManufacturerById/{id}",
     *     summary="Get Manufacturer by ID",
     *     tags={"Manufacturer"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Manufacturer ID",
     *         @OA\Schema(type="string", example="")
     *     ),
     *     @OA\Response(response=200, description="Manufacturer data"),
     *     @OA\Response(response=404, description="Data not found"),
     *     @OA\Response(response=500, description="Internal server error")
     * )
     */
    public function ById($id)
    {
        try {
            $data = manufacturer::find($id);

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
     *     path="/api/ManufacturerInsert",
     *     operationId="ManufacturerInsert",
     *     tags={"Manufacturer"},
     *     summary="Insert a new Manufacturer",
     *     security={{"bearerAuth":{}}},
     *     description="ManufacturerInsert",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "created_by_id"},
     *             @OA\Property(property="name", type="string", example=""),
     *             @OA\Property(property="mainstream_url", type="string", example="", nullable=true),
     *             @OA\Property(property="substream_url", type="string", example="", nullable=true),
     *             @OA\Property(property="mobile_url", type="string", example="", nullable=true),
     *             @OA\Property(property="display_order", type="integer", format="int64", example=1, nullable=true),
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
            $data = new manufacturer();
            $data = $request->only($data->fillable);

            if (manufacturer::where('name', $data["name"])->count() > 0) {
                return response(["Type" => "E", "Message" => "Record already exits"]);
            } else {
                $result = manufacturer::create($data);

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
     *     path="/api/ManufacturerUpdate",
     *     summary="Update an existing Manufacturer",
     *     tags={"Manufacturer"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id", "name", "updated_by_id"},
     *             @OA\Property(property="id", type="string", example=""),
     *             @OA\Property(property="name", type="string", example=""),
     *             @OA\Property(property="mainstream_url", type="string", example="", nullable=true),
     *             @OA\Property(property="substream_url", type="string", example="", nullable=true),
     *             @OA\Property(property="mobile_url", type="string", example="", nullable=true),
     *             @OA\Property(property="display_order", type="integer", format="int64", example=1, nullable=true),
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
            $data = new manufacturer();
            $data = $request->only($data->fillable);

            if (
                manufacturer::where('id', '!=', $data["id"])
                    ->where('name', $data["name"])
                    ->count() > 0
            ) {
                return response(["Type" => "E", "Message" => "Record already exits"]);
            } else {
                manufacturer::findOrFail($data['id'])->update($data);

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
     *     path="/api/ManufacturerDelete/{id}",
     *     summary="Delete a Manufacturer by ID",
     *     tags={"Manufacturer"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Manufacturer ID",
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
            manufacturer::findOrFail($id)->delete();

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
}
