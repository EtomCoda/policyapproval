<?php
// Define the directory to correct permissions
$targetDir = __DIR__; // Change this to the desired directory

/**
 * Recursively set file and folder permissions
 *
 * @param string $dir The directory path to process
 */
function setPermissions($dir) {
    // Check if the directory exists
    if (!is_dir($dir)) {
        echo "The specified path is not a directory: $dir\n";
        return;
    }

    // Open the directory
    $items = scandir($dir);
    foreach ($items as $item) {
        // Skip the current and parent directory pointers
        if ($item === '.' || $item === '..') {
            continue;
        }

        $path = $dir . DIRECTORY_SEPARATOR . $item;

        // Check if it's a directory or file
        if (is_dir($path)) {
            // Set directory permissions to 0755
            chmod($path, 0755);
            echo "Directory permissions set to 0755: $path\n";

            // Recursively process the sub-directory
            setPermissions($path);
        } elseif (is_file($path)) {
            // Set file permissions to 0644
            chmod($path, 0644);
            echo "File permissions set to 0644: $path\n";
        }
    }
}

// Execute the function on the target directory
setPermissions($targetDir);
