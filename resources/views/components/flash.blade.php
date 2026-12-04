@if (session('status'))
    <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-2 rounded-lg text-sm">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-2 rounded-lg text-sm">{{ session('error') }}</div>
@endif
@if ($errors->has('order') || $errors->has('stocktake') || $errors->has('items'))
    <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-2 rounded-lg text-sm">{{ $errors->first('order') ?: ($errors->first('stocktake') ?: $errors->first('items')) }}</div>
@endif
