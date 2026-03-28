<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class NotificationsController extends Controller
{
    /**
     * Display a listing of notifications
     */
    public function index(Request $request): Response
    {
        $notifications = Notification::orderBy('active', 'DESC')
            ->orderBy('id', 'DESC')
            ->paginate(10);
        return Inertia::render('Notifications/Index', ['notification_list' => $notifications]);
    }

    /**
     * Show the form for creating a new notification
     */
    public function create(Request $request): Response
    {
        return Inertia::render('Notifications/Create');
    }

    /**
     * Show the form for editing a notification
     */
    public function edit(Request $request, $id = null)
    {
        $notification = Notification::find($id);

        if ($notification == null) {
            return redirect()->route('notifications.index');
        }

        return Inertia::render('Notifications/Edit', [
            'notification' => $notification
        ]);
    }

    /**
     * Store a newly created notification
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'text_en' => 'required|string|max:500',
            'text_es' => 'required|string|max:500',
            'active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $notification = new Notification();
        $notification->text_en = $request->text_en;
        $notification->text_es = $request->text_es;
        $notification->active = $request->active ?? true;

        if ($notification->save()) {
            return response()->json([
                'success' => true,
                'message' => 'Notification created successfully.',
                'notification' => $notification,
            ]);
        }

        return response()->json([
            'success' => false,
            'errors' => 'Notification creation failed'
        ], 422);
    }

    /**
     * Update the specified notification
     */
    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer|exists:notifications,id',
            'text_en' => 'required|string|max:500',
            'text_es' => 'required|string|max:500',
            'active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $notification = Notification::find($request->id);
        if ($notification == null) {
            return response()->json([
                'success' => false,
                'errors' => 'Notification not found'
            ], 422);
        }

        $notification->text_en = $request->text_en;
        $notification->text_es = $request->text_es;
        $notification->active = $request->active ?? true;

        if ($notification->save()) {
            return response()->json([
                'success' => true,
                'message' => 'Notification updated successfully.',
                'notification' => $notification,
            ]);
        }

        return response()->json([
            'success' => false,
            'errors' => 'Notification update failed'
        ], 422);
    }

    /**
     * Delete the specified notification
     */
    public function delete(Request $request, $id = null)
    {
        try {
            $notification = Notification::find($id);
            
            if ($notification == null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Notification not found'
                ], 404);
            }

            $notification->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Notification deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting notification: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Search notifications
     */
    public function search(Request $request)
    {
        $page = $request->page ?? 1;
        $search = $request->search ?? '';
        
        $notifications = Notification::where(function($query) use ($search) {
                $query->where('text_en', 'LIKE', '%' . $search . '%')
                      ->orWhere('text_es', 'LIKE', '%' . $search . '%');
            })
            ->orderBy('active', 'DESC')
            ->orderBy('id', 'DESC')
            ->paginate(10, ['*'], 'page', $page);
            
        return response()->json(['notification_list' => $notifications]);
    }

    /**
     * Toggle active status
     */
    public function toggleActive(Request $request)
    {
        $notification_id = $request->notification_id;
        $notification = Notification::find($notification_id);
        
        if ($notification) {
            $notification->active = !$notification->active;
        } else {
            return response()->json(['success' => false, 'message' => 'Notification not found']);
        }
        
        if ($notification->save()) {
            return response()->json(['success' => true, 'message' => 'Update successful.']);
        } else {
            return response()->json(['success' => false, 'message' => 'Update error.']);
        }
    }
}
