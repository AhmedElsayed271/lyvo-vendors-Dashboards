<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\users\createRequest;
use App\Http\Requests\users\editRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogsService;
use App\Services\UsersService;
use Illuminate\Support\Facades\Hash;
use Faker\Factory as Faker;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Traits\ExportTrait;
use Yajra\DataTables\Facades\DataTables;


class UserController extends Controller
{
    use ExportTrait;

    protected $UsersService;
    protected $ActivityLogsService;

    public function __construct(UsersService $UsersService, ActivityLogsService $ActivityLogsService) {
        $this->UsersService = $UsersService;
        $this->ActivityLogsService = $ActivityLogsService;

        $this->middleware('permissionMiddleware:read-users')->only('index');
        $this->middleware('permissionMiddleware:delete-users')->only('destroy');
        $this->middleware('permissionMiddleware:update-users')->only(['edit', 'update', 'activity_logs']);
        $this->middleware('permissionMiddleware:create-users')->only(['create', 'store']);
    }

    public function index(Request $request){
        $roles = Role::get();

        if ($request->ajax()) {
            // Vendor logins are managed from the Vendors module, never as staff users.
            $data = User::where('super', '!=', 1)->whereDoesntHave('vendor');

            if($request->role)
                $data->whereRoleIs($request->role);

            return DataTables::of($data)
                    ->addIndexColumn()
                    ->addColumn('action', function($row){
                        $btn =  '<div class="dropdown"><button type="button" class="btn btn-icon" data-toggle="dropdown" aria-label="'. trans('admin.Actions') .'"><i class="fas fa-ellipsis-vertical"></i></button><div class="dropdown-menu dropdown-menu-right" role="menu">';
                        if (auth('user')->user()->has_permission('update-users'))
                            $btn .= '<a class="dropdown-item" href="' . route('dashboard.users.edit', $row->id).'"><i class="fas fa-pen"></i> ' . trans("admin.Edit") . '</a>';

                        if (auth('user')->user()->has_permission('update-users'))
                            $btn .= '<a class="dropdown-item" href="' . route('dashboard.users.activityLogs', $row->id) .'"><i class="fas fa-clock-rotate-left"></i> ' . trans('admin.Activity logs') . '</a>';

                        if (auth('user')->user()->has_permission('delete-users')) {
                            $btn .= '<div class="dropdown-divider"></div>';
                            $btn .= '<a class="dropdown-item dropdown-item-danger delete-popup" href="#" data-toggle="modal" data-target="#modal-default" data-url="'.route("dashboard.users.destroy", $row->id).'"><i class="fas fa-trash"></i> ' . trans('admin.Delete') . '</a>';
                        }

                        $btn.= '</div></div>';
                        return $btn;
                    })
                    ->addColumn('role', function($row){
                        return $row->getRole();
                    })
                    ->rawColumns(['action'])
                    ->make(true);
        }

        return view('Dashboard.users.index')->with([
            'roles' => $roles,
        ]);
    }

    public function create(){
        $roles = Role::all();
        return view('Dashboard.users.create')->with('roles', $roles);
    }

    public function store(createRequest $request){
        $user = $this->UsersService->insert($request);

        $this->ActivityLogsService->insert([
            'subject_id'      => $user->id,
            'subject_type'    => 'App\Models\User',
            'description'     => 'create',
            'causer_id'       => auth('user')->user()->id,
            'causer_type'     => 'App\Models\User',
            'properties'      => null,
        ]);

        return redirect(route('dashboard.users.index'))->with('success', 'success');
    }

    public function edit($id){
        $roles = Role::all();
        $user = User::findOrFail($id);

        if($user->super == 1)
            return redirect(route('dashboard.users.index'))->with('error', trans('admin.you can\'t update this user'));

        if($user->isVendor())
            return redirect(route('dashboard.users.index'))->with('error', trans('admin.Vendor accounts are managed from the Vendors page.'));

        return view('Dashboard.users.edit')->with([
            'roles' => $roles,
            'data' => $user,
        ]);
    }

    public function update($id, editRequest $request){
        $user = User::findOrFail($id);

        if($user->super == 1)
            return redirect(route('dashboard.users.index'))->with('error', trans('admin.you can\'t update this user'));

        if($user->isVendor())
            return redirect(route('dashboard.users.index'))->with('error', trans('admin.Vendor accounts are managed from the Vendors page.'));

        $this->UsersService->update($user, $request);

        $this->ActivityLogsService->insert([
            'subject_id'      => $id,
            'subject_type'    => 'App\Models\User',
            'description'     => 'update',
            'causer_id'       => auth('user')->user()->id,
            'causer_type'     => 'App\Models\User',
            'properties'      => null,
        ]);

        return redirect(route('dashboard.users.index'))->with('success', 'success');
    }

    public function destroy($user_id){
        $user = User::findOrFail($user_id);

        if($user->super == 1)
            return redirect(route('dashboard.users.index'))->with('error', trans('admin.you can\'t delete this user'));

        if($user->isVendor())
            return redirect(route('dashboard.users.index'))->with('error', trans('admin.Vendor accounts are managed from the Vendors page.'));

        // Release the unique login identifiers so they can be reused later,
        // while keeping the soft-deleted row for the activity history.
        $user->email = null;
        $user->username = 'deleted-user-' . $user->id . '-' . Str::lower(Str::random(8));
        $user->save();

        $user->delete();

        $this->ActivityLogsService->insert([
            'subject_id'      => $user_id,
            'subject_type'    => 'App\Models\User',
            'description'     => 'delete',
            'causer_id'       => auth('user')->user()->id,
            'causer_type'     => 'App\Models\User',
            'properties'      => null,
        ]);

        return redirect()->back()->with('success', trans('admin.success'));
    }

    public function export(Request $request)
    {
        $query = User::where('super', '!=', 1)->whereDoesntHave('vendor');

        if ($request->role) {
            $query->whereRoleIs($request->role);
        }

        $columns = [
            'id' => 'ID',
            'username' => 'Username',
            'name' => 'Name',
            'role' => function($row) {
                return $row->getRole();
            },
            'created_at' => 'Created At',
        ];

        return $this->exportToJSON($query, $columns);
    }


    public function activity_logs($id){
        $user = User::findOrFail($id);

        if($user->isVendor())
            return redirect(route('dashboard.users.index'))->with('error', trans('admin.Vendor accounts are managed from the Vendors page.'));

        return view('Dashboard.users.activity_logs')->with([
            'user' => $user,
        ]);
    }
}