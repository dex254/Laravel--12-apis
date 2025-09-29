<?php

namespace App\Http\Controllers;

use App\Models\Api;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ApiController extends Controller
{
    //
    public function apilogin()
    {
        return view('API.login'); // Assuming 'Admin.login' is the name of your login page view
    }
      public function apiDashboard(Request $request)
    {
        // Get the currently authenticated staff member
        $api = Auth::guard('api')->user();




        // Apply filtering logic

        return view('API.Dashboard', compact('api'));// Example: Load Admin dashboard view

    }
    public function signup()
    {
        return view('API.Register'); // Assuming 'Admin.login' is the name of your login page view
    }
}
