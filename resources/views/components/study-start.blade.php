@php(\App\Http\StudyActorFromRequest::prepareStart(request()))
@csrf
<input type="hidden" name="request_id" value="{{ \Illuminate\Support\Str::uuid() }}">
