<?php

namespace App\Services;

use App\Models\Document;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentService extends BaseService
{
    protected $model = Document::class;

    public function create(array $data)
    {
        $data['uuid'] = (string) Str::uuid();
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        if (isset($data['file'])) {
            $fileData = $this->handleFileUpload($data['file']);
            $data = array_merge($data, $fileData);
        }

        return Document::create($data);
    }

    public function update(Document $document, array $data)
    {
        $data['updated_by'] = auth()->id();

        if (isset($data['file'])) {
            // Delete old file
            if ($document->file_path) {
                Storage::delete($document->file_path);
            }

            $fileData = $this->handleFileUpload($data['file']);
            $data = array_merge($data, $fileData);
        }

        $document->update($data);
        return $document;
    }

    public function delete(Document $document)
    {
        if ($document->file_path) {
            Storage::delete($document->file_path);
        }
        return $document->delete();
    }

    public function download(Document $document)
    {
        if (!$document->is_public && !auth()->user()->isChapterMember($document->chapter_id)) {
            return false;
        }

        $document->incrementDownloadCount();
        return Storage::download($document->file_path, $document->name);
    }

    public function getDocumentsByChapter($chapterId)
    {
        return Document::byChapter($chapterId)->with(['creator', 'updater'])->get();
    }

    public function getPublicDocuments()
    {
        return Document::public()->with(['chapter', 'creator'])->get();
    }

    public function getDocumentsByType($type)
    {
        return Document::byType($type)->with(['chapter', 'creator'])->get();
    }

    public function searchDocuments($query)
    {
        return Document::search($query)->with(['chapter', 'creator'])->get();
    }

    protected function handleFileUpload(UploadedFile $file)
    {
        $extension = $file->getClientOriginalExtension();
        $fileName = Str::random(40) . '.' . $extension;
        $path = $file->storeAs('documents', $fileName, 'public');

        return [
            'file_path' => $path,
            'file_type' => $extension,
            'file_size' => $file->getSize()
        ];
    }
} 