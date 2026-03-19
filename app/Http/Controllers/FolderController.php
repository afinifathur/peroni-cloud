<?php

namespace App\Http\Controllers;

use App\Models\Folder;
use Illuminate\Http\Request;

class FolderController extends Controller
{
    public function index()
    {
        $query = Folder::withCount('photos');
        $user = auth()->user();

        if ($user->isGlobalAdmin()) {
            // lihat semua folder
        } elseif ($user->isHRAdmin()) {
            // managerhr: lihat folder milik adminhr dan admink3
            $hrK3UserIds = \App\Models\User::whereIn('role', ['adminhr', 'admink3'])->pluck('id');
            $query->whereIn('user_id', $hrK3UserIds);
        } else {
            $query->where('user_id', auth()->id());
        }

        $folders = $query->orderBy('name')->get();

        return view('folders.index', compact('folders'));
    }

    public function create()
    {
        return view('folders.create');
    }

    public function show(Folder $folder)
    {
        $user = auth()->user();

        // Role-based access control
        $isHRAdminFolder = $user->isHRAdmin() && in_array(
            optional($folder->user)->role,
            ['adminhr', 'admink3']
        );

        if (!$user->isGlobalAdmin() && !$isHRAdminFolder && $folder->user_id !== auth()->id()) {
            abort(403);
        }

        $photos = $folder->photos()->orderBy('photo_date', 'desc')->get();

        return view('folders.show', compact('folder', 'photos'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $name = $request->name;
        $originalName = $name;
        $counter = 1;

        // Check for duplicates for the current user (Hardening)
        while (Folder::where('name', $name)->where('user_id', auth()->id())->exists()) {
            $counter++;
            $name = $originalName . '_' . $counter;
        }

        $folder = Folder::create([
            'name' => $name,
            'user_id' => auth()->id(),
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'folder' => $folder
            ]);
        }

        if ($request->filled('redirect')) {
            return redirect($request->redirect)->with('status', 'folder-created');
        }

        return redirect()->route('folders.index')->with('status', 'folder-created');
    }

    public function update(Request $request, Folder $folder)
    {
        $user = auth()->user();

        $isHRAdminFolder = $user->isHRAdmin() && in_array(
            optional($folder->user)->role,
            ['adminhr', 'admink3']
        );

        if ($folder->user_id !== auth()->id() && !$user->isGlobalAdmin() && !$isHRAdminFolder) {
            abort(403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $folder->update([
            'name' => $request->name
        ]);

        return redirect()->back()->with('status', 'folder-updated');
    }

    public function destroy(Folder $folder)
    {
        $user = auth()->user();

        $isHRAdminFolder = $user->isHRAdmin() && in_array(
            optional($folder->user)->role,
            ['adminhr', 'admink3']
        );

        if ($folder->user_id !== auth()->id() && !$user->isGlobalAdmin() && !$isHRAdminFolder) {
            abort(403);
        }

        // Folder will be deleted, associated photos will have folder_id set to NULL automatically
        $folder->photos()->update(['folder_id' => null]);
        $folder->delete();

        return redirect()->route('folders.index')->with('status', 'folder-deleted');
    }
}
