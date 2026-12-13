@php
    $isPublishedRow = isset($publishedIds) && isset($publishedIds[$application->id]);
    $stageText = $isPublishedRow
        ? 'Sudah diumumkan'
        : ($stageLabels[$application->stage] ?? match ($application->stage) {
            'draft' => 'Draf',
            'withdrawn' => 'Ditarik',
            default => 'Tahap tidak tersedia',
        });
    $stageVariant = match (true) {
        $isPublishedRow => 'green',
        $application->stage === 'needs_revision' => 'warning',
        in_array($application->stage, ['manager_review', 'sm_review'], true) => 'default',
        default => 'neutral',
    };
@endphp
<x-tag :variant="$stageVariant">{{ $stageText }}</x-tag>
