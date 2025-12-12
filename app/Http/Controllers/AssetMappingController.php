<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Asset;
use App\Models\ConfigurationItem;
use App\Models\CiRelation;
use App\Services\ReparentService;
use Illuminate\Support\Facades\DB;

class AssetMappingController extends Controller
{
    protected ReparentService $service;

    public function __construct(ReparentService $service)
    {
        $this->service = $service;
    }

    // List configuration items (simple paginated list)
    public function index(Request $request)
    {
        $q = $request->get('q');

        // Query configuration items with their asset information
        $query = ConfigurationItem::with(['asset'])
            ->select([
                'configuration_items.*',
                DB::raw('(SELECT COUNT(*) FROM ci_relation WHERE source_ci_id = configuration_items.id AND source_ci_type = "configuration_item") as children_count'),
                DB::raw('(SELECT COUNT(*) FROM ci_relation WHERE target_ci_id = configuration_items.id AND target_ci_type = "configuration_item") as parent_count')
            ]);

        if ($q) {
            $query->where(function ($subQuery) use ($q) {
                $subQuery->whereHas('asset', function ($assetQuery) use ($q) {
                    $assetQuery->where('nama_asset', 'like', "%{$q}%");
                })->orWhere('hostname', 'like', "%{$q}%")
                    ->orWhere('ip_address', 'like', "%{$q}%");
            });
        }

        $configurationItems = $query->orderBy('configuration_items.id', 'desc')->paginate(20);
        // dd($configurationItems);

        return view('asset-mapping.index', compact('configurationItems', 'q'));
    }

    // Show configuration item detail + graph container
    public function show($id)
    {
        // Load the configuration item with asset and relation information
        $configurationItem = ConfigurationItem::with([
            'asset',
            'parentRelations.sourceCi.asset',
            'childRelations.targetCi.asset'
        ])->findOrFail($id);

        // Prepare candidate parents: configuration items with is_parent = 1, excluding this node and its descendants
        $candidateParents = ConfigurationItem::where('is_parent', true)
            ->where('id', '!=', $id)
            ->with('asset')
            ->get();

        // Get existing parent and children for display
        $parents = $configurationItem->parents()->with('asset')->get();
        $children = $configurationItem->children()->with('asset')->get();

        return view('asset-mapping.show', compact('configurationItem', 'candidateParents', 'parents', 'children'));
    }

    /**
     * Promote a Configuration Item to be a parent (set is_parent = true).
     */
    public function promote(Request $request, $id)
    {
        $configurationItem = ConfigurationItem::find($id);
        if (!$configurationItem) {
            return redirect()->back()->with('error', 'Configuration Item tidak ditemukan');
        }

        try {
            DB::transaction(function () use ($configurationItem) {
                $configurationItem->is_parent = true;
                $configurationItem->updated_by = auth()->id();
                $configurationItem->save();
            });
            return redirect()->route('assets.show', ['id' => $id])->with('success', 'Configuration Item dipromosikan menjadi parent');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Demote a Configuration Item from parent (set is_parent = false) only when it has no children.
     */
    public function demote(Request $request, $id)
    {
        $configurationItem = ConfigurationItem::lockForUpdate()->find($id);
        if (!$configurationItem) {
            return redirect()->back()->with('error', 'Configuration Item tidak ditemukan');
        }

        // Check if it has children
        $childrenCount = CiRelation::where('source_ci_id', $id)
            ->where('source_ci_type', 'configuration_item')
            ->count();

        if ($childrenCount > 0) {
            return redirect()->back()->with('error', 'Tidak dapat menurunkan status parent: masih memiliki anak');
        }

        try {
            DB::transaction(function () use ($configurationItem) {
                $configurationItem->is_parent = false;
                $configurationItem->updated_by = auth()->id();
                $configurationItem->save();
            });
            return redirect()->route('assets.show', ['id' => $id])->with('success', 'Configuration Item diturunkan dari status parent');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    // Return graph JSON for frontend visualization
    public function graph($id)
    {
        $configurationItem = ConfigurationItem::with(['asset'])->findOrFail($id);

        $nodes = [];
        $edges = [];

        // helper to produce label from Configuration Item
        $labelFor = function ($ci) {
            if (!$ci) return null;
            return $ci->asset->nama_asset ?? $ci->hostname ?? "CI-{$ci->id}";
        };

        // include self id in list
        $nodeIds = [$configurationItem->id];

        // collect parent-child relationships through CiRelation
        $relations = CiRelation::where(function ($q) use ($configurationItem) {
            $q->where('source_ci_id', $configurationItem->id)
                ->where('source_ci_type', 'configuration_item');
        })
            ->orWhere(function ($q) use ($configurationItem) {
                $q->where('target_ci_id', $configurationItem->id)
                    ->where('target_ci_type', 'configuration_item');
            })
            ->get();

        foreach ($relations as $relation) {
            // Add connected CI IDs to nodeIds
            if ($relation->source_ci_type === 'configuration_item') {
                $nodeIds[] = $relation->source_ci_id;
            }
            if ($relation->target_ci_type === 'configuration_item') {
                $nodeIds[] = $relation->target_ci_id;
            }

            // Add edge
            $edges[] = [
                'data' => [
                    'source' => 'ci' . $relation->source_ci_id,
                    'target' => 'ci' . $relation->target_ci_id,
                    'type' => $relation->relation_type
                ]
            ];
        }

        // load Configuration Item rows for all referenced ids (unique)
        $nodeIds = array_values(array_unique(array_filter($nodeIds)));
        if (!empty($nodeIds)) {
            $configurationItems = ConfigurationItem::whereIn('id', $nodeIds)->with('asset')->get()->keyBy('id');
            foreach ($nodeIds as $nid) {
                $ci = $configurationItems->get($nid);
                if ($ci) {
                    $nodes[] = [
                        'data' => [
                            'id' => 'ci' . $ci->id,
                            'label' => $labelFor($ci),
                            'type' => 'configuration_item',
                            'status' => $ci->status
                        ]
                    ];
                } else {
                    // fallback lightweight node
                    $nodes[] = [
                        'data' => [
                            'id' => 'ci' . $nid,
                            'label' => 'CI #' . $nid,
                            'type' => 'configuration_item'
                        ]
                    ];
                }
            }
        }

        // dedupe nodes by id
        $unique = [];
        $nodesDedup = [];
        foreach ($nodes as $n) {
            $idn = $n['data']['id'];
            if (!isset($unique[$idn])) {
                $unique[$idn] = true;
                $nodesDedup[] = $n;
            }
        }

        return response()->json(['nodes' => $nodesDedup, 'edges' => $edges]);
    }

    // Preview reparent (dry-run)
    public function preview(Request $request, $id)
    {
        $request->validate([
            'parent_id' => 'nullable|integer',
            'relation_type' => 'nullable|string|required_with:parent_id',
        ]);

        $configurationItem = ConfigurationItem::find($id);
        if (!$configurationItem) {
            return response()->json(['error' => 'Configuration Item tidak ditemukan'], 404);
        }

        $parentId = $request->input('parent_id');
        $relationType = $request->input('relation_type');

        $preview = [
            'current_ci' => [
                'id' => $configurationItem->id,
                'hostname' => $configurationItem->hostname,
                'current_parent_relations' => []
            ],
            'new_parent' => null,
            'changes' => []
        ];

        // Get current parent relations
        $currentParentRelations = CiRelation::where('target_ci_id', $id)
            ->where('target_ci_type', 'configuration_item')
            ->with(['sourceCi'])
            ->get();

        foreach ($currentParentRelations as $relation) {
            $preview['current_ci']['current_parent_relations'][] = [
                'parent_id' => $relation->source_ci_id,
                'parent_name' => $relation->sourceCi->hostname ?? ('CI #' . $relation->source_ci_id),
                'relation_type' => $relation->relation_type
            ];
        }

        // If setting new parent
        if ($parentId) {
            $newParent = ConfigurationItem::find($parentId);
            if ($newParent) {
                $preview['new_parent'] = [
                    'id' => $newParent->id,
                    'hostname' => $newParent->hostname,
                    'relation_type' => $relationType
                ];

                $preview['changes'][] = "Will create {$relationType} relation from CI #{$parentId} to CI #{$id}";
            }
        }

        return response()->json($preview);
    }

    // Apply reparent (POST)
    public function reparent(Request $request, $id)
    {
        $request->validate([
            'parent_id' => 'nullable|integer',
            'relation_type' => 'nullable|string|required_with:parent_id',
        ]);

        $configurationItem = ConfigurationItem::find($id);
        if (!$configurationItem) {
            return redirect()->back()->with('error', 'Configuration Item tidak ditemukan');
        }

        $parentId = $request->input('parent_id');
        $relationType = $request->input('relation_type');
        $userId = auth()->id();

        try {
            DB::transaction(function () use ($id, $parentId, $relationType, $userId) {
                // Remove existing parent relations if setting new parent
                if ($parentId) {
                    // Remove old parent relations
                    CiRelation::where('target_ci_id', $id)
                        ->where('target_ci_type', 'configuration_item')
                        ->delete();

                    // Create new parent relation
                    CiRelation::create([
                        'source_ci_id' => $parentId,
                        'source_ci_type' => 'configuration_item',
                        'target_ci_id' => $id,
                        'target_ci_type' => 'configuration_item',
                        'relation_type' => $relationType,
                        'created_by' => $userId,
                    ]);

                    // Update is_child flag
                    ConfigurationItem::where('id', $id)->update([
                        'is_child' => true,
                        'updated_by' => $userId
                    ]);

                    // Update parent's is_parent flag
                    ConfigurationItem::where('id', $parentId)->update([
                        'is_parent' => true,
                        'updated_by' => $userId
                    ]);
                } else {
                    // Remove all parent relations (orphan the CI)
                    CiRelation::where('target_ci_id', $id)
                        ->where('target_ci_type', 'configuration_item')
                        ->delete();

                    // Update is_child flag
                    ConfigurationItem::where('id', $id)->update([
                        'is_child' => false,
                        'updated_by' => $userId
                    ]);
                }
            });

            return redirect()->route('assets.show', ['id' => $id])->with('success', 'Reparent berhasil');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
