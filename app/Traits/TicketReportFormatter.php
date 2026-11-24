<?php

namespace App\Traits;

use App\Models\Category;
use App\Models\Location;
use App\Models\User;

trait TicketReportFormatter
{
    public function formatTicketsForReport($tickets)
    {
        $supervisorCache = [];

        return $tickets->map(function ($ticket) use (&$supervisorCache) {
            $slaStatus = $this->calculateSLAStatus($ticket);
            $firstResponse = $ticket->responses->last();
            $lastResponse = $ticket->responses->first();

            // Handle sub_categories
            $subCategoryRaw = $ticket->sub_categories;
            $subCategoryIds = [];

            if (is_array($subCategoryRaw)) {
                $subCategoryIds = $subCategoryRaw;
            } elseif (is_string($subCategoryRaw)) {
                $decoded = json_decode($subCategoryRaw, true);
                if (is_array($decoded)) {
                    $subCategoryIds = collect($decoded)
                        ->flatMap(fn($item) => explode(',', $item))
                        ->filter()
                        ->map(fn($id) => (int) trim($id))
                        ->all();
                }
            }

            // Handle categories
            $categoryId[] = $ticket->category_id;

            // Merge and fetch category names
            $allCategoryIds = array_merge($categoryId, $subCategoryIds);
            $categories = Category::whereIn('id', $allCategoryIds)->pluck('category_name')->toArray();

            $isClosed = $ticket->status_id == 3 && $ticket->updated_at;
            $daysToClose = $isClosed
                ? (int) floor($ticket->created_at->diffInDays($ticket->updated_at))
                : null;

            [$locationName, $floorName, $buildingName] = $this->resolveLocationChain($ticket->location_id);

            $departmentId = $ticket->department_id;
            if ($departmentId && !array_key_exists($departmentId, $supervisorCache)) {
                $hodIds = $ticket->department->hod_id ?? [];
                // Some legacy rows have double-JSON-encoded hod_id (e.g. a
                // literal string "[3]"), which the model's array cast can't
                // unwrap in one pass — decode again if still a string.
                if (is_string($hodIds)) {
                    $decoded = json_decode($hodIds, true);
                    $hodIds = is_array($decoded) ? $decoded : [];
                }
                if (!is_array($hodIds)) {
                    $hodIds = [];
                }

                $supervisorNames = !empty($hodIds)
                    ? User::whereIn('id', $hodIds)->pluck('name')->implode(', ')
                    : '';
                $supervisorCache[$departmentId] = $supervisorNames !== '' ? $supervisorNames : 'N/A';
            }

            return [
                'ticket_id' => $ticket->id,
                'ticket_title' => $ticket->title,
                'requester_name' => $ticket->user->name ?? 'N/A',
                'department' => $ticket->department->name ?? 'N/A',
                'categories' => $categories,
                'unit' => $categories[0] ?? 'N/A',
                'category_type' => count($categories) > 1
                    ? implode(', ', array_slice($categories, 1))
                    : 'N/A',
                'location' => $locationName ?? 'N/A',
                'building' => $buildingName ?? 'N/A',
                'floor' => $floorName ?? 'N/A',
                'supervisor' => $departmentId ? ($supervisorCache[$departmentId] ?? 'N/A') : 'N/A',
                'status' => $ticket->status->name ?? 'N/A',
                'support_staff' => $ticket->assignedAdmin->name ?? 'Unassigned',
                'remark' => $lastResponse->content ?? 'N/A',
                'date_created' => $ticket->created_at->toDateTimeString(),
                'first_response_date' => $firstResponse ? $firstResponse->created_at->toDateTimeString() : 'N/A',
                'date_closed' => $isClosed ? $ticket->updated_at->toDateTimeString() : 'N/A',
                'days_to_close' => $daysToClose !== null ? $daysToClose : 'N/A',
                'last_response_date' => $lastResponse ? $lastResponse->created_at->toDateTimeString() : 'No response',
                'response_time' => $firstResponse && $ticket->created_at
                    ? $ticket->created_at->diff($firstResponse->created_at)->format('%h hours %i minutes')
                    : 'N/A',
                'priority' => $ticket->priority->name ?? 'N/A',
                'sla_status' => $slaStatus,
            ];
        });
    }

    /**
     * Walk a Location's ancestry to resolve [leafName, floorName, buildingName].
     * Location has no parent relation defined on the model — this app's
     * convention (see LocationController) is manual parent_location_id
     * traversal. Assumes at most a 3-level tree: building -> floor -> leaf.
     */
    private function resolveLocationChain($locationId)
    {
        if (!$locationId) {
            return [null, null, null];
        }

        $location = Location::find($locationId);
        if (!$location) {
            return [null, null, null];
        }

        $floor = $location->parent_location_id
            ? Location::find($location->parent_location_id)
            : null;

        $building = $floor && $floor->parent_location_id
            ? Location::find($floor->parent_location_id)
            : null;

        return [$location->name, $floor->name ?? null, $building->name ?? null];
    }
}
