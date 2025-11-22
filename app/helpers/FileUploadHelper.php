<?php
// FILE: /app/helpers/FileUploadHelper.php

class FileUploadHelper {
    protected $allowedMimeTypes = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip',
        'text/plain'
    ];

    protected $maxFileSize = 10485760; // 10MB in bytes
    protected $uploadBasePath;
    protected $errors = [];

    public function __construct() {
        $this->uploadBasePath = dirname(__DIR__, 2) . '/storage/uploads';

        if (!file_exists($this->uploadBasePath)) {
            mkdir($this->uploadBasePath, 0755, true);
        }
    }

    public function setAllowedMimeTypes($mimeTypes) {
        $this->allowedMimeTypes = $mimeTypes;
        return $this;
    }

    public function setMaxFileSize($bytes) {
        $this->maxFileSize = $bytes;
        return $this;
    }

    public function upload($file, $subfolder = '') {
        $this->errors = [];

        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            $this->errors[] = 'No file was uploaded';
            return false;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $this->errors[] = $this->getUploadErrorMessage($file['error']);
            return false;
        }

        if ($file['size'] > $this->maxFileSize) {
            $this->errors[] = 'File size exceeds maximum allowed size of ' . $this->formatBytes($this->maxFileSize);
            return false;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $this->allowedMimeTypes)) {
            $this->errors[] = 'File type not allowed';
            return false;
        }

        $tenantId = Session::get('tenant_id');
        $destinationFolder = $this->uploadBasePath . '/' . $tenantId;

        if ($subfolder) {
            $subfolder = preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $subfolder);
            $destinationFolder .= '/' . trim($subfolder, '/');
        }

        if (!file_exists($destinationFolder)) {
            mkdir($destinationFolder, 0755, true);
        }

        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '_' . time() . '.' . $extension;
        $filepath = $destinationFolder . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            $this->errors[] = 'Failed to save uploaded file';
            return false;
        }

        $relativePath = str_replace($this->uploadBasePath . '/', '', $filepath);

        return [
            'file_path' => $relativePath,
            'original_name' => $file['name'],
            'mime_type' => $mimeType,
            'size_bytes' => $file['size'],
            'full_path' => $filepath
        ];
    }

    public function uploadMultiple($files, $subfolder = '') {
        $results = [];

        if (isset($files['tmp_name']) && is_array($files['tmp_name'])) {
            $count = count($files['tmp_name']);

            for ($i = 0; $i < $count; $i++) {
                $file = [
                    'name' => $files['name'][$i],
                    'type' => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error' => $files['error'][$i],
                    'size' => $files['size'][$i]
                ];

                $result = $this->upload($file, $subfolder);
                if ($result) {
                    $results[] = $result;
                }
            }
        }

        return $results;
    }

    public function delete($relativePath) {
        $fullPath = $this->uploadBasePath . '/' . $relativePath;

        $fullPath = realpath($fullPath);
        $basePath = realpath($this->uploadBasePath);

        if (strpos($fullPath, $basePath) !== 0) {
            return false;
        }

        if (file_exists($fullPath)) {
            return unlink($fullPath);
        }

        return false;
    }

    public function getFullPath($relativePath) {
        return $this->uploadBasePath . '/' . $relativePath;
    }

    public function exists($relativePath) {
        $fullPath = $this->getFullPath($relativePath);
        return file_exists($fullPath);
    }

    public function getErrors() {
        return $this->errors;
    }

    protected function getUploadErrorMessage($errorCode) {
        switch ($errorCode) {
            case UPLOAD_ERR_INI_SIZE:
                return 'File exceeds upload_max_filesize directive in php.ini';
            case UPLOAD_ERR_FORM_SIZE:
                return 'File exceeds MAX_FILE_SIZE directive in HTML form';
            case UPLOAD_ERR_PARTIAL:
                return 'File was only partially uploaded';
            case UPLOAD_ERR_NO_FILE:
                return 'No file was uploaded';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Missing temporary folder';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Failed to write file to disk';
            case UPLOAD_ERR_EXTENSION:
                return 'File upload stopped by extension';
            default:
                return 'Unknown upload error';
        }
    }

    protected function formatBytes($bytes) {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        } else {
            return $bytes . ' bytes';
        }
    }
}
