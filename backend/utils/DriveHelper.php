<?php
// backend/utils/DriveHelper.php

class DriveHelper
{
    /**
     * Convert a standard Google Drive sharing link into a direct download link.
     */
    public static function getDownloadUrl($url)
    {
        // Extract ID from different formats
        if (preg_match('/\/d\/(.*?)\//', $url, $matches)) {
            $fileId = $matches[1];
        } elseif (preg_match('/id=([^&]+)/', $url, $matches)) {
            $fileId = $matches[1];
        } else {
            return $url;
        }

        return "https://drive.google.com/uc?export=download&id=" . $fileId . "&confirm=t";
    }
}
?>