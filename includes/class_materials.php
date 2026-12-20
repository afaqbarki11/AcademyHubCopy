<?php

function class_materials_storage_directory(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'class_materials';
}

function class_materials_allowed_extensions(): array
{
    return ['pdf', 'doc', 'docx', 'txt', 'rtf', 'cs', 'c', 'cpp', 'h', 'java', 'py'];
}

function class_materials_mime_is_allowed(string $extension, string $mime_type): bool
{
    if ($extension === 'pdf') {
        return $mime_type === 'application/pdf';
    }

    if ($extension === 'doc') {
        return in_array($mime_type, ['application/msword', 'application/x-ole-storage'], true);
    }

    if ($extension === 'docx') {
        return in_array($mime_type, [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/x-zip',
        ], true);
    }

    if ($extension === 'rtf') {
        return in_array($mime_type, ['application/rtf', 'text/rtf', 'text/plain'], true);
    }

    if ($extension === 'txt') {
        return $mime_type === 'text/plain';
    }

    if (in_array($extension, ['cs', 'c', 'cpp', 'h', 'java', 'py'], true)) {
        return $mime_type === 'text/plain'
            || strpos($mime_type, 'text/x-') === 0
            || in_array($mime_type, ['application/x-csharp', 'application/x-python-code'], true);
    }

    return false;
}

function class_materials_stored_name_is_valid(string $file_name): bool
{
    $extensions = implode('|', array_map('preg_quote', class_materials_allowed_extensions()));
    return preg_match('/\A[a-f0-9]{32}\.(?:' . $extensions . ')\z/i', $file_name) === 1;
}
