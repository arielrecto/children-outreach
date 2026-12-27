<?php

namespace App\Modules\Students\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class StudentImportRequest extends FormRequest
{
    private const int MAX_BYTES = 5 * 1024 * 1024;

    /**
     * Our limit, or the server's own upload limit when that is lower.
     */
    public static function maxBytes(): int
    {
        return (int) min(self::MAX_BYTES, UploadedFile::getMaxFilesize());
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['file' => ['bail', 'required', 'file', 'max:'.intdiv(self::MAX_BYTES, 1024)]];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        // "uploaded" fails when PHP itself refused the file for its size.
        $tooBig = sprintf('This file is too big. The limit is %s MB.', round(self::maxBytes() / 1024 / 1024, 1));

        return [
            'file.required' => 'Please choose a file.',
            'file.file' => 'Please choose a file.',
            'file.max' => $tooBig,
            'file.uploaded' => $tooBig,
        ];
    }

    public function upload(): UploadedFile
    {
        $file = $this->file('file');
        assert($file instanceof UploadedFile);

        return $file;
    }
}
