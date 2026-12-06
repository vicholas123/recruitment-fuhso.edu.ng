@if (session('success'))
    <div class="alert alert-success alert-dismissible" role="alert">
        <div class="d-flex"><i class="ti ti-circle-check icon alert-icon"></i><div>{{ session('success') }}</div></div>
        <a class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>
    </div>
@endif
@if (session('error'))
    <div class="alert alert-danger alert-dismissible" role="alert">
        <div class="d-flex"><i class="ti ti-alert-triangle icon alert-icon"></i><div>{{ session('error') }}</div></div>
        <a class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>
    </div>
@endif
@if ($errors->any() && ! ($hideErrorSummary ?? false))
    <div class="alert alert-danger" role="alert">
        <div class="d-flex">
            <i class="ti ti-alert-circle icon alert-icon"></i>
            <div>
                <h4 class="alert-title">Please correct the following:</h4>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endif
