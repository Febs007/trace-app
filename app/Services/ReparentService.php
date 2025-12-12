<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetBarang;
use App\Models\AssetClosure;
use App\Models\CiRelation;
use App\Models\AssetParentAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Carbon\Carbon;

/**
 * Service untuk melakukan reparenting asset secara aman terhadap database Arise
 * - previewDryRun($childId, $parentId): menampilkan dampak tanpa commit
 * - applyReparent(...): melakukan perubahan dengan transaction, lock, cycle-check,
 *   maintenance closure table, dan insert audit
 */
class ReparentService
{
    protected string $connection = 'arise';
    protected int $deadlockRetries = 3;

    /**
     * Preview perubahan (dry-run). Mengembalikan array yang menjelaskan apa yang akan berubah.
     *
     * @param int $childId
     * @param int|null $parentId
     * @return array
     */
    public function previewDryRun(int $childId, ?int $parentId): array
    {
        $conn = DB::connection($this->connection);

        // operate only on asset_barangs for mapping
        $child = AssetBarang::on($this->connection)->find($childId);
        if (! $child) {
            return ['ok' => false, 'error' => 'Child asset not found'];
        }

        // determine old parent: prefer ci_relation contains if present, otherwise adjacency
        $oldParentId = $child->asset_parent_id;
        try {
            $rel = CiRelation::on($this->connection)
                ->where('target_ci_id', $childId)
                ->where('target_ci_type', 'asset_barang')
                ->where('relation_type', 'contains')
                ->first();
            if ($rel && $rel->source_ci_id) {
                $oldParentId = $rel->source_ci_id;
            }
        } catch (\Exception $e) {
            // ignore failures reading ci_relation in preview
        }
        $newParent = $parentId ? AssetBarang::on($this->connection)->find($parentId) : null;

        // Get subtree size (descendants) using closure if exists, otherwise approximate
        $descendants = [];
        if ($this->closureTableExists()) {
            $descendants = AssetClosure::on($this->connection)
                ->where('ancestor_id', $childId)
                ->orderBy('depth')
                ->pluck('descendant_id')
                ->toArray();
        } else {
            // Fallback: simple one-level (children only) - operate on asset_barangs
            $descendants = AssetBarang::on($this->connection)->where('asset_parent_id', $childId)->pluck('id')->toArray();
        }

        $willChange = [
            'child_id' => $childId,
            'old_parent_id' => $oldParentId,
            'new_parent_id' => $parentId,
            'new_parent_exists' => (bool) $newParent,
            'subtree_size' => count($descendants),
            'descendant_ids' => $descendants,
        ];

        // quick cycle check using closure table if available
        $cycle = false;
        if ($parentId && $this->closureTableExists()) {
            $cycle = AssetClosure::on($this->connection)
                ->where('ancestor_id', $childId)
                ->where('descendant_id', $parentId)
                ->exists();
        }

        return ['ok' => true, 'preview' => $willChange, 'cycle' => $cycle];
    }

    /**
     * Apply reparenting operation. Jika dryRun=true maka hanya preview.
     * Mengembalikan array hasil atau melempar exception pada kegagalan.
     *
     * @param int $childId
     * @param int|null $parentId
     * @param int|null $userId
     * @param bool $dryRun
     * @return array
     * @throws \Exception
     */
    public function applyReparent(int $childId, ?int $parentId, ?int $userId = null, bool $dryRun = false, ?string $relationType = null): array
    {
        if ($dryRun) {
            return $this->previewDryRun($childId, $parentId);
        }

        $attempt = 0;
        beginning:
        $attempt++;

        try {
            $result = DB::connection($this->connection)->transaction(function () use ($childId, $parentId, $userId, $relationType) {
                // Lock child row in asset_barangs
                $child = AssetBarang::on($this->connection)->where('id', $childId)->lockForUpdate()->first();
                if (! $child) {
                    throw new \Exception('Child not found');
                }

                // determine old parent via any ci_relation (prefer ci_relation if present), otherwise adjacency
                $oldParentId = $child->asset_parent_id;
                $oldRel = CiRelation::on($this->connection)
                    ->where('target_ci_id', $childId)
                    ->where('target_ci_type', 'asset_barang')
                    ->first();
                if ($oldRel && $oldRel->source_ci_id) {
                    $oldParentId = $oldRel->source_ci_id;
                }

                $newParent = null;
                if ($parentId) {
                    $newParent = AssetBarang::on($this->connection)->where('id', $parentId)->lockForUpdate()->first();
                    if (! $newParent) {
                        throw new \Exception('New parent not found');
                    }
                }

                if ($parentId && $parentId == $childId) {
                    throw new \Exception('Parent cannot be same as child');
                }

                // Final cycle check: prefer closure table (fast). If not available, use recursive CTE.
                if ($parentId) {
                    if ($this->closureTableExists()) {
                        $isCycle = AssetClosure::on($this->connection)
                            ->where('ancestor_id', $childId)
                            ->where('descendant_id', $parentId)
                            ->exists();
                        if ($isCycle) {
                            throw new \Exception('Cycle detected: parent is descendant of child');
                        }
                    } else {
                        // fallback CTE (MySQL8+/Postgres)
                        $sql = "WITH RECURSIVE ancestors AS (
                                    SELECT id, asset_parent_id FROM asset_barangs WHERE id = :parentId
                                    UNION ALL
                                    SELECT a.id, a.asset_parent_id FROM asset_barangs a
                                    JOIN ancestors an ON a.id = an.asset_parent_id
                                ) SELECT 1 FROM ancestors WHERE id = :childId LIMIT 1";
                        $rows = DB::connection($this->connection)->select($sql, ['parentId' => $parentId, 'childId' => $childId]);
                        if (count($rows) > 0) {
                            throw new \Exception('Cycle detected (CTE): parent is descendant of child');
                        }
                    }
                }

                // For option B: do not populate asset_parent_id; use ci_relation as canonical containment.
                $child->asset_parent_id = null;
                $child->is_child = $parentId ? 1 : 0;
                $child->save();

                // Remove any previous parent relation(s) for this child (regardless of relation_type)
                CiRelation::on($this->connection)
                    ->where('target_ci_id', $childId)
                    ->where('target_ci_type', 'asset_barang')
                    ->where('source_ci_type', 'asset_barang')
                    ->delete();

                // Insert new containment relation if parent provided
                if ($parentId) {
                    $rt = $relationType ?: 'contains';
                    CiRelation::on($this->connection)->updateOrCreate(
                        [
                            'source_ci_id' => $parentId,
                            'source_ci_type' => 'asset_barang',
                            'target_ci_id' => $childId,
                            'target_ci_type' => 'asset_barang',
                            'relation_type' => $rt,
                        ],
                        [
                            'created_by' => $userId,
                            'status' => 'active',
                        ]
                    );
                }

                // Ensure new parent has is_parent flag

                // Recalculate children_count and is_parent from ci_relation for new parent
                if ($newParent) {
                    // Count any CI relations from this source CI to asset_barangs as children
                    $cnt = CiRelation::on($this->connection)
                        ->where('source_ci_id', $newParent->id)
                        ->where('source_ci_type', 'asset_barang')
                        ->where('target_ci_type', 'asset_barang')
                        ->count();
                    $newParent->children_count = $cnt;
                    $newParent->is_parent = $cnt > 0 ? 1 : 0;
                    $newParent->save();
                }

                // Update old parent: decrement children_count and clear is_parent if no children
                if ($oldParentId && $oldParentId != $parentId) {
                    $oldParent = AssetBarang::on($this->connection)->where('id', $oldParentId)->lockForUpdate()->first();
                    if ($oldParent) {
                        // Recount any CI relations for the old parent (any relation type to asset_barangs)
                        $cntOld = CiRelation::on($this->connection)
                            ->where('source_ci_id', $oldParent->id)
                            ->where('source_ci_type', 'asset_barang')
                            ->where('target_ci_type', 'asset_barang')
                            ->count();
                        $oldParent->children_count = max(0, $cntOld);
                        $oldParent->is_parent = $cntOld > 0 ? 1 : 0;
                        $oldParent->save();
                    }
                }

                // Maintain closure table if exists
                // Maintain closure if exists — still attempt to update closure using adjacency change
                if ($this->closureTableExists()) {
                    // Note: closure maintenance expects logical parent relationship; we still call it
                    // with the new parent id so downstream closure reflects the new structure.
                    $this->moveSubtreeInClosure($childId, $parentId);
                }

                // Insert audit (include relation_type in payload)
                AssetParentAudit::on($this->connection)->create([
                    'asset_id' => $childId,
                    'old_parent_id' => $oldParentId,
                    'new_parent_id' => $parentId,
                    'changed_by' => $userId,
                    'reason' => null,
                    'payload' => json_encode(['relation_type' => $relationType]),
                    'created_at' => Carbon::now(),
                ]);

                return ['ok' => true, 'asset_id' => $childId, 'old_parent_id' => $oldParentId, 'new_parent_id' => $parentId];
            });

            return $result;
        } catch (QueryException $e) {
            // detect deadlock by SQLSTATE or driver-specific error code
            if ($this->isDeadlockException($e) && $attempt < $this->deadlockRetries) {
                // small backoff
                usleep(100000 * $attempt);
                goto beginning;
            }
            throw $e;
        }
    }

    /**
     * Mark whether asset_closure table exists in DB
     */
    protected function closureTableExists(): bool
    {
        return DB::connection($this->connection)->getSchemaBuilder()->hasTable('asset_closure');
    }

    /**
     * Move subtree in closure table from current parent to new parent.
     * Implementation assumes MySQL with composite PK (ancestor_id, descendant_id).
     * For Postgres, adapt ON CONFLICT / upsert syntax.
     *
     * @param int $subtreeRootId
     * @param int|null $newParentId
     */
    protected function moveSubtreeInClosure(int $subtreeRootId, ?int $newParentId): void
    {
        $conn = DB::connection($this->connection);

        // 1) ensure self links exist for subtree nodes
        // (they should exist if table was previously maintained)

        // 2) delete old ancestor links that will no longer apply
        //    delete pairs where ancestor is an ancestor of the subtree root AND descendant is in subtree
        $deleteSql = "DELETE ac FROM asset_closure ac
            JOIN (SELECT descendant_id FROM asset_closure WHERE ancestor_id = :root) d ON d.descendant_id = ac.descendant_id
            JOIN (SELECT ancestor_id FROM asset_closure WHERE descendant_id = :root) a ON a.ancestor_id = ac.ancestor_id
            WHERE a.ancestor_id NOT IN (SELECT ancestor_id FROM asset_closure WHERE descendant_id = :new_parent)";

        // If new parent is null (detaching), we should remove ancestor links from old ancestors except self pairs
        if ($newParentId === null) {
            $deleteSql = "DELETE ac FROM asset_closure ac
                JOIN (SELECT descendant_id FROM asset_closure WHERE ancestor_id = :root) d ON d.descendant_id = ac.descendant_id
                JOIN (SELECT ancestor_id FROM asset_closure WHERE descendant_id = :root) a ON a.ancestor_id = ac.ancestor_id
                WHERE a.ancestor_id != :root";
            DB::connection($this->connection)->statement($deleteSql, ['root' => $subtreeRootId]);
            return;
        }

        // perform delete (safe-guard: if new_parent not present in closure, fallback to simpler behavior)
        try {
            DB::connection($this->connection)->statement($deleteSql, ['root' => $subtreeRootId, 'new_parent' => $newParentId]);
        } catch (\Exception $e) {
            // continue — deletion may fail on certain servers; we'll attempt inserts below
        }

        // 3) insert new ancestor-descendant pairs by combining ancestors of new parent with descendants of subtree root
        //    depth = a.depth + 1 + d.depth
        $insertSql = "INSERT IGNORE INTO asset_closure (ancestor_id, descendant_id, depth, created_at, updated_at)
            SELECT a.ancestor_id, d.descendant_id, a.depth + 1 + d.depth, NOW(), NOW()
            FROM asset_closure a
            JOIN asset_closure d ON d.ancestor_id = :root
            WHERE a.descendant_id = :new_parent";

        DB::connection($this->connection)->statement($insertSql, ['root' => $subtreeRootId, 'new_parent' => $newParentId]);
    }

    /**
     * Detect deadlock exceptions (basic heuristics)
     */
    protected function isDeadlockException(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $errorCode = $e->errorInfo[1] ?? null;

        // MySQL deadlock SQLSTATE = '40001' or error code 1213
        if ($sqlState === '40001' || $errorCode == 1213) return true;

        // Postgres deadlock SQLSTATE = '40P01'
        if ($sqlState === '40P01') return true;

        return false;
    }
}
