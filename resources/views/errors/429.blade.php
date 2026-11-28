@extends('layouts.error')

@section('title', 'Demasiados intentos')
@section('code', '429')
@section('message', 'Hiciste demasiados intentos seguidos.')
@section('detail', 'Espera un minuto y vuelve a intentarlo.')
