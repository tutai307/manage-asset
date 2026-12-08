{{-- Where a student of the class can go next year: a class of that year, a new class a grade up, or out of school. --}}
@foreach ($targets as $target)
    <option value="{{ $target->id }}">{{ $target->name }}@if ($target->grade) ({{ __('classrooms.grade_n', ['grade' => $target->grade]) }})@endif</option>
@endforeach
@if (! $targets->contains('name', trim($newClassName)))
    <option value="{{ $new }}">{{ __('classrooms.promote_new_option', ['name' => $newClassName ?: '…']) }}</option>
@endif
@if ($classroom->grade === null || $classroom->grade === 9)
    <option value="{{ $graduate }}">{{ __('classrooms.promote_graduate') }}</option>
@endif
