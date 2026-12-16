@extends('admin.admin-master')
@section('admin_main_content')
<div id="content" class="span10 product-form-page">
    <ul class="breadcrumb">
        <li>
            <i class="icon-home"></i>
            <a href="{{ route('admin.dashboard') }}">Home</a>
            <i class="icon-angle-right"></i>
        </li>
        <li>
            <a href="{{ url('/manage-product') }}">Manage Product</a>
            <i class="icon-angle-right"></i>
        </li>
        <li>
            <i class="icon-edit"></i>
            <span>Update Product</span>
        </li>
    </ul>

    <div class="row-fluid sortable">
        <div class="box span12 product-form-box">
            <div class="box-header" data-original-title>
                <h2><i class="halflings-icon edit"></i><span class="break"></span>Update Product</h2>
                <div class="box-icon">
                    <a href="#" class="btn-minimize" aria-label="Minimize panel"><i class="halflings-icon chevron-up"></i></a>
                </div>
            </div>
            <div class="box-content">
                @if(Session::has('message') && Session::get('message') !== '')
                    <div class="alert alert-success">{{ Session::pull('message') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-error">
                        <strong>Please correct the product form:</strong>
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <form action="{{ url('/update-product') }}" method="POST" enctype="multipart/form-data" name="update_data">
                    @csrf
                    @include('admin.components.product-form-fields', ['mode' => 'edit'])
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
