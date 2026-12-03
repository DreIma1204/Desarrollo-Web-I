<?php

namespace App\Services;

use App\Models\Folder;

class FolderHierarchy
{
    /**
     * @return array<int, array{id: int, label: string, ancestor_ids: array<int, int>}>
     */
    public function options(): array
    {
        $folders = Folder::query()
            ->select(['id', 'name', 'parent_id'])
            ->orderBy('name')
            ->get()
            ->keyBy(fn (Folder $folder) => (int) $folder->id);
        $options = [];

        foreach ($folders as $folder) {
            $parts = [];
            $ancestorIds = [];
            $visited = [];
            $current = $folder;
            $validPath = true;

            while ($current) {
                $currentId = (int) $current->id;
                if (isset($visited[$currentId])) {
                    $validPath = false;
                    break;
                }
                $visited[$currentId] = true;
                $parts[] = $current->name;

                if ($current->parent_id === null) {
                    break;
                }

                $parentId = (int) $current->parent_id;
                $parent = $folders->get($parentId);
                if (! $parent) {
                    $validPath = false;
                    break;
                }
                $ancestorIds[] = $parentId;
                $current = $parent;
            }

            if ($validPath) {
                $options[] = [
                    'id' => (int) $folder->id,
                    'label' => implode(' / ', array_reverse($parts)),
                    'ancestor_ids' => $ancestorIds,
                ];
            }
        }

        return $options;
    }

    /**
     * @param  array<int, array{id: int, label: string, ancestor_ids: array<int, int>}>  $options
     * @return array<int, array<int, array{id: int, label: string, ancestor_ids: array<int, int>}>>
     */
    public function moveOptions(array $options): array
    {
        $moveOptions = [];
        foreach ($options as $option) {
            $folderId = $option['id'];
            $moveOptions[$folderId] = array_values(array_filter(
                $options,
                fn (array $candidate) => $candidate['id'] !== $folderId
                    && ! in_array($folderId, $candidate['ancestor_ids'], true)
            ));
        }

        return $moveOptions;
    }
}
