@if(session('ok'))
<div class="alert alert-success" role="status">{{ session('ok') }}</div>
@endif
@if($errors->any())
<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif
