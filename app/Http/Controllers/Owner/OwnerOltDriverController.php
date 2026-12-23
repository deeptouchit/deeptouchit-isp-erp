<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class OwnerOltDriverController extends Controller
{
    public function index()
    {
        return view('owner.olt-drivers.index', ['drivers' => collect()]);
    }

    public function create()
    {
        return view('owner.olt-drivers.create');
    }

    public function store(Request $request)
    {
        return back()->with('info', 'OLT Driver Registry database structure will be connected in the next phase. No record was saved.');
    }

    public function show(int $driver)
    {
        return view('owner.olt-drivers.show', ['driver' => $driver]);
    }

    public function edit(int $driver)
    {
        return view('owner.olt-drivers.edit', ['driver' => $driver]);
    }

    public function update(Request $request, int $driver)
    {
        return back()->with('info', 'OLT Driver Registry database structure will be connected in the next phase. No record was updated.');
    }

    public function destroy(int $driver)
    {
        return back()->with('info', 'OLT Driver Registry database structure will be connected in the next phase. No record was deleted.');
    }
}
