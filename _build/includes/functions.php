<?php

/**
 * @param $filename
 *
 * @return string
 */
function getSnippetContent($filename)
{
    if (!is_file($filename)) {
        throw new RuntimeException('Snippet file not found: ' . $filename);
    }
    $file = file_get_contents($filename);
    if ($file === false) {
        throw new RuntimeException('Could not read snippet file: ' . $filename);
    }
    if (!preg_match('#<\?php\s*(.*)#is', $file, $data)) {
        throw new RuntimeException('No PHP block found in snippet file: ' . $filename);
    }

    $content = trim($data[1]);
    if (substr($content, -2) === '?>') {
        $content = rtrim(substr($content, 0, -2));
    }

    return $content;
}


/**
 * Recursive directory remove
 *
 * @param $dir
 */
function rrmdir($dir)
{
    if (is_dir($dir)) {
        $objects = scandir($dir);

        foreach ($objects as $object) {
            if ($object != "." && $object != "..") {
                if (filetype($dir . "/" . $object) == "dir") {
                    rrmdir($dir . "/" . $object);
                } else {
                    unlink($dir . "/" . $object);
                }
            }
        }
        reset($objects);
        rmdir($dir);
    }
}
