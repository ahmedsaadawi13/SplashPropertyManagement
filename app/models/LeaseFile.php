<?php
// FILE: /app/models/LeaseFile.php

class LeaseFile extends Model
{
    protected $table = 'lease_files';
    protected $timestamps = 'created';
    protected $fillable = array('lease_id', 'file_path', 'original_name', 'mime_type', 'size_bytes', 'uploaded_by_user_id');
}
