<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Models\SupportTicket;
use App\Models\TicketMessage;
use App\Models\FAQ;
use App\Models\HelpArticle;
use App\Models\HelpCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SupportController extends BaseController
{
    public function getFAQs(Request $request)
    {
        try {
            $category = $request->input('category');
            $search = $request->input('search');

            $faqs = FAQ::query()
                ->when($category, function ($query) use ($category) {
                    $query->where('category', $category);
                })
                ->when($search, function ($query) use ($search) {
                    $query->where(function ($q) use ($search) {
                        $q->where('question', 'like', "%{$search}%")
                            ->orWhere('answer', 'like', "%{$search}%");
                    });
                })
                ->orderBy('order')
                ->get()
                ->groupBy('category');

            return $this->sendResponse(
                $faqs,
                'FAQs retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving FAQs: ' . $e->getMessage());
        }
    }

    public function getHelpCategories()
    {
        try {
            $categories = HelpCategory::with(['articles' => function ($query) {
                $query->orderBy('order');
            }])->orderBy('order')->get();

            return $this->sendResponse(
                $categories,
                'Help categories retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving help categories: ' . $e->getMessage());
        }
    }

    public function getHelpArticle($slug)
    {
        try {
            $article = HelpArticle::where('slug', $slug)
                ->with(['category', 'relatedArticles'])
                ->firstOrFail();

            // Increment view count
            $article->increment('views');

            return $this->sendResponse(
                $article,
                'Help article retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving help article: ' . $e->getMessage());
        }
    }

    public function searchHelp(Request $request)
    {
        try {
            $query = $request->input('query');

            $results = HelpArticle::where('title', 'like', "%{$query}%")
                ->orWhere('content', 'like', "%{$query}%")
                ->with('category')
                ->get()
                ->map(function ($article) {
                    return [
                        'id' => $article->id,
                        'title' => $article->title,
                        'slug' => $article->slug,
                        'category' => $article->category->name,
                        'excerpt' => Str::limit(strip_tags($article->content), 150)
                    ];
                });

            return $this->sendResponse(
                $results,
                'Help search results retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error searching help content: ' . $e->getMessage());
        }
    }

    public function createTicket(Request $request)
    {
        try {
            $validated = $request->validate([
                'subject' => 'required|string|max:255',
                'message' => 'required|string',
                'category' => 'required|string|in:technical,account,billing,other',
                'priority' => 'required|string|in:low,medium,high',
                'attachments.*' => 'sometimes|file|max:5120' // 5MB max
            ]);

            $ticket = SupportTicket::create([
                'user_id' => auth()->id(),
                'subject' => $validated['subject'],
                'category' => $validated['category'],
                'priority' => $validated['priority'],
                'status' => 'open'
            ]);

            // Create initial message
            $message = TicketMessage::create([
                'ticket_id' => $ticket->id,
                'user_id' => auth()->id(),
                'message' => $validated['message']
            ]);

            // Handle attachments
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store('ticket-attachments', 'public');
                    $message->attachments()->create([
                        'path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType(),
                        'size' => $file->getSize()
                    ]);
                }
            }

            return $this->sendResponse(
                $ticket->load(['messages', 'messages.attachments']),
                'Support ticket created successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error creating support ticket: ' . $e->getMessage());
        }
    }

    public function getTickets(Request $request)
    {
        try {
            $status = $request->input('status');
            $category = $request->input('category');

            $tickets = SupportTicket::where('user_id', auth()->id())
                ->when($status, function ($query) use ($status) {
                    $query->where('status', $status);
                })
                ->when($category, function ($query) use ($category) {
                    $query->where('category', $category);
                })
                ->with(['messages' => function ($query) {
                    $query->latest()->limit(1);
                }])
                ->latest()
                ->paginate(10);

            return $this->sendResponse(
                $tickets,
                'Support tickets retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving support tickets: ' . $e->getMessage());
        }
    }

    public function getTicket($id)
    {
        try {
            $ticket = SupportTicket::where('user_id', auth()->id())
                ->with(['messages.attachments', 'messages.user'])
                ->findOrFail($id);

            return $this->sendResponse(
                $ticket,
                'Support ticket retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving support ticket: ' . $e->getMessage());
        }
    }

    public function replyToTicket(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'message' => 'required|string',
                'attachments.*' => 'sometimes|file|max:5120' // 5MB max
            ]);

            $ticket = SupportTicket::where('user_id', auth()->id())
                ->findOrFail($id);

            if ($ticket->status === 'closed') {
                return $this->sendError('Cannot reply to a closed ticket');
            }

            $message = TicketMessage::create([
                'ticket_id' => $ticket->id,
                'user_id' => auth()->id(),
                'message' => $validated['message']
            ]);

            // Handle attachments
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store('ticket-attachments', 'public');
                    $message->attachments()->create([
                        'path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType(),
                        'size' => $file->getSize()
                    ]);
                }
            }

            // Update ticket status
            $ticket->update(['status' => 'open']);

            return $this->sendResponse(
                $ticket->load(['messages.attachments', 'messages.user']),
                'Reply added successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error replying to ticket: ' . $e->getMessage());
        }
    }

    public function closeTicket($id)
    {
        try {
            $ticket = SupportTicket::where('user_id', auth()->id())
                ->findOrFail($id);

            $ticket->update(['status' => 'closed']);

            return $this->sendResponse(
                $ticket,
                'Support ticket closed successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error closing support ticket: ' . $e->getMessage());
        }
    }

    public function rateTicket(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'rating' => 'required|integer|between:1,5',
                'feedback' => 'sometimes|string|max:500'
            ]);

            $ticket = SupportTicket::where('user_id', auth()->id())
                ->where('status', 'closed')
                ->findOrFail($id);

            $ticket->update([
                'rating' => $validated['rating'],
                'feedback' => $validated['feedback'] ?? null
            ]);

            return $this->sendResponse(
                $ticket,
                'Ticket rated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error rating ticket: ' . $e->getMessage());
        }
    }
} 