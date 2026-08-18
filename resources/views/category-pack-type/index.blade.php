@extends('layouts.master')

@section('title')
    Category Management
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Category Management</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Categories</h3>
                <button onclick="addCategoryForm('{{ route('category-pack-type.category.store') }}')" class="btn btn-success btn-flat pull-right"><i class="fa fa-plus-circle"></i> Add New Category</button>
            </div>
            <div class="box-body table-responsive">
                <table class="table table-stiped table-bordered table-hover" id="category-table">
                    <thead>
                        <th width="5%">#</th>
                        <th>Category Name</th>
                        <th width="15%"><i class="fa fa-cog"></i></th>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

@includeIf('category-pack-type.category-form')
@endsection

@push('scripts')
<script>
    let categoryTable;

    $(function () {
        categoryTable = $('#category-table').DataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: {
                url: '{{ route('category-pack-type.category.data') }}',
            },
            columns: [
                {data: 'DT_RowIndex', searchable: false, sortable: false},
                {data: 'nama_kategori'},
                {data: 'aksi', searchable: false, sortable: false},
            ]
        });

        $('#category-modal-form').validator().on('submit', function (e) {
            if (! e.preventDefault()) {
                $.post($('#category-modal-form form').attr('action'), $('#category-modal-form form').serialize())
                    .done((response) => {
                        $('#category-modal-form').modal('hide');
                        categoryTable.ajax.reload();
                    })
                    .fail((errors) => {
                        alert('Unable to save data');
                        return;
                    });
            }
        });
    });

    function addCategoryForm(url) {
        $('#category-modal-form').modal('show');
        $('#category-modal-form .modal-title').text('Add Category');

        $('#category-modal-form form')[0].reset();
        $('#category-modal-form form').attr('action', url);
        $('#category-modal-form [name=_method]').val('post');
        $('#category-modal-form [name=nama_kategori]').focus();
    }

    function editCategoryForm(url) {
        $('#category-modal-form').modal('show');
        $('#category-modal-form .modal-title').text('Edit Category');

        $('#category-modal-form form')[0].reset();
        $('#category-modal-form form').attr('action', url);
        $('#category-modal-form [name=_method]').val('put');
        $('#category-modal-form [name=nama_kategori]').focus();

        $.get(url)
            .done((response) => {
                $('#category-modal-form [name=nama_kategori]').val(response.nama_kategori);
            })
            .fail((errors) => {
                alert('Unable to display data');
                return;
            });
    }

    function deleteCategoryData(url) {
        if (confirm('Are you sure you want to delete this category?')) {
            $.post(url, {
                    '_token': $('[name=csrf-token]').attr('content'),
                    '_method': 'delete'
                })
                .done((response) => {
                    categoryTable.ajax.reload();
                })
                .fail((errors) => {
                    alert('Cannot delete data');
                    return;
                });
        }
    }
</script>
@endpush
