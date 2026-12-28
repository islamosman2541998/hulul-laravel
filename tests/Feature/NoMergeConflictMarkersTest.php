<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class NoMergeConflictMarkersTest extends TestCase
{
    /** A half-resolved merge would print its markers on the live site, as it once did on the home work section. */
    public function test_source_files_have_no_merge_conflict_markers(): void
    {
        $found = [];
        foreach (['app', 'config', 'database', 'lang', 'resources', 'routes', 'public/assets/css', 'public/assets/js'] as $dir) {
            foreach (File::allFiles(base_path($dir)) as $file) {
                if (preg_match('/^(?:<{7} |>{7} )/m', $file->getContents())) {
                    $found[] = $dir.'/'.$file->getRelativePathname();
                }
            }
        }

        $this->assertSame([], $found, 'Merge conflict markers left in: '.implode(', ', $found));
    }
}
