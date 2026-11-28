@extends('layouts.error')

@section('title', 'Error del sistema')
@section('code', '500')
@section('message', 'Algo salió mal en el sistema.')
@section('detail', 'Vuelve a intentarlo en unos minutos. Si sigue pasando, avísale al administrador.')
