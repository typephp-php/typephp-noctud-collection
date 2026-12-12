<?php

declare(strict_types=1);

namespace TypePHP\NoctudCollection\Extension;

use TypePHP\Extension\ExtensionInterface;

final class NoctudCollectionExtension implements ExtensionInterface
{
    /**
     * Returns configuration overrides provided by this extension.
     * Selectively whitelists all generic collection, list, set, map, and sequence
     * interfaces, logic traits, concrete classes, live views, and factory functions,
     * skipping internal stores, operations, exceptions, enums, and non-generic utilities.
     *
     * @return array{include?: list<string>, stubs?: list<string>}
     */
    public function getConfig(): array
    {
        return [
            'include' => [
                'vendor/noctud/collection/src/Collection.php',
                'vendor/noctud/collection/src/CollectionLogic.php',
                'vendor/noctud/collection/src/ImmutableCollection.php',
                'vendor/noctud/collection/src/IterableTerminalsLogic.php',
                'vendor/noctud/collection/src/MutableCollection.php',
                'vendor/noctud/collection/src/MutableCollectionLogic.php',
                'vendor/noctud/collection/src/MutableTrackedCollection.php',
                'vendor/noctud/collection/src/WritableCollection.php',
                'vendor/noctud/collection/src/WritableTrackedCollection.php',
                'vendor/noctud/collection/src/functions.php',
                'vendor/noctud/collection/src/List/ListInterface.php',
                'vendor/noctud/collection/src/List/ImmutableList.php',
                'vendor/noctud/collection/src/List/WritableList.php',
                'vendor/noctud/collection/src/List/MutableList.php',
                'vendor/noctud/collection/src/List/WritableTrackedList.php',
                'vendor/noctud/collection/src/List/MutableTrackedList.php',
                'vendor/noctud/collection/src/List/ListLogic.php',
                'vendor/noctud/collection/src/List/ImmutableListLogic.php',
                'vendor/noctud/collection/src/List/MutableListLogic.php',
                'vendor/noctud/collection/src/List/MutableTrackedListLogic.php',
                'vendor/noctud/collection/src/List/SelfPreservingImmutableListLogic.php',
                'vendor/noctud/collection/src/List/ArrayList/ImmutableArrayList.php',
                'vendor/noctud/collection/src/List/ArrayList/MutableArrayList.php',
                'vendor/noctud/collection/src/List/ArrayList/MutableTrackedArrayList.php',
                'vendor/noctud/collection/src/Set/Set.php',
                'vendor/noctud/collection/src/Set/ImmutableSet.php',
                'vendor/noctud/collection/src/Set/WritableSet.php',
                'vendor/noctud/collection/src/Set/MutableSet.php',
                'vendor/noctud/collection/src/Set/WritableTrackedSet.php',
                'vendor/noctud/collection/src/Set/MutableTrackedSet.php',
                'vendor/noctud/collection/src/Set/SetLogic.php',
                'vendor/noctud/collection/src/Set/ImmutableSetLogic.php',
                'vendor/noctud/collection/src/Set/MutableSetLogic.php',
                'vendor/noctud/collection/src/Set/MutableTrackedSetLogic.php',
                'vendor/noctud/collection/src/Set/SelfPreservingImmutableSetLogic.php',
                'vendor/noctud/collection/src/Set/HashSet/ImmutableHashSet.php',
                'vendor/noctud/collection/src/Set/HashSet/MutableHashSet.php',
                'vendor/noctud/collection/src/Set/HashSet/MutableTrackedHashSet.php',
                'vendor/noctud/collection/src/Map/Map.php',
                'vendor/noctud/collection/src/Map/ImmutableMap.php',
                'vendor/noctud/collection/src/Map/WritableMap.php',
                'vendor/noctud/collection/src/Map/MutableMap.php',
                'vendor/noctud/collection/src/Map/WritableTrackedMap.php',
                'vendor/noctud/collection/src/Map/MutableTrackedMap.php',
                'vendor/noctud/collection/src/Map/MapEntry.php',
                'vendor/noctud/collection/src/Map/SimpleMapEntry.php',
                'vendor/noctud/collection/src/Map/MapLogic.php',
                'vendor/noctud/collection/src/Map/ImmutableMapLogic.php',
                'vendor/noctud/collection/src/Map/MutableMapLogic.php',
                'vendor/noctud/collection/src/Map/MutableTrackedMapLogic.php',
                'vendor/noctud/collection/src/Map/SelfPreservingImmutableMapLogic.php',
                'vendor/noctud/collection/src/Map/HashMap/ImmutableHashMap.php',
                'vendor/noctud/collection/src/Map/HashMap/MutableHashMap.php',
                'vendor/noctud/collection/src/Map/HashMap/MutableTrackedHashMap.php',
                'vendor/noctud/collection/src/Map/IntMap/ImmutableIntMap.php',
                'vendor/noctud/collection/src/Map/IntMap/MutableIntMap.php',
                'vendor/noctud/collection/src/Map/StringMap/ImmutableStringMap.php',
                'vendor/noctud/collection/src/Map/StringMap/MutableStringMap.php',
                'vendor/noctud/collection/src/Map/View/MapKeySet.php',
                'vendor/noctud/collection/src/Map/View/MapValueCollection.php',
                'vendor/noctud/collection/src/Map/View/MapEntrySet.php',
                'vendor/noctud/collection/src/Sequence/Sequence.php',
                'vendor/noctud/collection/src/Sequence/SequenceLogic.php',
                'vendor/noctud/collection/src/Sequence/GeneratorSequence.php',
            ],
        ];
    }
}
