<?php

namespace App\Services\Rating;

use App\Models\Rating;
use App\Models\RatingEvidence;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

class EvidenceUploadService
{
    protected const ALLOWED_IMAGE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    protected const ALLOWED_VIDEO_MIMES = [
        'video/mp4',
        'video/webm',
        'video/quicktime',
    ];

    protected const MAX_IMAGE_BYTES = 5 * 1024 * 1024; // 5 MB

    protected const MAX_VIDEO_BYTES = 15 * 1024 * 1024; // 15 MB

    /**
     * Validate and process multiple uploaded files for a rating.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array<int, RatingEvidence>
     */
    public function storeRatingEvidence(Rating $rating, User $user, array $files): array
    {
        $createdRecords = [];

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $this->validateFile($file);

            $mimeType = $file->getMimeType() ?: $file->getClientMimeType();
            $isVideo = in_array($mimeType, self::ALLOWED_VIDEO_MIMES, true);
            $evidenceType = $isVideo ? 'video' : 'photo';

            $extension = $file->getClientOriginalExtension() ?: ($isVideo ? 'mp4' : 'jpg');
            // Secure private storage: files are stored on private 'local' disk and accessed only via authorized streaming
            $storedPath = $file->store('rating_evidence/'.$rating->id, 'local');

            $record = RatingEvidence::create([
                'rating_id' => $rating->id,
                'uploaded_by' => $user->id,
                'evidence_type' => $evidenceType,
                'storage_disk' => 'local',
                'storage_path' => $storedPath,
                'original_filename' => substr($file->getClientOriginalName(), 0, 190),
                'mime_type' => $mimeType,
                'file_size' => $file->getSize() ?: 1024,
                'metadata' => [
                    'original_extension' => $extension,
                    'uploaded_at' => now()->toISOString(),
                ],
            ]);

            $createdRecords[] = $record;
        }

        return $createdRecords;
    }

    /**
     * Validate file type and size.
     */
    public function validateFile(UploadedFile $file): void
    {
        $mime = $file->getMimeType() ?: $file->getClientMimeType();
        $isImage = in_array($mime, self::ALLOWED_IMAGE_MIMES, true);
        $isVideo = in_array($mime, self::ALLOWED_VIDEO_MIMES, true);

        if (! $isImage && ! $isVideo) {
            throw ValidationException::withMessages([
                'evidence' => ["The file {$file->getClientOriginalName()} is not a supported format. Please upload JPG, PNG, WEBP images or MP4 video."],
            ]);
        }

        $size = $file->getSize();
        if ($isImage && $size > self::MAX_IMAGE_BYTES) {
            throw ValidationException::withMessages([
                'evidence' => ["The image {$file->getClientOriginalName()} exceeds the maximum allowed size of 5 MB."],
            ]);
        }

        if ($isVideo && $size > self::MAX_VIDEO_BYTES) {
            throw ValidationException::withMessages([
                'evidence' => ["The video {$file->getClientOriginalName()} exceeds the maximum allowed size of 15 MB."],
            ]);
        }
    }
}
