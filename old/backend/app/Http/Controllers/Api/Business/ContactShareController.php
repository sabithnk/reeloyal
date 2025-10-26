<?php

namespace App\Http\Controllers\Api\Business;

use App\Http\Controllers\Controller;
use App\Services\ContactShareService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ContactShareController extends Controller
{
    protected $contactShareService;

    public function __construct(ContactShareService $contactShareService)
    {
        $this->contactShareService = $contactShareService;
        $this->middleware('auth:api');
    }

    /**
     * Receive and process a shared contact
     */
    public function receiveContact(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'vcard_data' => 'required_without:vcard_url|array',
            'vcard_url' => 'required_without:vcard_data|url',
            'vcard_id' => 'nullable|exists:vcards,id'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $result = $this->contactShareService->processReceivedContact(
            $request->all(),
            $request->user()->id
        );

        if (!$result['success']) {
            return response()->json(['error' => $result['error']], 400);
        }

        return response()->json($result);
    }
} 