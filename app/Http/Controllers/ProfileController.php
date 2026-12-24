<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
class ProfileController extends Controller {
    public function edit() { return view('profile.edit',['user'=>auth()->user()]); }
    public function update(Request $request) {
        $data=$request->validate([
            'name'=>['required','string','max:100'],
            'business_name'=>['nullable','string','max:150'],
            'business_address'=>['nullable','string','max:500'],
            'business_phone'=>['nullable','string','max:30'],
            'logo'=>['nullable','image','mimes:png,jpg,jpeg,webp','max:2048'],
        ]);
        $user=$request->user();
        if ($request->hasFile('logo')) {
            if ($user->logo_path) Storage::disk('public')->delete($user->logo_path);
            $data['logo_path']=$request->file('logo')->store('logos','public');
        }
        unset($data['logo']);
        $user->update($data);
        return back()->with('success','Profil usaha tersimpan.');
    }
}
