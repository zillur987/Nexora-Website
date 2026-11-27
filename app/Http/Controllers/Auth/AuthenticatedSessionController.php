<?php
namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
class AuthenticatedSessionController extends Controller {
    public function store(Request $request) {
        $credentials = $request->validate(['email'=>['required','email'],'password'=>['required','string']]);
        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email'=>['The provided credentials do not match our records.']]);
        }
        $request->session()->regenerate();
        $user = $request->user()->load('roles:id,name,slug');
        return response()->json(['success'=>true,'message'=>'Signed in successfully.','user'=>$user,'permissions'=>$user->permissionSlugs()]);
    }
    public function destroy(Request $request) {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return response()->json(['success'=>true,'message'=>'Signed out successfully.']);
    }
}
