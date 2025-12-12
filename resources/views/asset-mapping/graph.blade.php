@extends('layouts.app')

@section('content')
    <div class="container">
        <h3>Graph View</h3>
        <div id="cy" style="width:100%;height:700px;border:1px solid #ddd"></div>
    </div>
@endsection

@section('scripts')
    <script src="https://unpkg.com/cytoscape@3.24.0/dist/cytoscape.min.js"></script>
    <script>
        // This view expects a global JS dataset or to be embedded via show.blade which requests graph JSON
    </script>
@endsection
