<?php
// FILE: /app/helpers/FileUploadHelper.php
// Files live outside the web root in /storage/uploads/{tenant_id}/{category}/YYYY/MM/
// and are only ever served through controllers that check tenant + permissions.

class FileUploadHelper
{
    // Extension is derived from the detected MIME type, never from the client's filename.
    protected static $allowed = array(
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/zip' => 'zip',
    );

    protected static $categories = array('units', 'leases', 'maintenance');

    protected $basePath;
    protected $maxBytes;
    protected $errors = array();
    protected $cliMode;

    // $cliMode lets CLI tests use plain files instead of HTTP uploads; ignored on the web.
    public function __construct($cliMode = false)
    {
        $this->basePath = STORAGE_PATH . '/uploads';
        $this->maxBytes = (int) config('upload_max_bytes', 10485760);
        $this->cliMode = $cliMode && PHP_SAPI === 'cli';
    }

    public function upload($file, $category, $allowedMimes = null)
    {
        $this->errors = array();
        $tenantId = Auth::tenantId();

        if (!$tenantId || !in_array($category, self::$categories, true)) {
            return $this->fail('Invalid upload target.');
        }
        if (!is_array($file) || !isset($file['error']) || is_array($file['error'])) {
            return $this->fail('No file was uploaded.');
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return $this->fail($this->uploadErrorMessage($file['error']));
        }
        if (!$this->cliMode && !is_uploaded_file($file['tmp_name'])) {
            return $this->fail('Invalid upload.');
        }

        $size = (int) filesize($file['tmp_name']);
        if ($size <= 0) {
            return $this->fail('The file is empty.');
        }
        if ($size > $this->maxBytes) {
            return $this->fail('File exceeds the maximum size of ' . self::formatBytes($this->maxBytes) . '.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed = $allowedMimes ? array_intersect_key(self::$allowed, array_flip($allowedMimes)) : self::$allowed;
        if (!isset($allowed[$mime])) {
            return $this->fail('This file type is not allowed.');
        }

        $tenant = new Tenant();
        if (!$tenant->hasStorageFor($tenantId, $size)) {
            return $this->fail('Storage quota exceeded for your plan.');
        }

        $relativeDir = $tenantId . '/' . $category . '/' . gmdate('Y') . '/' . gmdate('m');
        $dir = $this->basePath . '/' . $relativeDir;
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            return $this->fail('Could not create the upload directory.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $target = $dir . '/' . $filename;
        $moved = $this->cliMode ? copy($file['tmp_name'], $target) : move_uploaded_file($file['tmp_name'], $target);
        if (!$moved) {
            return $this->fail('Failed to save the uploaded file.');
        }
        chmod($target, 0640);
        $tenant->addStorage($tenantId, $size);

        $original = preg_replace('/[^\pL\pN._ ()-]/u', '_', basename((string) $file['name']));
        return array(
            'file_path' => $relativeDir . '/' . $filename,
            'original_name' => mb_substr($original !== '' ? $original : $filename, 0, 255),
            'mime_type' => $mime,
            'size_bytes' => $size,
        );
    }

    // Resolves a stored relative path, refusing anything outside the tenant's directory.
    public function fullPath($relativePath, $tenantId)
    {
        $tenantDir = realpath($this->basePath . '/' . (int) $tenantId);
        $full = realpath($this->basePath . '/' . $relativePath);
        if ($tenantDir === false || $full === false || strpos($full, $tenantDir . DIRECTORY_SEPARATOR) !== 0) {
            return null;
        }
        return $full;
    }

    public function delete($relativePath, $tenantId, $sizeBytes)
    {
        $full = $this->fullPath($relativePath, $tenantId);
        if ($full && unlink($full)) {
            $tenant = new Tenant();
            $tenant->addStorage($tenantId, -1 * (int) $sizeBytes);
            return true;
        }
        return false;
    }

    public function getErrors()
    {
        return $this->errors;
    }

    public function firstError()
    {
        return $this->errors ? $this->errors[0] : 'Upload failed.';
    }

    protected function fail($message)
    {
        $this->errors[] = $message;
        return false;
    }

    protected function uploadErrorMessage($code)
    {
        switch ($code) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'The file is too large.';
            case UPLOAD_ERR_PARTIAL:
                return 'The file was only partially uploaded.';
            case UPLOAD_ERR_NO_FILE:
                return 'No file was uploaded.';
            default:
                return 'The upload failed on the server.';
        }
    }

    public static function formatBytes($bytes)
    {
        $units = array('bytes', 'KB', 'MB', 'GB', 'TB');
        $i = 0;
        $bytes = (float) $bytes;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return ($i === 0 ? (int) $bytes : number_format($bytes, 1)) . ' ' . $units[$i];
    }
}
