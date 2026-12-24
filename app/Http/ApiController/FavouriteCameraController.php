<?php

namespace App\Http\ApiController;

use App\Http\Controllers\Controller;
use App\Http\Model\favourite_camera;
use App\Http\Model\favourite_camera_detail;
use App\Http\Model\favouriteCamera;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FavouriteCameraController extends Controller
{
    public function __construct()
    {
    }

    /**
     * @OA\Get(
     *     path="/api/FavouriteCameraList",
     *     summary="Get list of all FavouriteCameras",
     *     tags={"FavouriteCamera"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="List of FavouriteCameras"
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
            $data = favourite_camera::orderBy('created_on', 'desc')->get();
            return response($data);
        } catch (Exception $e) {
            return response(["Type" => "E", "Message" => $e->getMessage()]);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/FavouriteCameraById/{id}",
     *     summary="Get FavouriteCamera by ID",
     *     tags={"FavouriteCamera"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="FavouriteCamera ID",
     *         @OA\Schema(type="string", example="")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="FavouriteCamera data"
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
        try{
            $data = favourite_camera::with(['details'])->find($id);
            if(empty($data)){
                return response(["Type" => "s", "Message" => "Data Not Found"]);
            }
            return response($data);
        } catch (Exception $e) {
            return response(["Type" => "E", "Message" => $e->getMessage()]);
        }
    }

      /**
     * @OA\Post(
     *     path="/api/FavouriteCameraInsert",
     *     tags={"FavouriteCamera"},
     *     summary="Insert FavouriteCamera",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *
     *             @OA\Property(property="name", type="string", example=""),
     *
     *              @OA\Property(property="details",type="array",
     *              @OA\Items(
     *              @OA\Property(property="camera_id", type="string", example="Manoj"),
     *              @OA\Property(property="created_by_id", type="string", example="b5cec1c6-8783-4e60-b88b-d49d8ae658a7")
     *               )
     *               ),
     *             @OA\Property(property="created_by_id", type="string", example="b5cec1c6-8783-4e60-b88b-d49d8ae658a7")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Created successfully"),
     *     @OA\Response(response=500, description="Error")
     * )
     */
    public function Insert(Request $request)
    {
        try {

            //  Remove child arrays from main data
            $data = $request->except(['details']);


            if (empty($data['name'])) {
                return response(["Type" => "E", "Message" => "name is required"]);
            }

            if (favourite_camera::where('name', $data["name"])->exists()) {
                return response(["Type" => "E", "Message" => "Favourite camera already exists"]);
            }

            DB::beginTransaction();

            $result = favourite_camera::create($data);

            if (!empty($request->details)) {
                foreach ($request->details as $detail) {

                    if (empty($detail['camera_id']) || empty($detail['created_by_id'])) {
                        throw new \Exception("Invalid detail data");
                    }

                    $result->details()->create($detail);
                }
            }

            DB::commit();

            return response([
                "Type" => "S",
                "Message" => "Created successfully",
                "Id" => $result->id
            ]);

        } catch (\Exception $e) {

            DB::rollBack();

            return response([
                "Type" => "E",
                "Message" => $e->getMessage()
            ]);
        }
    }

 /**
     * @OA\Put(
     *     path="/api/FavouriteCameraUpdate",
     *     tags={"FavouriteCamera"},
     *     summary="Update FavouriteCamera",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id","name"},
     *
     *             @OA\Property(property="id", type="string", example="Favourite-camera-uuid"),
     *
     *             @OA\Property(property="name", type="string", example="John Doe"),
     *
     *             @OA\Property(property="details", type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="string", nullable=true),
     *                     @OA\Property(property="camera_id", type="string"),
     *                 )
     *             ),
     *
     *             @OA\Property(property="updated_by_id", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Updated successfully"),
     *     @OA\Response(response=500, description="Error")
     * )
     */
    public function Update(Request $request)
    {
        try {

            if (empty($request->id)) {
                return response(["Type" => "E", "Message" => "id is required"]);
            }

            $favourite_camera = favourite_camera::find($request->id);
            if (!$favourite_camera) {
                return response(["Type" => "E", "Message" => "Favourite camera not found"]);
            }

            //  Remove child arrays
            $data = $request->except(['details']);


            DB::beginTransaction();

            $favourite_camera->update($data);



            // =====================================================
            //  CONTACTS SYNC
            // =====================================================
            if (isset($request->details)) {

                $existingIds = $favourite_camera->details()->pluck('id')->toArray();
                $incomingIds = collect($request->details)->pluck('id')->filter()->toArray();

                $toDelete = array_diff($existingIds, $incomingIds);
                $favourite_camera->details()->whereIn('id', $toDelete)->delete();

                foreach ($request->details as $detail) {

                    if (empty($detail['camera_id'])) {
                        throw new \Exception("Invalid detail data");
                    }

                    if (!empty($detail['id'])) {
                        $favourite_camera->details()->where('id', $detail['id'])->update($detail);
                    } else {
                        $favourite_camera->details()->create($detail);
                    }
                }
            }

            DB::commit();

            return response([
                "Type" => "S",
                "Message" => "Updated successfully"
            ]);

        } catch (\Exception $e) {

            DB::rollBack();

            return response([
                "Type" => "E",
                "Message" => $e->getMessage()
            ]);
        }
    }


    /**
     * @OA\Delete(
     *     path="/api/FavouriteCameraDelete/{id}",
     *     summary="Delete a FavouriteCamera by ID",
     *     tags={"FavouriteCamera"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="FavouriteCamera ID",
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
        try{
            $Favourite = favourite_camera_detail::where('favourite_camera_id', $id)->get();
            foreach($Favourite as $g){
                $g->delete();
            }
            favourite_camera::findOrFail($id)->delete();
            return response(["Type" => "S", "Message" => "Deleted successfully"]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['Type' => 'E', 'Message' => 'Data Not Found'], 404);
        } catch (Exception $e) {
        return response(["Type" => "E", "Message" => $e->getMessage()]);
    }



    }



    /**
     * @OA\Get(
     *     path="/api/FavouriteCameraDetailList",
     *     summary="Get Favourite Camera Details with Camera Information",
     *     tags={"FavouriteCamera"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="List of Favourite Camera Details"
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error"
     *     )
     * )
     */
    public function FavouriteCameraDetailList()
    {
        try {

            $data = favourite_camera_detail::with([
                'favourite_camera',
                'camera.nvr',
                'camera.location.floor.block.branch'
            ])->get();

            $result = $data->groupBy('favourite_camera_id')
                ->map(function ($details) {

                    $firstDetail = $details->first();

                    return [
                        'favourite_camera_id' => $firstDetail->favourite_camera_id,
                        'favourite_camera_name' => $firstDetail->favourite_camera?->name,

                        'cameras' => $details->map(function ($detail) {

                            $camera = $detail->camera;

                            if (!$camera) {
                                return null;
                            }

                            $location = $camera->location;
                            $floor = $location?->floor;
                            $block = $floor?->block;
                            $branch = $block?->branch;
                            $nvr = $camera->nvr;

                            return [
                                'favourite_camera_detail_id' => $detail->id,
                                'camera_id' => $camera->id,
                                'Branch_id' => $branch?->id,
                                'Branch_name' => $branch?->name,
                                'nvr_id' => $nvr?->id,
                                'nvr_name' => $nvr?->asset_number,
                                'camera_name' => $camera->name,
                                'camera_location' => [
                                    'branch' => $branch?->name,
                                    'block' => $block?->name,
                                    'floor' => $floor?->name,
                                    'location' => $location?->name,
                                ],
                                'channel_no' => $camera->channel_no,
                                'streaming_url' => $camera->streaming_url,
                            ];
                        })->filter()->values()
                    ];
                })->values();

            return response($result);

        } catch (Exception $e) {

            return response([
                'Type' => 'E',
                'Message' => $e->getMessage()
            ], 500);
        }
    }


}
