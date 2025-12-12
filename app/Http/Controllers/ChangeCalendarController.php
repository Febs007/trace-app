<?php

namespace App\Http\Controllers;

use App\Models\ChangeCalendarEvent;
use App\Models\ChangeManagement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ChangeCalendarController extends Controller
{
    /**
     * Show calendar page
     */
    public function index()
    {
        return view('change_calendar.index');
    }

    /**
     * Return events as JSON for calendar library
     */
    public function events(Request $request)
    {
        $start = $request->query('start');
        $end = $request->query('end');

        $query = ChangeCalendarEvent::query();

        if ($start && $end) {
            // Only return events that intersect the requested range
            $query->where(function ($q) use ($start, $end) {
                $q->where('jadwal_mulai', '<', $end)
                    ->where('jadwal_selesai', '>', $start);
            });
        }

        $events = $query->with(['changeManagement', 'configurationItem'])->get()->map(function ($ev) {
            // Generate title based on event type
            $title = $ev->title ?? null;
            if (!$title) {
                if ($ev->change_management_id && $ev->changeManagement) {
                    // RFC event
                    $title = $ev->changeManagement->judul_perubahan ??
                        ($ev->changeManagement->nomor_rfc ? 'RFC ' . $ev->changeManagement->nomor_rfc : 'RFC #' . $ev->change_management_id);
                } elseif ($ev->ci_id && $ev->configurationItem) {
                    // CI maintenance event
                    $title = 'Maintenance: ' . ($ev->configurationItem->name ?: $ev->configurationItem->hostname ?: 'CI #' . $ev->ci_id);
                } else {
                    // Fallback
                    $title = 'Calendar Event #' . $ev->id;
                }
            }

            // localized display strings for the sidebar (Indonesian)
            $startDisplay = null;
            $endDisplay = null;
            try {
                $startDisplay = $ev->jadwal_mulai ? $ev->jadwal_mulai->locale('id')->isoFormat('D MMMM YYYY') : null;
                $endDisplay = $ev->jadwal_selesai ? $ev->jadwal_selesai->locale('id')->isoFormat('D MMMM YYYY') : null;
            } catch (\Throwable $e) {
                // fallback to ISO strings
                $startDisplay = $ev->jadwal_mulai ? $ev->jadwal_mulai->toDateTimeString() : null;
                $endDisplay = $ev->jadwal_selesai ? $ev->jadwal_selesai->toDateTimeString() : null;
            }

            // Determine URL based on event type
            $url = '#'; // default fallback
            try {
                if ($ev->change_management_id) {
                    // RFC event
                    $url = route('change_managements.show', $ev->change_management_id);
                } elseif ($ev->ci_id && $ev->configurationItem && $ev->configurationItem->asset_id) {
                    // CI maintenance event - route parameter is {asset}, not {assetId}
                    $url = route('configuration-items.show', ['asset' => $ev->configurationItem->asset_id]);
                }
            } catch (\Exception $e) {
                // If route generation fails, keep default '#' URL
                $url = '#';
            }

            return [
                'id' => $ev->id,
                'title' => $title,
                'start' => $ev->jadwal_mulai->toIso8601String(),
                'end' => $ev->jadwal_selesai->toIso8601String(),
                'start_display' => $startDisplay,
                'end_display' => $endDisplay,
                'allDay' => (bool) $ev->is_all_day,
                'color' => $ev->color,
                'url' => $url,
                'change_management_id' => $ev->change_management_id,
                'ci_id' => $ev->ci_id,
                'type' => $ev->type,
            ];
        });

        return response()->json($events);
    }

    /**
     * Store a new calendar event and update related RFC's schedule.
     * Prevent overlapping schedules.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'change_management_id' => 'required|exists:change_managements,id',
            'jadwal_mulai' => 'required|date',
            'jadwal_selesai' => 'required|date|after_or_equal:jadwal_mulai',
            'title' => 'nullable|string|max:191',
            'description' => 'nullable|string',
            'is_all_day' => 'nullable|boolean',
            'color' => 'nullable|string|max:30',
        ]);

        $start = $data['jadwal_mulai'];
        $end = $data['jadwal_selesai'];

        // Check overlap: any existing event where start < new_end AND end > new_start
        $overlap = ChangeCalendarEvent::where('jadwal_mulai', '<', $end)
            ->where('jadwal_selesai', '>', $start)
            ->exists();

        if ($overlap) {
            return redirect()->back()->with('error', 'Jadwal bertabrakan dengan event lain. Pilih waktu lain.')->withInput();
        }

        // Ensure one event per RFC (migration set unique). If exists, block or update.
        $existing = ChangeCalendarEvent::where('change_management_id', $data['change_management_id'])->first();
        if ($existing) {
            return redirect()->back()->with('error', 'RFC ini sudah memiliki jadwal kalender.')->withInput();
        }

        DB::transaction(function () use ($data) {
            $rfc = ChangeManagement::find($data['change_management_id']);

            // numeric user id used for RFC record (keep as-is)
            $userId = Auth::id();
            if (! $userId) {
                $userId = $rfc->dibuat_oleh ?? null;
            }
            if ($userId && ! User::where('id', $userId)->exists()) {
                $userId = null;
            }

            // separate display string for calendar event (store name/email/id as string)
            $scheduledBy = null;
            $authUser = Auth::user();
            if ($authUser) {
                $scheduledBy = $authUser->name ?? $authUser->email ?? (string) $authUser->id;
            } else {
                // try to resolve RFC creator's display
                $scheduledBy = optional($rfc->pembuat)->name ?? optional($rfc->pembuat)->email ?? ($rfc->dibuat_oleh ? (string) $rfc->dibuat_oleh : null);
            }

            $ev = ChangeCalendarEvent::create([
                'change_management_id' => $data['change_management_id'],
                'title' => $data['title'] ?? null,
                'description' => $data['description'] ?? null,
                'jadwal_mulai' => $data['jadwal_mulai'],
                'jadwal_selesai' => $data['jadwal_selesai'],
                'is_all_day' => $data['is_all_day'] ?? false,
                'dijadwalkan_oleh' => $scheduledBy,
                'status' => 'scheduled',
                'color' => $data['color'] ?? null,
            ]);

            // update related RFC jadwal & status (keep numeric user id)
            if ($rfc) {
                $rfc->update([
                    'jadwal_mulai' => $data['jadwal_mulai'],
                    'jadwal_selesai' => $data['jadwal_selesai'],
                    'status' => 'scheduled',
                    'dijadwalkan_oleh' => $userId,
                ]);
            }
        });

        return redirect()->route('change_calendar.index')->with('success', 'Jadwal berhasil dibuat.');
    }
}
