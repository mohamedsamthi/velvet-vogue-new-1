<?php
function loadJson($file) {
    if (!file_exists($file)) {
        if (!file_put_contents($file, '[]')) {
            die('Error: Cannot create orders file.');
        }
    }
    $content = @file_get_contents($file); // Suppress warnings
    if ($content === false) {
        return [];
    }
    $data = json_decode($content, true);
    return is_array($data) ? $data : [];
}
?>