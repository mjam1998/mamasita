<?php

namespace App\Http\Controllers;

use App\Models\MamaInformation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MamaDocumentController extends Controller
{
    public function viewDocument(Request $request, MamaInformation $mamaInformation, string $type)
    {

        abort_unless(in_array($type, ['national_card_file', 'education_file'], true), 404);
        $user = $request->user();
        abort_unless($user->id === $mamaInformation->user_id || $user->hasRole('super-admin'), 403);

        $fileName = $mamaInformation->$type;
        $path = 'mamas/documents/'.$fileName;
        abort_unless($fileName && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
