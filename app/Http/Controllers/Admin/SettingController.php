<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Setting;

class SettingController extends Controller
{
    /**
     * Codes edited on the dedicated Social media admin page.
     *
     * @see \App\Http\Controllers\Admin\SocialMediaController
     */
    private static function socialSettingCodes(): array
    {
        return array_merge(SocialMediaController::CODES, [
            'awards_banner_title',
            'awards_section_heading',
        ]);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        return view('admin.settings.form')->with([
            'settings' => Setting::where('status', 1)
                ->whereNotIn('code', self::socialSettingCodes())
                ->get(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        // Price settings must be non-negative numbers. GYRA price may be blank (= GYRA pricing off).
        $request->validate([
            'adult_fee' => 'sometimes|required|numeric|min:0|max:100000',
            'gyra_affiliated_price' => 'sometimes|nullable|numeric|min:0|max:100000',
        ], [
            'adult_fee.required' => 'Accompanying Adult Fee is required.',
            'adult_fee.numeric' => 'Accompanying Adult Fee must be a number.',
            'adult_fee.min' => 'Accompanying Adult Fee cannot be negative.',
            'gyra_affiliated_price.numeric' => 'GYRA Affiliated Price must be a number.',
            'gyra_affiliated_price.min' => 'GYRA Affiliated Price cannot be negative.',
        ]);

        foreach ($request->except(['_token', 'platform']) as $key => $row) {
            Setting::where('code', $key)->update(['value' => $row]);
        }

        return redirect()->route('admin.settings.index')->with(['success_message' => 'Settings Updated Successfully']);

    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Setting  $setting
     * @return \Illuminate\Http\Response
     */
    public function show(Setting $setting)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Setting  $setting
     * @return \Illuminate\Http\Response
     */
    public function edit(Setting $setting)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Setting  $setting
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Setting $setting)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Setting  $setting
     * @return \Illuminate\Http\Response
     */
    public function destroy(Setting $setting)
    {
        //
    }
    

}
