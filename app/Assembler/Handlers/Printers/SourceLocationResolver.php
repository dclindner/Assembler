<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Printers;

/**
 * Source Location Resolver
 * 
 * This class takes the $fileMap and resolves any given aggregated line number
 * into a tag that identifies the fileId and line number.
 *
 * @copyright 2026 All Rights Reserved.
 */
final class SourceLocationResolver
{
    /** @var array<int, array{id: int, count: int, extra: int, index: int, end: int, span: int, children: int[]}>  $nodes*/
    private array $nodes = [];

    /**
     * @param array<int, array{id: int, count: int, extra: int, index: int}> $fileMap
     */
    public function __construct(array $fileMap)
    {
        // Sort by Index ascending so parents always precede their nested children
        usort($fileMap, static fn(array $a, array $b): int => $a['index'] <=> $b['index']);

        foreach ($fileMap as $entry) {
            $this->nodes[$entry['id']] = [
                'id'       => $entry['id'],
                'count'    => $entry['count'],
                'extra'    => $entry['extra'],
                'index'    => $entry['index'],
                'span'     => $entry['count'] + $entry['extra'],
                'end'      => $entry['index'] + $entry['count'] + $entry['extra'] - 1,
                'children' => [],
            ];
        }

        // Attach nested children to their immediate parent and expand parent spans
        /** @var int[]  $stack */
        $stack = [];

        foreach ($this->nodes as $id => &$node) {
            while (! empty($stack) && $node['index'] > $this->nodes[(int) end($stack)]['end']) {
                array_pop($stack);
            }

            if (! empty($stack)) {
                $parentId = (int) end($stack);

                if (isset($this->nodes[$parentId])) {
                    $this->nodes[$parentId]['children'][] = $id;

                    foreach ($stack as $ancestorId) {
                        if (isset($this->nodes[$ancestorId])) {
                            $this->nodes[$ancestorId]['span'] += $node['span'];
                            $this->nodes[$ancestorId]['end']  += $node['span'];
                        }
                    }
                }
            }

            $stack[] = $id;
        }

        unset($node);
    }

    /**
     * Resolves an aggregated line number to [fileId, originalLine].
     *
     * @return array{0: int, 1: int}
     */
    public function resolve(int $aggregatedLine): array
    {
        // Find the innermost (last/deepest) node whose [index, end] covers $aggregatedLine
        $target = null;
        foreach ($this->nodes as $node) {
            if ($aggregatedLine >= $node['index'] && $aggregatedLine <= $node['end']) {
                $target = $node;
            }
        }

        if ($target === null) {
            return [0, $aggregatedLine];
        }

        // Sum spans of direct children that finished before $aggregatedLine
        $precedingChildLines = 0;
        foreach ($target['children'] as $childId) {
            $child = $this->nodes[$childId];
            if ($child['end'] < $aggregatedLine) {
                $precedingChildLines += $child['span'];
            }
        }

        // Extra === 2 means line `index` is `.beginInclude`, so original line 1 is at `index + 1`
        $headerOffset = ($target['extra'] > 0) ? 1 : 0;
        $originalLine = ($aggregatedLine - $target['index'] - $headerOffset + 1) - $precedingChildLines;

        return [$target['id'], $originalLine];
    }
}
