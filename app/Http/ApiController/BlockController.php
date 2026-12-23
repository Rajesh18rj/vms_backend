<?php

namespace App\Http\ApiController;

use App\Http\Controllers\Controller;
use App\Http\Model\block;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;

class BlockController extends Controller
{
    public function __construct()
    {
    }

    /**
     * @OA\Get(
     *     path="/api/BlockList",
     *     summary="Get list of all Blocks",
     *     tags={"Block"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="List of Blocks"
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error"
     *     )
     * )
     */
    public function List()
    {
        try {
            $data = block::orderBy('display_order')->get();
            return response($data);
        } catch (Exception $e) {
            return response(["Type" => "E", "Message" => $e->getMessage()]);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/BlockById/{id}",
     *     summary="Get Block by ID",
     *     tags={"Block"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Block ID",
     *         @OA\Schema(type="string", example="")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Block data"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Data not found"
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error"
     *     )
     * )
     */
    public function ById($id)
    {
        try {
            $data = block::find($id);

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
     *     path="/api/BlockInsert",
     *     operationId="BlockInsert",
     *     tags={"Block"},
     *     summary="Insert a new Block",
     *     security={{"bearerAuth":{}}},
     *     description="BlockInsert",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"branch_id", "name", "description", "display_order", "created_by_id"},
     *             @OA\Property(property="branch_id", type="string", format="uuid", example=""),
     *             @OA\Property(property="name", type="string", format="string", example=""),
     *             @OA\Property(property="description", type="string", format="string", example="", nullable=true),
     *             @OA\Property(property="display_order", type="integer", format="int64", example=1, nullable=true),
     *             @OA\Property(property="created_by_id", type="string", format="string", example="b5cec1c6-8783-4e60-b88b-d49d8ae658a7")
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
            $data = new block();
            $data = $request->only($data->fillable);

            if (block::where('name', $data["name"])->count() > 0) {
                return response(["Type" => "E", "Message" => "Record already exits"]);
            } else {
                $result = block::create($data);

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
     *     path="/api/BlockUpdate",
     *     summary="Update an existing Block",
     *     tags={"Block"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id", "branch_id", "name", "description", "display_order", "updated_by_id"},
     *             @OA\Property(property="id", type="string", format="uuid", example=""),
     *             @OA\Property(property="branch_id", type="string", format="uuid", example=""),
     *             @OA\Property(property="name", type="string", format="string", example=""),
     *             @OA\Property(property="description", type="string", format="string", example="", nullable=true),
     *             @OA\Property(property="display_order", type="integer", format="int64", example=1, nullable=true),
     *             @OA\Property(property="updated_by_id", type="string", format="string", example="b5cec1c6-8783-4e60-b88b-d49d8ae658a7")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Updated successfully"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Data not found"
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error"
     *     )
     * )
     */
    public function Update(Request $request)
    {
        try {
            $data = new block();
            $data = $request->only($data->fillable);

            if (
                block::where('id', '!=', $data["id"])
                    ->where('name', $data["name"])
                    ->count() > 0
            ) {
                return response(["Type" => "E", "Message" => "Record already exits"]);
            } else {
                block::findOrFail($data['id'])->update($data);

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
     *     path="/api/BlockDelete/{id}",
     *     summary="Delete a Block by ID",
     *     tags={"Block"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Block ID",
     *         @OA\Schema(type="string", example="")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Deleted successfully"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Data not found"
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error"
     *     )
     * )
     */
    public function Delete($id)
    {
        try {
            block::findOrFail($id)->delete();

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
