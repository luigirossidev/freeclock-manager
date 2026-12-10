<?php

namespace App\Http\Controllers;

use App\Models\FirmwareFile;
use App\Support\Locales;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ApiFWController extends Controller
{
    // Controlla la versione del firmware in base al device code, restituisce la versione più alta
    public function version(Request $request, $mobile = false)
    {
        app()->setLocale(Locales::resolve($request->get('lang')));

        // Controlla se il device code è presente
        if (! $request->has('device') || $request->device == null) {
            return response('Invalid Request');
        }

        // Cerca il rilascio pubblicato più recente che ha un file per il device code
        $file = FirmwareFile::latestPublishedFor($request->device);

        if ($file == null) {
            return response('No firmware found');
        }

        if ($mobile) {
            return response()->json([
                'latest' => $file->release->version,
                'notes' => $file->release->notes,
            ]);
        } else {
            // ritorna la versione del firmware in formato HTML anziché JSON
            return response($file->release->version);
        }
    }

    // Restituisce il firmware in base al device code
    public function download(Request $request)
    {
        if (! $request->has('device') || $request->device == null) {
            return response('Invalid Request');
        }

        $file = FirmwareFile::latestPublishedFor($request->device);

        if ($file == null) {
            return response('No firmware found');
        }

        $filePath = Storage::disk('public')->path($file->bin_file);
        $fileSize = filesize($filePath);
        $fileName = $file->deviceCode->code.'_'.$file->release->version.'.bin';

        return response(file_get_contents($filePath), 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Length' => $fileSize,
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ]);
    }
}
