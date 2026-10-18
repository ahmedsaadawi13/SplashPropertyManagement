<?php
// FILE: /app/models/MaintenanceFile.php

class MaintenanceFile extends Model
{
    protected $table = 'maintenance_files';
    protected $timestamps = 'created';
    protected $fillable = array('maintenance_request_id', 'file_path', 'original_name', 'mime_type', 'size_bytes', 'uploaded_by_user_id');
}
