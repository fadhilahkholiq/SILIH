<?php

namespace App\Http\Controllers\Admin;

use App\Actions\System\CreateBackupArchive;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function download(Request $request, CreateBackupArchive $action): StreamedResponse
    {
        abort_unless($request->user()?->can('backups.manage'), 403);

        $path = $action->execute();

        return Storage::disk('local')->download($path, basename($path), [
            'Content-Type' => 'application/zip',
        ]);
    }
}
