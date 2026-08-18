@extends('layouts.master')

@section('title')
    Backup
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Backup</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Database Backup</h3>
            </div>
            <div class="box-body">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="row" style="margin-bottom: 15px;">
                    <div class="col-md-6">
                        <p class="text-muted">
                            Click “Backup Now” to generate a full database backup (schema + data). The file will download automatically.
                        </p>
                    </div>
                    <div class="col-md-6 text-right">
                        <form action="{{ route('backup.run') }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-success">
                                <i class="fa fa-cloud-download"></i> Backup Now
                            </button>
                        </form>
                    </div>
                </div>

                <hr>

                <h4>Automatic Backups (every 3 hours)</h4>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Filename</th>
                                <th>Date Created</th>
                                <th>Size</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($backups as $index => $backup)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $backup['filename'] }}</td>
                                <td>{{ $backup['datetime']->format('Y-m-d H:i:s') }}</td>
                                <td>{{ number_format($backup['size'] / 1024, 2) }} KB</td>
                                <td>
                                    <a href="{{ route('backup.download', $backup['filename']) }}" class="btn btn-primary btn-xs">
                                        <i class="fa fa-download"></i> Download
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">No backups found yet.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection










