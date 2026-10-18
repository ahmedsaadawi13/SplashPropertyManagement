<?php
// FILE: /app/models/UnitFile.php

class UnitFile extends Model
{
    protected $table = 'unit_files';
    protected $timestamps = 'created';
    protected $fillable = array('unit_id', 'file_path', 'original_name', 'mime_type', 'size_bytes', 'uploaded_by_user_id');
}
