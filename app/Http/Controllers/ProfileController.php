<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function update(Request $request){
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', \Illuminate\Validation\Rule::unique('users')->ignore($request->user())],
        ]);

        $user = auth()->user();

        $user->update($validated);

        return back()->with('status', 'Profile saved.');
    }
    
    public function updatePassword(Request $request){
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'new_password' => ['required' ,'confirmed'],
        ]);

        $user = auth()->user();

        $user->update([
            'password' => $validated['new_password'],
        ]);

        return back()->with('status', 'Password updated.');
    }
}
