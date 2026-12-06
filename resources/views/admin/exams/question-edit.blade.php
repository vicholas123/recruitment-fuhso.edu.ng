@extends('layouts.admin', ['title' => 'Edit Question'])

@section('pretitle', $question->exam->title)

@section('content')
    <div class="row">
        <div class="col-lg-7">
            <form method="POST" action="{{ route('admin.questions.update', $question) }}" class="card">
                @csrf
                @method('PUT')
                <div class="card-body">@include('admin.exams._question-fields')</div>
                <div class="card-footer d-flex justify-content-between">
                    <a href="{{ route('admin.exams.show', $question->exam_id) }}" class="btn btn-link">Cancel</a>
                    <button class="btn btn-primary">Save question</button>
                </div>
            </form>
        </div>
    </div>
@endsection
