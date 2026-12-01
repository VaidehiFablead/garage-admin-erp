<?php

namespace App\Http\Controllers\admin;

use App\Models\Module;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class StaffController extends Controller
{
    public function staff_list(Request $request)
    {
        return view('staff/stafflist');
    }
    public function add_staff(Request $request)
    {
        $userLimit = tenant_user_limit();
        if ($userLimit !== null && $userLimit > 0) {
            $staffCount = \App\Models\User::whereIn('role', ['staff', 'Staff'])->where('isDeleted', 0)->count();
            if ($staffCount >= $userLimit) {
                return redirect()->route('staff.list')->with('error', "Staff limit exceeded. Your plan allows only {$userLimit} staff members.");
            }
        }

        $this->ensureJobCardModuleExists();
        $modules = Module::all();
        return view('staff/addstaff',compact('modules'));
    }
    public function edit_staff(Request $request)
    {
        $this->ensureJobCardModuleExists();
        $modules = Module::all();
        // dd($modules);
        return view('staff/editstaff', compact('modules'));
    }
    public function staff_report(Request $request)
    {
        return view('staff/staffreport');
    }
    public function staff_view($id)
    {
        return view('staff.view_staff', ['id' => $id]);
    }

    /**
     * Ensure the Job Card module (ID 16) exists in the modules table for staff permissions.
     */
    private function ensureJobCardModuleExists(): void
    {
        if (!Module::where('module', 'Job Card')->exists()) {
            if (!Module::where('id', 16)->exists()) {
                \DB::table('modules')->insert([
                    'id' => 16,
                    'module' => 'Job Card',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                \DB::table('modules')->insert([
                    'module' => 'Job Card',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
