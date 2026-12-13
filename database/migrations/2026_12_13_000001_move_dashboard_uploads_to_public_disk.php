<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Files uploaded from the dashboard before config/filament.php existed were saved on the private "local" disk,
 * so the site answered 403 for them. Move each one (with its conversions) to the public disk.
 */
return new class extends Migration
{
    public function up(): void
    {
        $from = storage_path('app/private');
        $to = storage_path('app/public');

        DB::table('media')->where('disk', 'local')->orderBy('id')->each(function ($media) use ($from, $to): void {
            $source = $from.DIRECTORY_SEPARATOR.$media->id;
            $target = $to.DIRECTORY_SEPARATOR.$media->id;
            if (File::isDirectory($source)) {
                File::ensureDirectoryExists($to);
                File::isDirectory($target) ? File::copyDirectory($source, $target) : File::moveDirectory($source, $target);
                File::deleteDirectory($source);
            }
            DB::table('media')->where('id', $media->id)->update(['disk' => 'public', 'conversions_disk' => 'public']);
        });
    }
};
