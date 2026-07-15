<?php
// resources/views/preview/page.blade.php
?>
@extends('preview.layout')
@section('content')
  @include("preview.{$direction}", ['data' => $data, 'user' => $user, 'page' => $page])
@endsection
