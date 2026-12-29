<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Annonce;
use App\Models\Report;

class AdminController extends Controller
{
    public function dashboard(){
        $users = User::count();

        $activeListings = Annonce::where('status' , 'active')->count();
        $soldListings = Annonce::where('status' , 'sold')->count();

        $activeBoosts = Annonce::where('status', 'active')->where('boosted_until', '>', now())->count();


        $newestMembers = User::latest()->limit(2)->get();
        $newestAnnonces = Annonce::with(['images', 'user', 'category'])->latest()->limit(2)->get();


        return view('adminStats' , compact('users' , 'activeListings' , 'soldListings' , 'activeBoosts' , 'newestMembers' , 'newestAnnonces'));
    }


    public function users(){
        $users = User::latest()->paginate(10);

        return view('adminUsers' , compact('users'));
    }

    public function ban($id){
        $user = User::findOrFail($id);

        abort_if($user->is_admin, 403);
        $user->update([
            'is_banned' => true
        ]);

        return back()->with('status', 'User suspended.');
    }


    public function unban($id){
        $user = User::findOrFail($id);

        abort_if($user->is_admin, 403);
        $user->update([
            'is_banned' => false
        ]);

        return back()->with('status', 'Account restored.');
    }

    public function annonces(){
        $annonces = Annonce::with(['images', 'user', 'category'])->latest()->paginate(10);

        return view('adminAnnonces' , compact('annonces'));
    }

    public function annonceDeactivate($id){
        $annonce = Annonce::findOrFail($id);

        $annonce->update([
            'status' => 'suspended'
        ]);

        return back()->with('status', 'Listing suspended.');
    }

    public function annonceActivate($id){
        $annonce = Annonce::findOrFail($id);

        $annonce->update([
            'status' => 'active'
        ]);

        return back()->with('status', 'Listing restored.');
    }

    public function annonceDelete($id){
        $annonce = Annonce::findOrFail($id);

        $annonce->delete();

        return back()->with('status', 'Listing deleted.');
    }

    public function reports(){
        $reports = Report::with(['user', 'annonce'])->latest()->paginate(10);

        return view('adminReports' , compact('reports'));
    }

    public function resolve($id) {
        $report = Report::findOrFail($id);

        $report->update([
            'status' => 'resolved'
        ]);

        return back()->with('status', 'Report resolved.');
    }
}
