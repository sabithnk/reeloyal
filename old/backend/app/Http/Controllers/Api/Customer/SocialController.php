<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Http\Resources\UserResource;
use App\Http\Resources\PostResource;
use App\Http\Resources\CommentResource;
use App\Models\User;
use App\Models\Post;
use App\Models\Comment;
use App\Models\Like;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SocialController extends BaseController
{
    public function follow(Request $request, User $user)
    {
        try {
            $follower = $request->user();

            if ($follower->id === $user->id) {
                return $this->sendError('You cannot follow yourself.');
            }

            if ($follower->isFollowing($user)) {
                return $this->sendError('You are already following this user.');
            }

            DB::beginTransaction();

            try {
                $follower->follow($user);

                // Create notification for the followed user
                $user->notifications()->create([
                    'type' => 'follow',
                    'title' => 'New Follower',
                    'message' => $follower->name . ' started following you',
                    'data' => [
                        'follower_id' => $follower->id,
                        'follower_name' => $follower->name,
                        'follower_avatar' => $follower->avatar,
                    ],
                ]);

                DB::commit();

                return $this->sendResponse(
                    new UserResource($user),
                    'Successfully followed user'
                );
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return $this->sendServerError('Error following user: ' . $e->getMessage());
        }
    }

    public function unfollow(Request $request, User $user)
    {
        try {
            $follower = $request->user();

            if (!$follower->isFollowing($user)) {
                return $this->sendError('You are not following this user.');
            }

            $follower->unfollow($user);

            return $this->sendResponse(
                new UserResource($user),
                'Successfully unfollowed user'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error unfollowing user: ' . $e->getMessage());
        }
    }

    public function followers(Request $request, User $user)
    {
        try {
            $followers = $user->followers()
                ->with(['profile', 'badges'])
                ->paginate(20);

            return $this->sendPaginatedResponse(
                UserResource::collection($followers),
                'Followers retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving followers: ' . $e->getMessage());
        }
    }

    public function following(Request $request, User $user)
    {
        try {
            $following = $user->following()
                ->with(['profile', 'badges'])
                ->paginate(20);

            return $this->sendPaginatedResponse(
                UserResource::collection($following),
                'Following retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving following: ' . $e->getMessage());
        }
    }

    public function feed(Request $request)
    {
        try {
            $user = $request->user();
            $followingIds = $user->following()->pluck('users.id');
            $followingIds[] = $user->id;

            $posts = Post::whereIn('user_id', $followingIds)
                ->with(['user', 'likes', 'comments', 'media'])
                ->latest()
                ->paginate(20);

            return $this->sendPaginatedResponse(
                PostResource::collection($posts),
                'Feed retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving feed: ' . $e->getMessage());
        }
    }

    public function createPost(Request $request)
    {
        try {
            $validated = $request->validate([
                'content' => 'required|string|max:1000',
                'media' => 'nullable|array',
                'media.*' => 'required|image|max:5120',
                'visibility' => 'required|string|in:public,followers,private',
                'location' => 'nullable|string',
                'tags' => 'nullable|array',
                'tags.*' => 'string',
            ]);

            DB::beginTransaction();

            try {
                $post = $request->user()->posts()->create([
                    'content' => $validated['content'],
                    'visibility' => $validated['visibility'],
                    'location' => $validated['location'],
                ]);

                if (isset($validated['media'])) {
                    foreach ($validated['media'] as $media) {
                        $path = $media->store('posts', 'public');
                        $post->media()->create(['path' => $path]);
                    }
                }

                if (isset($validated['tags'])) {
                    $post->tags()->sync($validated['tags']);
                }

                DB::commit();

                return $this->sendResponse(
                    new PostResource($post->load(['user', 'media', 'tags'])),
                    'Post created successfully'
                );
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return $this->sendServerError('Error creating post: ' . $e->getMessage());
        }
    }

    public function likePost(Request $request, Post $post)
    {
        try {
            $user = $request->user();

            if ($user->hasLiked($post)) {
                return $this->sendError('You have already liked this post.');
            }

            DB::beginTransaction();

            try {
                $user->like($post);

                // Create notification for post owner
                if ($post->user_id !== $user->id) {
                    $post->user->notifications()->create([
                        'type' => 'like',
                        'title' => 'New Like',
                        'message' => $user->name . ' liked your post',
                        'data' => [
                            'post_id' => $post->id,
                            'liker_id' => $user->id,
                            'liker_name' => $user->name,
                        ],
                    ]);
                }

                DB::commit();

                return $this->sendResponse(
                    new PostResource($post->fresh()),
                    'Post liked successfully'
                );
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return $this->sendServerError('Error liking post: ' . $e->getMessage());
        }
    }

    public function unlikePost(Request $request, Post $post)
    {
        try {
            $user = $request->user();

            if (!$user->hasLiked($post)) {
                return $this->sendError('You have not liked this post.');
            }

            $user->unlike($post);

            return $this->sendResponse(
                new PostResource($post->fresh()),
                'Post unliked successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error unliking post: ' . $e->getMessage());
        }
    }

    public function comment(Request $request, Post $post)
    {
        try {
            $validated = $request->validate([
                'content' => 'required|string|max:500',
                'parent_id' => 'nullable|exists:comments,id',
            ]);

            DB::beginTransaction();

            try {
                $comment = $post->comments()->create([
                    'user_id' => $request->user()->id,
                    'content' => $validated['content'],
                    'parent_id' => $validated['parent_id'] ?? null,
                ]);

                // Create notification for post owner
                if ($post->user_id !== $request->user()->id) {
                    $post->user->notifications()->create([
                        'type' => 'comment',
                        'title' => 'New Comment',
                        'message' => $request->user()->name . ' commented on your post',
                        'data' => [
                            'post_id' => $post->id,
                            'comment_id' => $comment->id,
                            'commenter_id' => $request->user()->id,
                            'commenter_name' => $request->user()->name,
                        ],
                    ]);
                }

                DB::commit();

                return $this->sendResponse(
                    new CommentResource($comment->load('user')),
                    'Comment added successfully'
                );
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return $this->sendServerError('Error adding comment: ' . $e->getMessage());
        }
    }

    public function deleteComment(Request $request, Comment $comment)
    {
        try {
            if ($comment->user_id !== $request->user()->id) {
                return $this->sendError('You can only delete your own comments.');
            }

            $comment->delete();

            return $this->sendResponse(
                null,
                'Comment deleted successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error deleting comment: ' . $e->getMessage());
        }
    }

    public function sharePost(Request $request, Post $post)
    {
        try {
            $user = $request->user();

            if ($post->visibility === 'private' && $post->user_id !== $user->id) {
                return $this->sendError('This post is private and cannot be shared.');
            }

            DB::beginTransaction();

            try {
                $sharedPost = $user->posts()->create([
                    'content' => $post->content,
                    'visibility' => 'public',
                    'original_post_id' => $post->id,
                ]);

                // Copy media from original post
                foreach ($post->media as $media) {
                    $sharedPost->media()->create(['path' => $media->path]);
                }

                // Create notification for original post owner
                if ($post->user_id !== $user->id) {
                    $post->user->notifications()->create([
                        'type' => 'share',
                        'title' => 'Post Shared',
                        'message' => $user->name . ' shared your post',
                        'data' => [
                            'post_id' => $post->id,
                            'shared_by_id' => $user->id,
                            'shared_by_name' => $user->name,
                        ],
                    ]);
                }

                DB::commit();

                return $this->sendResponse(
                    new PostResource($sharedPost->load(['user', 'media'])),
                    'Post shared successfully'
                );
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return $this->sendServerError('Error sharing post: ' . $e->getMessage());
        }
    }
} 