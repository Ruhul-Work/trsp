<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Common;
use App\Models\Country;
use App\Models\Role;
use App\Models\Upazila;
use App\Models\User;
use App\Models\Variant;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Exception;

class UserController extends Controller
{
    public function customerIndex()
    {
        $userTypes =Common::getPossibleEnumValues('users', 'user_type');
        $role=Role::all();
         $upazilas = Upazila::orderBy('name', 'ASC')->get();
        return view('backend.modules.customer.index', ['userTypes'=>$userTypes,'role'=>$role,'upazilas'=>$upazilas]);
    }

    public function customerAjaxIndex(Request $request)
    {
        $column = array(
            "id",
            "name",
            "created_at",
        );

        $draw = $request->draw;
        $row = $request->start;
        $rowperpage = $request->length; // Rows display per page

        $columnIndex = $request->order[0]['column']; // Column index
        $columnName = empty($column[$columnIndex]) ? $column[0] : $column[$columnIndex];
        $columnSortOrder = $request->order[0]['dir']; // asc or desc
        $searchValue = $request->search['value']; // Search value

        $totalRecords = $totalDRecords = 0;
        $allData = [];

        if ($searchValue == '') {
                $records = User::with(['upazila', 'city', 'division'])
                ->where('user_type', 'customer')
                ->orderBy($columnName, $columnSortOrder)
                ->skip($row)
                ->take($rowperpage)
                ->get();
            $totalRecords_count = User::where('user_type', '=', 'customer')->count();
            $totalRecords = $totalDRecords = !empty($totalRecords_count) ? $totalRecords_count : 0;

        } else {

            $query = User::where('user_type', '=', 'customer')
                ->where(function($query) use ($searchValue) {
                    $query->where('name', 'like', '%' . $searchValue . '%')
                        ->orWhere('phone', 'like', '%' . $searchValue . '%')
                        ->orWhere('username', 'like', '%' . $searchValue . '%')
                        ->orWhere('email', 'like', '%' . $searchValue . '%');
                });

            $records = $query->orderBy($columnName, $columnSortOrder)
                ->skip($row)
                ->take($rowperpage)
                ->get();
            $totalRecords = $query->count();
            $totalDRecords = $totalRecords;
        }
        foreach ($records as $key => $user) {
            $data = [];
            $data[] = '<td>
            <label class="checkboxs">
                <input type="checkbox" class="checked-row" data-value="' . $user->id . '">
                <span class="checkmarks"></span>
            </label>
        </td>';
            $data[] = '<div class="userimgname rounded">
                        <a href="javascript:void(0);" class="userslist-img bg-img">
                            <img src="' . image($user->image) . '" alt="image">
                        </a>
                    </div>';
            $data[] = "<strong>" . $user->name . "</strong>";
            $data[] = "<strong>" . $user->phone . "</strong>";

              $data[] = '<p class="text-secondary">' . e($user->address) . '</p>';
            // $data[] = '<button type="button" class="btn btn-sm btn-outline-primary rounded-pill text-uppercase">' . $user->role->name ?? 'Unknown' . '</button>';
            // $daysDifference = Carbon::now()->diffInDays($user->last_login);
            // // Output the difference
            // if ($daysDifference === 0) {
            //     $daysDifference = '<strong>Today</strong>';
            // } elseif ($daysDifference === 1) {
            //     $daysDifference = '<strong>Yesterday</strong>';
            // } else {
            //     $daysDifference = '<strong>' . $daysDifference . ' days ago</strong>';
            // }
            // $data[] = $daysDifference;

            // $data[] = '<span  class=" badge rounded-pill bg-soft-success make-admin" data-user-id="' . $user->id . '" style="cursor:pointer;">Make Admin</span>';

            $data[] = '<span class="badge changeStatus ' . ($user->status == 1 ? 'badge-linesuccess' : 'badge-linedanger') . '  " style="cursor:pointer;" data-user-id="' . $user->id . '">' . ($user->status == 1 ? 'Active' : 'Inactive') . '</span>';


            $action = '<div class="action-table-data">

                            <div class="edit-delete-action">
                                 <a class="btn btn-info me-2 p-2 openEditModal" href="' . route('users.edit', $user->id) . '">
                    <i  class="fa fa-edit text-white"></i>
                </a>
                                <a class="btn btn-danger delete-btn p-2 " href="' . route('users.destroy', $user->id) . '">
                    <i  class="fa fa-trash text-white"></i>
                </a>
                            </div>
                        </div>';

            $data[] = $action;
            $allData[] = $data;

        }

        // Response
        $response = array(
            "draw" => intval($draw),
            "iTotalRecords" => $totalRecords,
            "iTotalDisplayRecords" => $totalDRecords,
            "aaData" => $allData
        );
        echo json_encode($response);
    }

    public function shopIndex()
    {
        $userTypes =Common::getPossibleEnumValues('users', 'user_type');

        $role=Role::all();
        $upazilas = Upazila::orderBy('name', 'ASC')->get();
        return view('backend.modules.shop.index', ['userTypes'=>$userTypes,'role'=>$role,'upazilas'=>$upazilas]);
    }

    public function shopAjaxIndex(Request $request)
    {

        $column = array(
            "id",
            "name",
            "created_at",
        );

        $draw = $request->draw;
        $row = $request->start;
        $rowperpage = $request->length; // Rows display per page

        $columnIndex = $request->order[0]['column']; // Column index
        $columnName = empty($column[$columnIndex]) ? $column[0] : $column[$columnIndex];
        $columnSortOrder = $request->order[0]['dir']; // asc or desc
        $searchValue = $request->search['value']; // Search value

        $totalRecords = $totalDRecords = 0;
        $allData = [];

        if ($searchValue == '') {
           $records = User::with(['upazila', 'city', 'division'])
    ->where('user_type', 'shop')
    ->orderBy($columnName, $columnSortOrder)
    ->skip($row)
    ->take($rowperpage)
    ->get();

            $totalRecords_count = User::where('user_type', '=', 'shop')->count();
            $totalRecords = $totalDRecords = !empty($totalRecords_count) ? $totalRecords_count : 0;

        } else {

            $query = User::where('user_type', '==', 'shop')
                ->where(function($query) use ($searchValue) {
                    $query->where('name', 'like', '%' . $searchValue . '%')
                        ->orWhere('phone', 'like', '%' . $searchValue . '%')
                        ->orWhere('username', 'like', '%' . $searchValue . '%')
                        ->orWhere('email', 'like', '%' . $searchValue . '%');
                });

            $records = $query->orderBy($columnName, $columnSortOrder)
                ->skip($row)
                ->take($rowperpage)
                ->get();


            $totalRecords = $query->count();
            $totalDRecords = $totalRecords;
        }


        foreach ($records as $key => $user) {
            $data = [];

            $data[] = '<td>
            <label class="checkboxs">
                <input type="checkbox" class="checked-row" data-value="' . $user->id . '">
                <span class="checkmarks"></span>
            </label>
        </td>';
            $data[] = '<div class="userimgname rounded">
                        <a href="javascript:void(0);" class="userslist-img bg-img">
                            <img src="' . image($user->image) . '" alt="image">
                        </a>
                    </div>';
            $data[] = "<strong>" . $user->name . "</strong>";

            $data[] = "<strong>" . $user->phone . "</strong>";

            $data[] = '<p class="text-secondary">' . e($user->address) . '</p>';


            // $data[] = '<button type="button" class="btn btn-sm btn-outline-primary rounded-pill text-uppercase">' . $user->role->name ?? 'Unknown' . '</button>';

            // $daysDifference = Carbon::now()->diffInDays($user->last_login);

            // // Output the difference
            // if ($daysDifference === 0) {
            //     $daysDifference = '<strong>Today</strong>';
            // } elseif ($daysDifference === 1) {
            //     $daysDifference = '<strong>Yesterday</strong>';
            // } else {
            //     $daysDifference = '<strong>' . $daysDifference . ' days ago</strong>';
            // }

            // $data[] = $daysDifference;
            $data[] = '<span class="badge changeStatus ' . ($user->status == 1 ? 'badge-linesuccess' : 'badge-linedanger') . '  " style="cursor:pointer;" data-user-id="' . $user->id . '">' . ($user->status == 1 ? 'Active' : 'Inactive') . '</span>';


            $action = '<div class="action-table-data">

                            <div class="edit-delete-action">
                                 <a class="btn btn-info me-2 p-2 openEditModal" href="' . route('shop.edit', $user->id) . '">
                    <i  class="fa fa-edit text-white"></i>
                </a>

                


                                <a class="btn btn-danger delete-btn p-2 " href="' . route('users.destroy', $user->id) . '">
                    <i  class="fa fa-trash text-white"></i>
                </a>
                            </div>
                        </div>';

            $data[] = $action;
            $allData[] = $data;

        }

        // Response
        $response = array(
            "draw" => intval($draw),
            "iTotalRecords" => $totalRecords,
            "iTotalDisplayRecords" => $totalDRecords,
            "aaData" => $allData
        );
        echo json_encode($response);
    }

   public function store(Request $request)
{
    try {

        /* ---------------- VALIDATION ---------------- */
        $validated = $request->validate([
            'name'       => 'required|min:3|max:50',
            'phone'      => 'required|numeric|regex:/01[2-9]\d{8}$/|unique:users,phone',
            'email'      => 'nullable|email|min:4|unique:users,email',
            'password'   => 'nullable|min:4|max:30',
            'image'      => 'nullable|mimes:jpeg,jpg,png|max:10000',
            'gender'     => 'nullable|in:male,female',

            // ЁЯФ╣ location (same as shop)
            'address'    => 'required|string|max:255',
            'upazila_id' => 'required|exists:upazilas,id',
            'city_id'    => 'required|exists:cities,id',
        ]);

        /* ---------------- LOCATION ---------------- */
        $upazila = Upazila::with('city')->find($validated['upazila_id']);
        $city    = $upazila->city;

        /* ---------------- BUILD FULL ADDRESS ---------------- */
        $fullAddress = trim(
            $validated['address'] . ', ' .
            ($upazila->name ?? '') . ', ' .
            ($city->name ?? '')
        );

        /* ---------------- IMAGE ---------------- */
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = uploadImage($request->file('image'), 'user/images');
        }

        /* ---------------- SAVE USER ---------------- */
        $user = new User();
        $user->name      = $validated['name'];
        $user->phone     = $validated['phone'];
        $user->email     = $validated['email'];
        $user->password  = Hash::make($validated['password']);
        $user->image     = $imagePath;
        $user->gender    = $validated['gender'];

        // fixed values
        $user->user_role = 3;
        $user->user_type = 'Customer';
        $user->is_admin  = 0;
        $user->status    = 1;

        // тЬЕ store TEXT location (same pattern)
        $user->city      = $city->name;
        $user->upazilla  = $upazila->name;
        $user->address   = $fullAddress;

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'User created successfully'
        ]);

    } catch (\Exception $e) {

        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}
   public function storeShop(Request $request)
{
    /* ---------------- VALIDATION ---------------- */
    $validated = $request->validate([
        'name'       => 'required|min:3|max:50',
        'phone'      => 'required|numeric|regex:/01[2-9]\d{8}$/|unique:users,phone',
        'email'      => 'nullable|email|unique:users,email',
        'gender'     => 'nullable|in:male,female',
        'password'   => 'nullable|min:4|max:30',
        'image'      => 'nullable|mimes:jpg,jpeg,png|max:10000',

        // location (same as update)
        'address'    => 'required|string|max:255',
        'upazila_id' => 'required|exists:upazilas,id',
        'city_id'    => 'required|exists:cities,id',
    ]);

    /* ---------------- LOCATION ---------------- */
    $upazila = Upazila::with('city')->find($validated['upazila_id']);
    $city    = $upazila->city;

    /* ---------------- BUILD FULL ADDRESS ---------------- */
    $fullAddress = trim(
        $validated['address'] . ', ' .
        ($upazila->name ?? '') . ', ' .
        ($city->name ?? '')
    );

    /* ---------------- IMAGE ---------------- */
    $imagePath = null;
    if ($request->hasFile('image')) {
        $imagePath = uploadImage($request->file('image'), 'user/images');
    }

    /* ---------------- SAVE USER ---------------- */
    $user = new User();
    $user->name      = $validated['name'];
    $user->phone     = $validated['phone'];
    $user->email     = $validated['email'];
    $user->gender    = $validated['gender'];
    $user->password  = Hash::make($validated['password']);
    $user->image     = $imagePath;

    // same fixed values as update
    $user->user_type = 'shop';
    $user->user_role = 3;
    $user->status    = 1;
    $user->is_admin  = 0;

    // тЬЕ store TEXT (same as update)
    $user->city      = $city->name;
    $user->upazilla  = $upazila->name;
    $user->address   = $fullAddress;

    $user->save();

    return response()->json([
        'success' => true,
        'message' => 'Shop created successfully',
    ]);
}
    public function edit($id)
    {

        $user =User::findOrFail($id);
        $role=Role::all();
        $userTypes =Common::getPossibleEnumValues('users', 'user_type');
        $upazilas = Upazila::orderBy('name', 'ASC')->get();
        if ($user ) {
            return response()->json([
                'html' => view('backend.modules.customer.edit', ['user'=> $user,'userTypes'=>$userTypes,'role'=>$role,'upazilas'=>$upazilas ])->render(),
            ]);
        } else {
            return response()->json(['error' => 'Variant   not found'], 404);
        }
    }
   public function shopEdit($id)
{
    $user = User::findOrFail($id);

    // enum থেকে সব user type আনছে
    $userTypes = Common::getPossibleEnumValues('users', 'user_type');

    $upazilas = Upazila::orderBy('name', 'ASC')->get();

    // শুধু customer ও shop রাখছি
    $userTypes = array_values(array_intersect($userTypes, ['customer', 'shop']));

    return response()->json([
        'html' => view('backend.modules.shop.edit', [
            'user' => $user,
            'userTypes' => $userTypes,
            'upazilas' => $upazilas
        ])->render(),
    ]);
}


     public function update(Request $request)
{
    $id = $request->id;

    /* ---------------- VALIDATION ---------------- */
    $validated = $request->validate([
        'name'       => 'required|min:3|max:50',
        'phone'      => 'required|numeric|regex:/01[2-9]\d{8}$/|unique:users,phone,' . $id,
        'email'      => 'nullable|email|min:4|unique:users,email,' . $id,
        'gender'     => 'nullable|in:male,female',
        'password'   => 'nullable|min:4|max:30',
        'image'      => 'nullable|mimes:jpeg,jpg,png|max:10000',

        // ЁЯФ╣ location (same as shopUpdate)
        'address'    => 'required|string|max:255',
        'upazila_id' => 'required|exists:upazilas,id',
        'city_id'    => 'required|exists:cities,id',
    ]);

    $user = User::findOrFail($id);

    /* ---------------- LOCATION ---------------- */
    $upazila = Upazila::with('city')->find($validated['upazila_id']);
    $city    = $upazila->city;

    /* ---------------- BUILD FULL ADDRESS ---------------- */
    $fullAddress = trim(
        $validated['address'] . ', ' .
        ($upazila->name ?? '') . ', ' .
        ($city->name ?? '')
    );

    /* ---------------- UPDATE USER ---------------- */
    $user->name      = $validated['name'];
    $user->phone     = $validated['phone'];
    $user->email     = $validated['email'];
    $user->gender    = $validated['gender'];
    $user->user_role = 3;
    $user->user_type = 'Customer';
    $user->is_admin  = 0;
    $user->status    = 1;

    // тЬЕ store TEXT location (same pattern)
    $user->city      = $city->name;
    $user->upazilla  = $upazila->name;
    $user->address   = $fullAddress;

    /* ---------------- PASSWORD ---------------- */
    if (!empty($validated['password'])) {
        $user->password = Hash::make($validated['password']);
    }

    /* ---------------- IMAGE ---------------- */
    if ($request->hasFile('image')) {
        $previousImage = $user->image;
        $user->image = uploadImage($request->file('image'), 'user/images');

        if ($previousImage && file_exists($previousImage)) {
            unlink($previousImage);
        }
    }

    $user->save();

    return response()->json([
        'success' => true,
        'message' => 'Customer updated successfully'
    ]);
}
    public function shopUpdate(Request $request)
{
    $id = $request->id;

    /* ---------------- VALIDATION ---------------- */
    $validated = $request->validate([
        'name'       => 'required|min:3|max:50',
        'phone'      => 'required|numeric|regex:/01[2-9]\d{8}$/|unique:users,phone,' . $id,
        'email'      => 'nullable|email|unique:users,email,' . $id,
        'gender'     => 'nullable|in:male,female',
        'password'   => 'nullable|min:4|max:30',
        'image'      => 'nullable|mimes:jpg,jpeg,png|max:10000',

        // location
        'address'    => 'required|string|max:255',
        'upazila_id' => 'required|exists:upazilas,id',
        'city_id'    => 'required|exists:cities,id',
       
    ]);

    $user = User::findOrFail($id);

    /* ---------------- GET LOCATION NAMES ---------------- */
    $upazila = Upazila::find($validated['upazila_id']);
    $city    = City::find($validated['city_id']);
    

    /* ---------------- BUILD FULL ADDRESS ---------------- */
    $fullAddress = trim(
        $validated['address'] . ', ' .
        ($upazila->name ?? '') . ', ' .
        ($city->name ?? '') . ', ' 
        
    );

    /* ---------------- SAVE TO USERS TABLE ---------------- */
    $user->name      = $validated['name'];
    $user->phone     = $validated['phone'];
    $user->email     = $validated['email'];
    $user->gender    = $validated['gender'];
    $user->user_type = 'shop';
    $user->user_role = 3;
    $user->status    = 1;

    // тЬЕ store TEXT (not id)
    
    $user->city      = $city->name;
    $user->upazilla  = $upazila->name;
    $user->address   = $fullAddress;

    if (!empty($validated['password'])) {
        $user->password = Hash::make($validated['password']);
    }

    if ($request->hasFile('image')) {
        $user->image = uploadImage($request->file('image'), 'user/images');
    }

    $user->save();

    return response()->json([
        'success' => true,
        'message' => 'Shop updated successfully',
    ]);
}



    public function destroy($id)
    {
        $user =User::find($id);


        if ($user) {
            $user->delete();
            return response()->json(['success' => true, 'message' => 'Deleted successfully']);
        } else {
             return response()->json(['success' => false, 'message' => 'Profile not found']);
        }
    }


    public function destroyAll(Request $request)
    {
        $token = base64_decode($request->get("token"));
        $ids = json_decode($token);


        foreach ($ids as $id) {
            $user = User::find($id);
            if ($user) {
                dd($user);
                $user->delete();
            }
        }

        return response()->json(['success' => true, 'message' => 'Deleted successfully']);
    }



    public function updateStatus(Request $request)
    {
        $id = $request->id;

        $user = User::findOrFail($id);

        // Toggle the status
        $user->status = $user->status == 1 ? 0 : 1;

        $user->save();

       return response()->json(['success' => true, 'message' => 'Updated successfully']);
    }




      public function searchUpazilas(Request $request)
    {
        $search = $request->input('q');
        $select2Json = [];
        
       

        $upazilas = Upazila::where('name', 'like', '%' . $search . '%')
            ->orWhere('own_name', 'LIKE', "%$search%")
            ->orderBy('name', 'ASC')
            ->take(20)
            ->get();

        foreach ($upazilas as $upazila) {
            $select2Json[] = [
                'id' => $upazila->id,
                'text' => $upazila->name.' ('.$upazila->own_name.')',
            ];
        }
        return response()->json($select2Json);
    }

public function getLocationByUpazila(Request $request)
{
    $request->validate([
        'upazila_id' => 'required|exists:upazilas,id',
    ]);

    $upazila = Upazila::with(['city.division'])->find($request->upazila_id);

    if (!$upazila || !$upazila->city || !$upazila->city->division) {
        return response()->json(['error' => 'Location not found'], 404);
    }

    return response()->json([
        'city' => [
            'id' => $upazila->city->id,
            'name' => $upazila->city->name,
        ],
        'division' => [
            'id' => $upazila->city->division->id,
            'name' => $upazila->city->division->name,
        ],
    ]);
}




    public function makeAdmin(Request $request)
    {
        $userId = $request->input('id');

        try {
            $user = User::findOrFail($userId);
            $user->user_type = 'admin';
            $user->is_admin = 1;
            $user->user_role= $request->user_role;
            $user->save();

            return response()->json(['success' => true, 'message' => 'User has been made an admin.']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to make user an admin.']);
        }
    }

}
