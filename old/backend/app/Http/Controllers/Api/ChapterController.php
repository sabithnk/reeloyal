<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ChapterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use App\Models\Chapter;
use App\Models\ChapterMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ChapterController extends Controller
{
    protected $chapterService;

    public function __construct(ChapterService $chapterService)
    {
        $this->chapterService = $chapterService;
        $this->middleware('auth:api');
    }

    /**
     * Display a listing of chapters.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $query = Chapter::query();

        // Apply filters
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->has('business_id')) {
            $query->where('business_id', $request->get('business_id'));
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->get('is_active'));
        }

        // Apply sorting
        $sortField = $request->get('sort_by', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $chapters = $query->with(['business', 'leader', 'members'])->paginate($request->get('per_page', 10));

        return response()->json([
            'success' => true,
            'data' => $chapters
        ]);
    }

    /**
     * Store a newly created chapter.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'business_id' => 'required|exists:businesses,id',
            'leader_id' => 'required|exists:users,id',
            'logo' => 'nullable|image|max:2048',
            'cover_image' => 'nullable|image|max:2048',
            'meeting_schedule' => 'nullable|array',
            'meeting_location' => 'nullable|string|max:255',
            'settings' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $chapter = $this->chapterService->create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Chapter created successfully',
            'data' => $chapter
        ], 201);
    }

    /**
     * Display the specified chapter.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        $chapter = Chapter::with(['members.user', 'wallets'])
            ->findOrFail($id);

        return response()->json(['chapter' => $chapter]);
    }

    /**
     * Update the specified chapter.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $id)
    {
        $chapter = Chapter::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'leader_id' => 'sometimes|required|exists:users,id',
            'logo' => 'nullable|image|max:2048',
            'cover_image' => 'nullable|image|max:2048',
            'meeting_schedule' => 'nullable|array',
            'meeting_location' => 'nullable|string|max:255',
            'settings' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $chapter = $this->chapterService->update($chapter, $request->all());

        return response()->json([
            'success' => true,
            'message' => 'Chapter updated successfully',
            'data' => $chapter
        ]);
    }

    /**
     * Remove the specified chapter.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        $chapter = Chapter::findOrFail($id);

        try {
            DB::beginTransaction();

            // Check if chapter has active members
            if ($chapter->members()->where('status', 'active')->exists()) {
                return response()->json(['error' => 'Cannot delete chapter with active members'], 400);
            }

            // Check if chapter has active wallets
            if ($chapter->wallets()->where('status', 'active')->exists()) {
                return response()->json(['error' => 'Cannot delete chapter with active wallets'], 400);
            }

            $chapter->delete();

            DB::commit();

            return response()->json(['message' => 'Chapter deleted successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error deleting chapter: ' . $e->getMessage()], 500);
        }
    }

    public function activate($id)
    {
        $chapter = $this->chapterService->activate($id);
        return response()->json([
            'message' => 'Chapter activated successfully',
            'chapter' => $chapter
        ]);
    }

    public function deactivate($id)
    {
        $chapter = $this->chapterService->deactivate($id);
        return response()->json([
            'message' => 'Chapter deactivated successfully',
            'chapter' => $chapter
        ]);
    }

    public function getMembers($id)
    {
        $members = $this->chapterService->getMembers($id);
        return response()->json(['members' => $members]);
    }

    public function getLeaders($id)
    {
        $leaders = $this->chapterService->getLeaders($id);
        return response()->json(['leaders' => $leaders]);
    }

    public function getAdmins($id)
    {
        $admins = $this->chapterService->getAdmins($id);
        return response()->json(['admins' => $admins]);
    }

    /**
     * Get chapter members.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function members(Request $request, $id)
    {
        $chapter = Chapter::findOrFail($id);
        
        $query = $chapter->members();

        // Apply filters
        if ($request->has('role')) {
            $query->where('role', $request->role);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Apply sorting
        $sortField = $request->get('sort_by', 'joined_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        // Paginate results
        $perPage = $request->get('per_page', 15);
        $members = $query->with('user')->paginate($perPage);

        return response()->json(['members' => $members]);
    }

    /**
     * Add a member to the chapter.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function addMember(Request $request, $id)
    {
        $chapter = Chapter::findOrFail($id);
        
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'role' => 'required|string|in:member,leader,assistant'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            // Check if user is already a member
            if ($chapter->members()->where('user_id', $request->user_id)->exists()) {
                return response()->json(['error' => 'User is already a member of this chapter'], 400);
            }

            $user = User::findOrFail($request->user_id);
            $this->chapterService->addMember($chapter, $user, $request->role);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Member added successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error adding member: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Remove a member from the chapter.
     *
     * @param  int  $id
     * @param  int  $userId
     * @return \Illuminate\Http\JsonResponse
     */
    public function removeMember($id, $userId)
    {
        $chapter = Chapter::findOrFail($id);
        
        try {
            DB::beginTransaction();

            $result = $chapter->removeMember(User::findOrFail($userId));

            DB::commit();

            return response()->json([
                'message' => 'Member removed successfully',
                'result' => $result
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error removing member: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Promote a chapter member.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @param  int  $userId
     * @return \Illuminate\Http\JsonResponse
     */
    public function promoteMember(Request $request, $id, $userId)
    {
        $chapter = Chapter::findOrFail($id);
        
        $request->validate([
            'role' => ['required', Rule::in(['leader', 'admin'])],
        ]);

        try {
            DB::beginTransaction();

            $member = $chapter->members()->where('user_id', $userId)->firstOrFail();

            if ($request->role === 'leader') {
                $result = $chapter->promoteToLeader(User::findOrFail($userId));
            } else {
                $result = $chapter->promoteToAdmin(User::findOrFail($userId));
            }

            DB::commit();

            return response()->json([
                'message' => 'Member promoted successfully',
                'result' => $result
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error promoting member: ' . $e->getMessage()], 500);
        }
    }

    public function getMemberCount($id)
    {
        $count = $this->chapterService->getMemberCount($id);
        return response()->json(['count' => $count]);
    }

    public function getActiveMemberCount($id)
    {
        $count = $this->chapterService->getActiveMemberCount($id);
        return response()->json(['count' => $count]);
    }

    public function updateMemberRole(Request $request, Chapter $chapter)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'role' => 'required|string|in:member,leader,assistant'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::findOrFail($request->get('user_id'));
        $this->chapterService->updateMemberRole($chapter, $user, $request->get('role'));

        return response()->json([
            'success' => true,
            'message' => 'Member role updated successfully'
        ]);
    }

    public function updateSettings(Request $request, Chapter $chapter)
    {
        $validator = Validator::make($request->all(), [
            'settings' => 'required|array'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $this->chapterService->updateSettings($chapter, $request->get('settings'));

        return response()->json([
            'success' => true,
            'message' => 'Chapter settings updated successfully'
        ]);
    }

    public function getActiveChapters()
    {
        $chapters = $this->chapterService->getActiveChapters();

        return response()->json([
            'success' => true,
            'data' => $chapters
        ]);
    }

    public function getChaptersByBusiness(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'business_id' => 'required|exists:businesses,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $chapters = $this->chapterService->getChaptersByBusiness($request->get('business_id'));

        return response()->json([
            'success' => true,
            'data' => $chapters
        ]);
    }
} 