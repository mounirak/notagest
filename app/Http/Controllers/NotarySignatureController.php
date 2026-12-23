<?php

namespace App\Http\Controllers;

use App\Models\NotarySignature;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NotarySignatureController extends Controller
{
    public function edit(Request $request)
    {
        $signature = NotarySignature::find($request->user()->id);

        return response()->view('profile.signature', compact('signature'))->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'signature_image' => [
                'required', 'file', 'mimetypes:image/jpeg', 'max:1024', 'dimensions:max_width=1200,max_height=500',
            ],
        ], [
            'signature_image.mimetypes' => __('actes.signature_image_error'),
            'signature_image.dimensions' => __('actes.signature_image_error'),
            'signature_image.max' => __('actes.signature_image_error'),
        ]);

        NotarySignature::query()->upsert([[
            'user_id' => $request->user()->id,
            'version' => (string) Str::uuid(),
            'jpeg_base64' => base64_encode($data['signature_image']->get()),
        ]], ['user_id'], ['version', 'jpeg_base64']);

        return back()->with('success', __('actes.profile_signature_saved'));
    }

    public function destroy(Request $request)
    {
        NotarySignature::whereKey($request->user()->id)->delete();

        return back()->with('success', __('actes.profile_signature_removed'));
    }
}
