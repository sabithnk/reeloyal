<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Services\DocumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DocumentController extends Controller
{
    protected $documentService;

    public function __construct(DocumentService $documentService)
    {
        $this->documentService = $documentService;
    }

    public function index(Request $request)
    {
        $query = Document::query();

        // Apply filters
        if ($request->has('search')) {
            $query->search($request->get('search'));
        }

        if ($request->has('chapter_id')) {
            $query->byChapter($request->get('chapter_id'));
        }

        if ($request->has('type')) {
            $query->byType($request->get('type'));
        }

        if ($request->has('is_public')) {
            $query->where('is_public', $request->get('is_public'));
        }

        // Apply sorting
        $sortField = $request->get('sort_by', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $documents = $query->with(['chapter', 'creator', 'updater'])->paginate($request->get('per_page', 10));

        return response()->json([
            'success' => true,
            'data' => $documents
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'chapter_id' => 'required|exists:chapters,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'file' => 'required|file|max:10240', // 10MB max
            'is_public' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $document = $this->documentService->create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Document uploaded successfully',
            'data' => $document
        ], 201);
    }

    public function show(Document $document)
    {
        return response()->json([
            'success' => true,
            'data' => $document->load(['chapter', 'creator', 'updater'])
        ]);
    }

    public function update(Request $request, Document $document)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'file' => 'sometimes|required|file|max:10240', // 10MB max
            'is_public' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $document = $this->documentService->update($document, $request->all());

        return response()->json([
            'success' => true,
            'message' => 'Document updated successfully',
            'data' => $document
        ]);
    }

    public function destroy(Document $document)
    {
        $this->documentService->delete($document);

        return response()->json([
            'success' => true,
            'message' => 'Document deleted successfully'
        ]);
    }

    public function download(Document $document)
    {
        $download = $this->documentService->download($document);

        if (!$download) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to download this document'
            ], 403);
        }

        return $download;
    }

    public function getDocumentsByChapter($chapterId)
    {
        $documents = $this->documentService->getDocumentsByChapter($chapterId);

        return response()->json([
            'success' => true,
            'data' => $documents
        ]);
    }

    public function getPublicDocuments()
    {
        $documents = $this->documentService->getPublicDocuments();

        return response()->json([
            'success' => true,
            'data' => $documents
        ]);
    }

    public function getDocumentsByType($type)
    {
        $documents = $this->documentService->getDocumentsByType($type);

        return response()->json([
            'success' => true,
            'data' => $documents
        ]);
    }

    public function search(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'query' => 'required|string|min:3'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $documents = $this->documentService->searchDocuments($request->get('query'));

        return response()->json([
            'success' => true,
            'data' => $documents
        ]);
    }
} 