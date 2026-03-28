<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use App\Models\VideoFile;
use App\Models\Video;
use App\Models\Series;
use App\Models\Season;
use App\Models\Star;
use App\Models\Genre;
use App\Models\Country;
use App\Models\LiveTv;
use App\Models\LiveTvStream;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use DateTime;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use Laravel\SerializableClosure\Serializers\Native;

class ChannelsController extends Controller
{
    /**
     * customer list
     */
    public function index(Request $request): Response
    {
        $channels = LiveTv::with('streams')
            ->orderBy('publication', 'DESC')
            ->orderBy('live_tv_id', 'DESC')
            ->paginate(10, ['*'], 'page', 1);
        return Inertia::render('Channels/Index', ['channel_list' => $channels]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Channels/Create');
    }

    public function edit(Request $request, $id = null)
    {
        $channel = LiveTv::with('streams')->find($id);

        if ($channel == null) {
            return redirect()->route('channels.index');
        }

        return Inertia::render('Channels/Edit', [
            'channel' => $channel
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'logo' => 'nullable|string|max:255',
            'category' => 'nullable|string|max:20',
            'quality' => 'nullable|string',
            'url' => 'required|string',
            'status' => 'bool'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $channel = new LiveTv();
        $channel->name = $request->name;
        $channel->logo = $request->logo;
        $channel->category_id = $request->category;
        $channel->publication = $request->status ? 1 : 0;
        if ($channel->save()) {
            $stream = new LiveTvStream();
            $stream->live_tv_id = $channel->live_tv_id;
            $stream->quality = $request->quality;
            $stream->url = $request->url;
            if ($stream->save()) return response()->json([
                'success' => true,
                'message' => 'Channel created successfully.',
                'channel' => $channel,
            ]);
        }
        return response()->json([
            'success' => false,
            'errors' => 'Channel Create failed'
        ], 422);
    }

    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'logo' => 'nullable|string|max:255',
            'category' => 'nullable|string|max:20',
            'quality' => 'nullable|string',
            'url' => 'required|string',
            'status' => 'bool'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $channel = LiveTv::find($request->id);
        if ($channel == null) return response()->json([
            'success' => false,
            'errors' => 'Channel not found'
        ], 422);
        $channel->name = $request->name;
        $channel->logo = $request->logo;
        $channel->category_id = $request->category;
        $channel->publication = $request->status ? 1 : 0;
        if ($channel->save()) {
            $stream = LiveTvStream::where('live_tv_id', $channel->live_tv_id)->first();
            if ($stream == null) {
                $stream = new LiveTvStream();
                $stream->live_tv_id = $channel->live_tv_id;
            }
            $stream->quality = $request->quality;
            $stream->url = $request->url;
            if ($stream->save()) return response()->json([
                'success' => true,
                'message' => 'Channel update successfully.',
                'channel' => $channel,
            ]);
        }
        return response()->json([
            'success' => false,
            'errors' => 'Channel update failed'
        ], 422);
    }

    public function delete(Request $request, $id = null)
    {
        try {
            $channel = LiveTv::find($id);
            LiveTvStream::where('live_tv_id', $id)->delete();
            $channel->delete();
            return response()->json([
                'success' => true,
                'message' => 'Channel deleted successfully'
            ]);
        } catch (ModelNotFoundException $e) {
            return redirect()->route('channels.index')
                ->with('error', 'Channel not found.');
        }
    }

    public function bulkDelete(Request $request)
    {
        $ids = $request->ids ?? [];
        if (empty($ids)) {
            return response()->json(['success' => false, 'message' => 'No channels selected'], 422);
        }
        LiveTvStream::whereIn('live_tv_id', $ids)->delete();
        $deleted = LiveTv::whereIn('live_tv_id', $ids)->delete();
        return response()->json([
            'success' => true,
            'message' => "{$deleted} channel(s) deleted successfully"
        ]);
    }

    public function search(Request $request)
    {
        $page = $request->page;
        $search = $request->search;
        $channels = LiveTv::with('streams')
            ->where('name', 'LIKE', '%' . $search . '%')
            ->orderBy('publication', 'DESC')
            ->orderBy('live_tv_id', 'DESC')
            ->paginate(10, ['*'], 'page', $page);
        return response()->json(['channel_list' => $channels]);
    }

    public function publish(Request $request)
    {
        $channel_id = $request->channel_id;
        $channel = LiveTv::find($channel_id);
        if ($channel)
            $channel->publication = !$channel->publication;
        else return response()->json(['success' => false, 'message' => 'Not Found Channel']);
        if ($channel->save()) return response()->json(['success' => true, 'message' => 'Update successful.']);
        else return response()->json(['success' => false, 'message' => 'Update Error.']);
    }

    public function importM3u(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'url' => 'required|url',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $m3uUrl = $request->url;
            $response = Http::timeout(120)->get($m3uUrl);

            if (!$response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to fetch M3U playlist. HTTP ' . $response->status()
                ], 422);
            }

            $content = $response->body();
            $channels = $this->parseM3u($content);

            if (empty($channels)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No channels found in the playlist'
                ], 422);
            }

            $imported = 0;
            $skipped = 0;

            DB::beginTransaction();
            try {
                foreach ($channels as $ch) {
                    // Check if channel with same name already exists
                    $existing = LiveTv::where('name', $ch['name'])->first();
                    if ($existing) {
                        // Update URL if stream exists, else create
                        $stream = LiveTvStream::where('live_tv_id', $existing->live_tv_id)->first();
                        if ($stream) {
                            $stream->url = $ch['url'];
                            $stream->save();
                        } else {
                            LiveTvStream::create([
                                'live_tv_id' => $existing->live_tv_id,
                                'url' => $ch['url'],
                                'quality' => 'HD',
                            ]);
                        }
                        // Update logo if available
                        if (!empty($ch['logo']) && empty($existing->logo)) {
                            $existing->logo = $ch['logo'];
                            $existing->save();
                        }
                        $skipped++;
                        continue;
                    }

                    $channel = LiveTv::create([
                        'name' => $ch['name'],
                        'logo' => $ch['logo'] ?? null,
                        'publication' => 1,
                    ]);

                    LiveTvStream::create([
                        'live_tv_id' => $channel->live_tv_id,
                        'url' => $ch['url'],
                        'quality' => 'HD',
                    ]);

                    $imported++;
                }
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Import failed: ' . $e->getMessage()
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => "Import completed. {$imported} new channels imported, {$skipped} updated.",
                'imported' => $imported,
                'updated' => $skipped,
                'total' => count($channels),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    private function parseM3u(string $content): array
    {
        $channels = [];
        $lines = explode("\n", $content);
        $currentChannel = null;

        foreach ($lines as $line) {
            $line = trim($line);

            if (str_starts_with($line, '#EXTINF:')) {
                $currentChannel = [
                    'name' => '',
                    'logo' => '',
                    'group' => '',
                    'url' => '',
                ];

                // Extract tvg-logo
                if (preg_match('/tvg-logo="([^"]*)"/', $line, $matches)) {
                    $currentChannel['logo'] = $matches[1];
                }

                // Extract group-title
                if (preg_match('/group-title="([^"]*)"/', $line, $matches)) {
                    $currentChannel['group'] = $matches[1];
                }

                // Extract channel name (after the last comma)
                $parts = explode(',', $line);
                $currentChannel['name'] = trim(end($parts));

            } elseif ($currentChannel !== null && !empty($line) && !str_starts_with($line, '#')) {
                $currentChannel['url'] = $line;
                $channels[] = $currentChannel;
                $currentChannel = null;
            }
        }

        return $channels;
    }
}
