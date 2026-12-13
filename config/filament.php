<?php

/*
 * Only the keys this project changes; the rest comes from Filament's own config.
 * Dashboard uploads must land on the public disk, or the site cannot show them (FILESYSTEM_DISK stays "local" for private files).
 */
return [
    'default_filesystem_disk' => env('FILAMENT_FILESYSTEM_DISK', 'public'),
];
