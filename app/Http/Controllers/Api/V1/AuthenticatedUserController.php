<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
class AuthenticatedUserController extends Controller {
    public function show(Request $request) {
        $user=$request->user()->load('roles:id,name,slug');
        return response()->json(['success'=>true,'user'=>$user,'permissions'=>$user->permissionSlugs()]);
    }
}
